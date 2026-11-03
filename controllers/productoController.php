<?php
/**
 * ============================================================================
 * PRODUCTO CONTROLLER — CRUD del catalogo (vistas de administracion)
 * ============================================================================
 * Rutas : listar (carta), ver (detalle publico), nuevo, editar y borrar.
 * - nuevo/editar/borrar validan el token CSRF antes de escribir en BD.
 * - Las imagenes subidas se procesan con procesarImagenSubida() (helpers) y,
 *   al editar/borrar, se eliminan los ficheros antiguos locales.
 * - Tras cada operacion redirige a index.php?action=listar.
 * ============================================================================
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/producto.php';
require_once __DIR__ . '/../config/helpers.php';

class ProductoController {
    private $producto;
    private $db;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->producto = new Producto($this->db);
    }

    public function getProducto() {
        return $this->producto;
    }

    public function listar() {
        $stmt = $this->producto->leerTodos();
        require_once __DIR__ . '/../views/listar.php';
    }

    public function ver($id) {
        $this->producto->id = $id;
        $this->producto->leerUno();
        require_once __DIR__ . '/../views/ver.php';
    }

    public function nuevo() {
        if ($_POST) {
            if (!validarTokenCsrf($_POST['_token'] ?? '')) {
                redirigirConError('index.php?action=nuevo', 'Token de seguridad inválido');
            }
            $this->producto->nombre = $_POST['nombre'];
            $this->producto->descripcion = $_POST['descripcion'];
            $this->producto->precio = $_POST['precio'];
            $this->producto->categoria = $_POST['categoria'];

            if (($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $ruta = procesarImagenSubida($_FILES['imagen']);
                if ($ruta === false) {
                    redirigirConError('index.php?action=nuevo', 'No se pudo convertir la imagen a WebP. Usa JPG, PNG, WEBP, GIF, BMP o AVIF (máx. 5 MB y 16 megapíxeles). El servidor necesita GD con soporte WebP.');
                }
                $this->producto->imagen = $ruta;
            } else {
                $url = trim($_POST['imagen_url'] ?? '');
                if ($url !== '' && !validarUrlImagen($url)) {
                    redirigirConError('index.php?action=nuevo', 'Introduce una URL de imagen válida (http o https).');
                }
                $this->producto->imagen = $url !== '' ? procesarImagenDesdeUrl($url) : '';
                if ($this->producto->imagen === false) {
                    redirigirConError('index.php?action=nuevo', 'No se pudo descargar y convertir la imagen. Usa un enlace público directo a una imagen compatible de hasta 5 MB.');
                }
            }

            if($this->producto->crear()) {
                logActividad('CREAR', "Producto: {$_POST['nombre']}");
                header("Location: index.php?action=listar");
                exit;
            }
            redirigirConError('index.php?action=nuevo', 'Error al guardar el producto');
        }
        require_once __DIR__ . '/../views/nuevo.php';
    }

    public function editar($id) {
        $this->producto->id = $id;

        if ($_POST) {
            if (!validarTokenCsrf($_POST['_token'] ?? '')) {
                redirigirConError("index.php?action=editar&id=$id", 'Token de seguridad inválido');
            }
            if (!$this->producto->leerUno()) {
                redirigirConError('index.php?action=listar', 'El plato no existe.');
            }
            $imagen_anterior = $this->producto->imagen;
            $this->producto->nombre = $_POST['nombre'];
            $this->producto->descripcion = $_POST['descripcion'];
            $this->producto->precio = $_POST['precio'];
            $this->producto->categoria = $_POST['categoria'];

            if (($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $ruta = procesarImagenSubida($_FILES['imagen']);
                if ($ruta === false) {
                    redirigirConError("index.php?action=editar&id=$id", 'No se pudo convertir la imagen a WebP. Usa JPG, PNG, WEBP, GIF, BMP o AVIF (máx. 5 MB y 16 megapíxeles). El servidor necesita GD con soporte WebP.');
                }
                $this->producto->imagen = $ruta;
            } else {
                $url = trim($_POST['imagen_url'] ?? '');
                if ($url !== '' && !validarUrlImagen($url)) {
                    redirigirConError("index.php?action=editar&id=$id", 'Introduce una URL de imagen válida (http o https).');
                }
                $this->producto->imagen = $url !== '' ? procesarImagenDesdeUrl($url) : $imagen_anterior;
                if ($this->producto->imagen === false) {
                    redirigirConError("index.php?action=editar&id=$id", 'No se pudo descargar y convertir la imagen. Usa un enlace público directo a una imagen compatible de hasta 5 MB.');
                }
            }

            if($this->producto->actualizar()) {
                // Borrar solo subidas propias, despues de guardar correctamente.
                if ($imagen_anterior !== $this->producto->imagen
                    && preg_match('~^views/public/img/productos/[a-f0-9]{32}\.(jpg|png|webp|gif)$~D', $imagen_anterior ?? '')) {
                    $ruta_antigua = __DIR__ . '/../' . $imagen_anterior;
                    if (is_file($ruta_antigua)) unlink($ruta_antigua);
                }
                logActividad('EDITAR', "ID: $id - Producto: {$_POST['nombre']}");
                header("Location: index.php?action=listar");
                exit;
            }
            redirigirConError("index.php?action=editar&id=$id", 'Error al actualizar el producto');
        } else {
            $this->producto->leerUno();
        }
        require_once __DIR__ . '/../views/editar.php';
    }

    public function borrar($id) {
        $this->producto->id = $id;

        if ($_POST) {
            if (!validarTokenCsrf($_POST['_token'] ?? '')) {
                redirigirConError("index.php?action=borrar&id=$id", 'Token de seguridad inválido');
            }
            $this->producto->leerUno();
            if ($this->producto->eliminar()) {
                if (!empty($this->producto->imagen) && !str_starts_with($this->producto->imagen, 'http')) {
                    $ruta_archivo = __DIR__ . '/../' . $this->producto->imagen;
                    if (file_exists($ruta_archivo)) unlink($ruta_archivo);
                }
                logActividad('BORRAR', "ID: $id - Producto: {$this->producto->nombre}");
                header("Location: index.php?action=listar");
                exit;
            }
            redirigirConError("index.php?action=borrar&id=$id", 'Error al eliminar el producto');
        } else {
            $this->producto->leerUno();
        }
        require_once __DIR__ . '/../views/borrar.php';
    }
}
