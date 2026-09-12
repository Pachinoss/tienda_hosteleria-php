<?php
/**
 * ============================================================================
 * POS CONTROLLER — Modo Caja (punto de venta para el propietario)
 * ============================================================================
 * Resuelve las acciones AJAX internas del modo caja (?pos_action=):
 *  - estado_pos       : estado de todas las mesas + ticket actual (polling).
 *  - seleccionar_mesa : marca la mesa ocupada si estaba libre y la fija.
 *  - add_a_mesa        : agrega 1 unidad de un producto al pedido de la mesa.
 *  - quitar_de_mesa    : quita 1 unidad (libera la mesa si queda vacia).
 *  - cobrar_mesa       : registra las lineas en ventas y libera la mesa.
 *  - liberar_mesa      : borra el pedido y libera la mesa sin cobrar.
 *  - fin_de_dia        : genera informe del dia en PDF ticket + ESC/POS.
 *
 * PDF y ESC/POS (Fin de Día) se generan de forma autonoma, sin librerias:
 * escribir el PDF a mano en generarPdfFinDeDia() y la trama ESC/POS en
 * generarEscPosFinDeDia().
 * El ticket se renderiza con el helper compartido renderTicketHtml().
 * ============================================================================
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../models/MesaModel.php';
require_once __DIR__ . '/../models/PedidoModel.php';
require_once __DIR__ . '/../models/VentasModel.php';
require_once __DIR__ . '/../models/producto.php';

class PosController {
    private $db;
    private $mesaModel;
    private $productoModel;
    private $pedidoModel;
    private $ventasModel;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->mesaModel = new MesaModel($this->db);
        $this->productoModel = new Producto($this->db);
        $this->pedidoModel = new PedidoModel($this->db);
        $this->ventasModel = new VentasModel($this->db);
    }

    private function ticketHtml($mesa_id) {
        $items = $this->pedidoModel->listarPorMesa($mesa_id);
        if (empty($items)) {
            return '<tr><td colspan="4" class="text-center text-secondary small py-3">Mesa vacía</td></tr>';
        }
        return renderTicketHtml($items);
    }

    public function estadoPos() {
        $mesas = [];
        $stmt = $this->mesaModel->leerTodas();
        while ($mesa = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $mesas[] = [
                'id' => (int)$mesa['id'],
                'numero' => (int)$mesa['numero'],
                'estado' => $mesa['estado'],
                'pedido_total' => $mesa['pedido_total'],
            ];
        }

        $ultimo_pedido_cliente = $this->pedidoModel->ultimoPedidoCliente();
        $comanda_nueva = null;
        if ($ultimo_pedido_cliente > 0) {
            $nuevo = $this->pedidoModel->ultimoPedidoClienteConMesa();
            if ($nuevo) {
                $stmtMesa = $this->db->prepare("SELECT numero FROM mesas WHERE id = ?");
                $stmtMesa->execute([$nuevo['mesa_id']]);
                $numero = $stmtMesa->fetchColumn();
                if ($numero !== false) {
                    $items = $this->pedidoModel->listarPorMesa($nuevo['mesa_id']);
                    $comanda_nueva = [
                        'mesa_numero' => (int)$numero,
                        'total' => number_format($this->pedidoModel->totalPorMesa($nuevo['mesa_id']), 2, '.', ''),
                        'pdf_base64' => $this->generarPdfComanda($items, $numero),
                    ];
                }
            }
        }

        $mesa_id = $_SESSION['mesa_id'] ?? null;
        $ticket_html = null;
        $total_mesa = null;
        if ($mesa_id) {
            $items = $this->pedidoModel->listarPorMesa($mesa_id);
            $ticket_html = !empty($items) ? $this->ticketHtml($mesa_id) : null;
            $total_mesa = number_format($this->pedidoModel->totalPorMesa($mesa_id), 2, '.', '');
        }

        header('Content-Type: application/json');
        echo json_encode([
            'mesas' => $mesas,
            'ticket_html' => $ticket_html,
            'total_mesa' => $total_mesa,
            'mesa_activa' => $mesa_id,
            'ultimo_pedido_cliente' => $ultimo_pedido_cliente,
            'comanda_nueva' => $comanda_nueva,
        ]);
        exit;
    }

    public function seleccionarMesa() {
        $mesa_id = $_GET['id'];
        $stmt = $this->db->prepare("SELECT estado FROM mesas WHERE id = ?");
        $stmt->execute([$mesa_id]);
        if ($stmt->fetchColumn() == 'libre') {
            $this->mesaModel->cambiarEstado($mesa_id, 'ocupada');
        }
        $_SESSION['mesa_id'] = $mesa_id;

        $ticket_html = $this->ticketHtml($mesa_id);
        $total_mesa = $this->pedidoModel->totalPorMesa($mesa_id);

        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2, '.', '')]);
        exit;
    }

    public function liberarMesa() {
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        header('Content-Type: application/json');

        if ($mesa_id) {
            $this->pedidoModel->eliminarPorMesa($mesa_id);
            $this->mesaModel->liberar($mesa_id);
            unset($_SESSION['mesa_id']);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No hay mesa seleccionada']);
        }
        exit;
    }

    public function cobrarMesa() {
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        header('Content-Type: application/json');

        if ($mesa_id) {
            $items = $this->pedidoModel->listarPorMesa($mesa_id);
            foreach ($items as $item) {
                $this->ventasModel->registrar(
                    $mesa_id,
                    (int)$item['producto_id'],
                    (string)$item['nombre'],
                    (float)$item['precio'],
                    (int)$item['cantidad'],
                    $item['origen'] ?? 'caja'
                );
            }
        }

        $this->liberarMesa();
    }

    public function addAMesa() {
        $producto_id = $_GET['id'];
        $mesa_id = $_SESSION['mesa_id'] ?? null;

        if (!$mesa_id) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Selecciona mesa']);
            exit;
        }

        $this->productoModel->id = $producto_id;
        $this->productoModel->leerUno();

        $this->pedidoModel->agregar(
            $mesa_id,
            (int)$producto_id,
            (string)$this->productoModel->nombre,
            (float)$this->productoModel->precio,
            1,
            'caja'
        );

        $this->mesaModel->cambiarEstado($mesa_id, 'ocupada');
        $total_mesa = $this->pedidoModel->totalPorMesa($mesa_id);
        $this->mesaModel->actualizarTotal($mesa_id, $total_mesa);

        $ticket_html = $this->ticketHtml($mesa_id);

        header('Content-Type: application/json');
        echo json_encode(['ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2, '.', '')]);
        exit;
    }

    public function quitarDeMesa() {
        $producto_id = $_GET['id'];
        $mesa_id = $_SESSION['mesa_id'] ?? null;
        header('Content-Type: application/json');

        if (!$mesa_id) {
            echo json_encode(['error' => 'No hay mesa seleccionada']);
            exit;
        }

        $this->pedidoModel->disminuir($mesa_id, (int)$producto_id);

        $items = $this->pedidoModel->listarPorMesa($mesa_id);
        if (empty($items)) {
            $this->pedidoModel->eliminarPorMesa($mesa_id);
            $this->mesaModel->liberar($mesa_id);
            $_SESSION['mesa_id'] = null;
            $ticket_html = '<tr><td colspan="4" class="text-center text-secondary small py-3">Mesa vacía</td></tr>';
            $total_mesa = 0;
        } else {
            $total_mesa = $this->pedidoModel->totalPorMesa($mesa_id);
            $this->mesaModel->actualizarTotal($mesa_id, $total_mesa);
            $ticket_html = $this->ticketHtml($mesa_id);
        }

        echo json_encode(['ticket_html' => $ticket_html, 'total_mesa' => number_format($total_mesa, 2, '.', '')]);
        exit;
    }

    public function finDeDia() {
        header('Content-Type: application/json');

        try {
            $fecha = date('Y-m-d');
            $items = $this->ventasModel->ventasDelDia($fecha);
            $total = $this->ventasModel->totalDelDia($fecha);

            if (empty($items)) {
                echo json_encode(['success' => false, 'error' => 'No hay ventas registradas hoy.']);
                exit;
            }

            $pdf_base64 = null;
            $pdf_error = null;
            try {
                $pdf_base64 = $this->generarPdfFinDeDia($items, $total, $fecha);
            } catch (Throwable $e) {
                error_log("finDeDia PDF: " . $e->getMessage());
                $pdf_error = $e->getMessage();
            }

            $escpos_base64 = $this->generarEscPosFinDeDia($items, $total, $fecha);

            echo json_encode([
                'success' => true,
                'fecha' => $fecha,
                'total' => number_format($total, 2, '.', ''),
                'items' => $items,
                'pdf_base64' => $pdf_base64,
                'pdf_error' => $pdf_error,
                'escpos_base64' => $escpos_base64,
            ]);
        } catch (Throwable $e) {
            error_log("finDeDia: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Error interno al generar el informe: ' . $e->getMessage()]);
        }
        exit;
    }

    private function generarPdfFinDeDia($items, $total, $fecha) {
        $ancho = 226.77;
        $margen = 12;
        $tam_base = 8.5;

        $lineas = [];
        $lineas[] = ['EL BUEN GUSTO', 11, true, 'center'];
        $lineas[] = ['Informe Fin de Día', 9, true, 'center'];
        $lineas[] = [date('d/m/Y', strtotime($fecha)) . '  ' . date('H:i'), $tam_base, false, 'center'];
        $lineas[] = 'sep';
        $lineas[] = [$this->padEscPos('Producto', 22) . $this->padEscPos('Cant', 6) . $this->padEscPosR('Importe', 10), $tam_base, true, 'left'];
        $lineas[] = 'sep';
        foreach ($items as $it) {
            $nombre = mb_strtoupper(mb_substr($it['nombre'], 0, 22, 'UTF-8'), 'UTF-8');
            $cant = 'x' . (int)$it['cantidad'];
            $importe = '€' . number_format((float)$it['precio'] * (int)$it['cantidad'], 2, ',', '.');
            $lineas[] = [$nombre, $tam_base, false, 'left'];
            $lineas[] = [$this->padEscPos($cant, 8) . $this->padEscPosR($importe, 14), $tam_base, false, 'left'];
        }
        $lineas[] = 'sep';
        $lineas[] = ['TOTAL: €' . number_format($total, 2, ',', '.'), 10, true, 'right'];
        $lineas[] = ['Gracias por su compra', $tam_base, false, 'center'];

        $alto = 40;
        foreach ($lineas as $l) {
            $alto += ($l === 'sep') ? 7 : 12.5;
        }
        $alto += 30;

        $content = '';
        $y = $alto - 30;
        foreach ($lineas as $l) {
            if ($l === 'sep') {
                $content .= sprintf("%.2f %.2f m %.2f %.2f l S\n", $margen, $y, $ancho - $margen, $y);
                $y -= 7;
                continue;
            }
            list($texto, $tam, $negrita, $align) = $l;
            $str = $this->pdfEnc($texto);
            $sw = strlen($str) * 0.6 * $tam;
            $x = $margen;
            if ($align === 'center') $x = ($ancho - $sw) / 2;
            if ($align === 'right') $x = $ancho - $margen - $sw;
            $font = $negrita ? 'F2' : 'F1';
            $y -= 12.5;
            $content .= sprintf("BT /%s %.1f Tf %.2f %.2f Td (%s) Tj ET\n", $font, $tam, $x, $y, $str);
        }

        $media = sprintf("[0 0 %.2f %.2f]", $ancho, $alto);
        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox $media /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>",
            4 => "<< /Length " . strlen($content) . " >>\nstream\n$content\nendstream",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>",
            6 => "<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $num => $obj) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "$num 0 obj\n$obj\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $num => $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";

        return base64_encode($pdf);
    }

    private function pdfEnc($texto) {
        $convertido = iconv('UTF-8', 'CP1252//TRANSLIT//IGNORE', $texto);
        if ($convertido === false) {
            $convertido = preg_replace('/[^\x20-\x7E]/', '?', $texto);
        }
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $convertido);
    }

    private function generarEscPosFinDeDia($items, $total, $fecha) {
        $out = "\x1B\x40"; // ESC @ inicializar

        $out .= "\x1B\x61\x01"; // centrar
        $out .= "\x1D\x21\x11"; // fuente doble (ancho x alto)
        $out .= $this->textoEscPos("EL BUEN GUSTO") . "\x0A";
        $out .= "\x1D\x21\x00"; // fuente normal
        $out .= $this->textoEscPos("Informe Fin de Día") . "\x0A";
        $out .= $this->textoEscPos("Fecha: " . date('d/m/Y', strtotime($fecha))) . "\x0A\x0A";

        $out .= "\x1B\x61\x00"; // izquierda
        $out .= $this->textoEscPos(str_repeat('-', 32)) . "\x0A";
        $out .= "\x1B\x45\x01"; // negrita ON
        $out .= $this->textoEscPos($this->padEscPos("Producto", 16) . $this->padEscPos("Cant", 6) . $this->padEscPosR("Importe", 10)) . "\x0A";
        $out .= "\x1B\x45\x00"; // negrita OFF
        $out .= $this->textoEscPos(str_repeat('-', 32)) . "\x0A";

        foreach ($items as $it) {
            $nombre = $this->padEscPos($it['nombre'], 32);
            $cant = "x" . (int)$it['cantidad'];
            $importe = "€" . number_format((float)$it['precio'] * (int)$it['cantidad'], 2);
            $out .= $this->textoEscPos($nombre) . "\x0A";
            $out .= $this->textoEscPos("  " . $this->padEscPos($cant, 10) . $this->padEscPosR($importe, 20)) . "\x0A";
        }

        $out .= $this->textoEscPos(str_repeat('-', 32)) . "\x0A";
        $out .= "\x1B\x61\x02"; // derecha
        $out .= "\x1B\x45\x01";
        $out .= $this->textoEscPos("TOTAL: €" . number_format($total, 2)) . "\x0A";
        $out .= "\x1B\x45\x00";

        $out .= "\x1B\x61\x01"; // centrar
        $out .= $this->textoEscPos("Gracias por su compra") . "\x0A";
        $out .= "\x0A\x0A\x0A";
        $out .= "\x1D\x56\x42"; // corte parcial

        return base64_encode($out);
    }

    private function generarPdfComanda($items, $numero) {
        $ancho = 226.77;
        $margen = 12;
        $tam_base = 8.5;

        $comentario = '';
        $para_llevar = false;
        foreach ($items as $item) {
            $c = trim($item['comentario'] ?? '');
            if ($c !== '' && $comentario === '') $comentario = $c;
            if (!empty($item['para_llevar'])) $para_llevar = true;
        }

        $lineas = [];
        $lineas[] = ['EL BUEN GUSTO', 11, true, 'center'];
        $lineas[] = ['COMANDA', 9, true, 'center'];
        $lineas[] = ['MESA Nº ' . (int)$numero, $tam_base, true, 'center'];
        $lineas[] = [date('d/m/Y') . '  ' . date('H:i'), $tam_base, false, 'center'];
        $lineas[] = 'sep';
        $lineas[] = [$this->padEscPos('Producto', 22) . $this->padEscPos('Cant', 6) . $this->padEscPosR('Importe', 10), $tam_base, true, 'left'];
        $lineas[] = 'sep';
        foreach ($items as $it) {
            $nombre = mb_strtoupper(mb_substr($it['nombre'], 0, 22, 'UTF-8'), 'UTF-8');
            $cant = 'x' . (int)$it['cantidad'];
            $importe = '€' . number_format((float)$it['precio'] * (int)$it['cantidad'], 2, ',', '.');
            $lineas[] = [$nombre, $tam_base, false, 'left'];
            $lineas[] = [$this->padEscPos($cant, 8) . $this->padEscPosR($importe, 14), $tam_base, false, 'left'];
        }
        $lineas[] = 'sep';
        if ($para_llevar) $lineas[] = ['PARA LLEVAR', 10, true, 'center'];
        if ($comentario !== '') {
            $lineas[] = ['NOTA: ' . $this->padEscPos($comentario, 34), $tam_base, false, 'left'];
        }
        $lineas[] = ['Enviada a cocina', $tam_base, false, 'center'];

        $alto = 40;
        foreach ($lineas as $l) {
            $alto += ($l === 'sep') ? 7 : 12.5;
        }
        $alto += 30;

        $content = '';
        $y = $alto - 30;
        foreach ($lineas as $l) {
            if ($l === 'sep') {
                $content .= sprintf("%.2f %.2f m %.2f %.2f l S\n", $margen, $y, $ancho - $margen, $y);
                $y -= 7;
                continue;
            }
            list($texto, $tam, $negrita, $align) = $l;
            $str = $this->pdfEnc($texto);
            $sw = strlen($str) * 0.6 * $tam;
            $x = $margen;
            if ($align === 'center') $x = ($ancho - $sw) / 2;
            if ($align === 'right') $x = $ancho - $margen - $sw;
            $font = $negrita ? 'F2' : 'F1';
            $y -= 12.5;
            $content .= sprintf("BT /%s %.1f Tf %.2f %.2f Td (%s) Tj ET\n", $font, $tam, $x, $y, $str);
        }

        $media = sprintf("[0 0 %.2f %.2f]", $ancho, $alto);
        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox $media /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R >> >> >>",
            4 => "<< /Length " . strlen($content) . " >>\nstream\n$content\nendstream",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>",
            6 => "<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $num => $obj) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "$num 0 obj\n$obj\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $num => $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";

        return base64_encode($pdf);
    }

    public function comandaPdf() {
        header('Content-Type: application/json');
        try {
            $mesa_id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$mesa_id) {
                echo json_encode(['success' => false, 'error' => 'Mesa no válida.']);
                exit;
            }
            $items = $this->pedidoModel->listarPorMesa($mesa_id);
            if (empty($items)) {
                echo json_encode(['success' => false, 'error' => 'La mesa no tiene pedido.']);
                exit;
            }
            $stmt = $this->db->prepare("SELECT numero FROM mesas WHERE id = ?");
            $stmt->execute([$mesa_id]);
            $numero = $stmt->fetchColumn();
            if ($numero === false) {
                echo json_encode(['success' => false, 'error' => 'La mesa no existe.']);
                exit;
            }
            echo json_encode([
                'success' => true,
                'mesa_numero' => (int)$numero,
                'pdf_base64' => $this->generarPdfComanda($items, $numero),
            ]);
        } catch (Throwable $e) {
            error_log("comandaPdf: " . $e->getMessage());
            echo json_encode(['success' => false, 'error' => 'Error interno al generar la comanda PDF.']);
        }
        exit;
    }

    private function textoEscPos($texto) {
        $encodings = ['CP858', 'CP437', 'CP850', 'ISO-8859-1'];
        $disponibles = mb_list_encodings();
        foreach ($encodings as $enc) {
            if (!in_array($enc, $disponibles, true)) continue;
            try {
                $encoded = mb_convert_encoding($texto, $enc, 'UTF-8');
                if ($encoded !== false) return $encoded;
            } catch (Throwable $e) {
                continue;
            }
        }
        return iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
    }

    private function padEscPos($texto, $n) {
        $len = mb_strlen($texto, 'UTF-8');
        if ($len >= $n) return mb_substr($texto, 0, $n, 'UTF-8');
        return $texto . str_repeat(' ', $n - $len);
    }

    private function padEscPosR($texto, $n) {
        $len = mb_strlen($texto, 'UTF-8');
        if ($len >= $n) return mb_substr($texto, 0, $n, 'UTF-8');
        return str_repeat(' ', $n - $len) . $texto;
    }
}
