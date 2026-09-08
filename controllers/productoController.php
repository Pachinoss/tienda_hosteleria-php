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

            if (!empty($_FILES['imagen']['name'])) {
                $ruta = procesarImagenSubida($_FILES['imagen']);
                if ($ruta === false) {
                    redirigirConError('index.php?action=nuevo', 'Error al procesar la imagen. Formatos: JPG, PNG, WEBP, GIF. Máx 5MB.');
                }
                $this->producto->imagen = $ruta;
            } else {
                $this->producto->imagen = $_POST['imagen_url'] ?? '';
            }

            // Nuevo modelo 3D
            if (!empty($_FILES['modelo_3d']['name'])) {
                $ruta_3d = procesarModeloSubido($_FILES['modelo_3d']);
                if ($ruta_3d === false) {
                    redirigirConError('index.php?action=nuevo', 'Error al procesar el modelo 3D. Formatos: GLB, GLTF. Máx 10MB.');
                }
                $this->producto->modelo_3d = $ruta_3d;
            } else {
                $this->producto->modelo_3d = null;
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
            $this->producto->nombre = $_POST['nombre'];
            $this->producto->descripcion = $_POST['descripcion'];
            $this->producto->precio = $_POST['precio'];
            $this->producto->categoria = $_POST['categoria'];

            if (!empty($_FILES['imagen']['name'])) {
                $ruta = procesarImagenSubida($_FILES['imagen']);
                if ($ruta === false) {
                    redirigirConError("index.php?action=editar&id=$id", 'Error al procesar la imagen. Formatos: JPG, PNG, WEBP, GIF. Máx 5MB.');
                }
                if (!empty($this->producto->imagen) && !str_starts_with($this->producto->imagen, 'http')) {
                    $ruta_antigua = __DIR__ . '/../' . $this->producto->imagen;
                    if (file_exists($ruta_antigua)) unlink($ruta_antigua);
                }
                $this->producto->imagen = $ruta;
            } else {
                $this->producto->imagen = $_POST['imagen_actual'] ?? '';
            }

            // Nuevo modelo 3D
            if (!empty($_FILES['modelo_3d']['name'])) {
                $ruta_3d = procesarModeloSubido($_FILES['modelo_3d']);
                if ($ruta_3d === false) {
                    redirigirConError("index.php?action=editar&id=$id", 'Error al procesar el modelo 3D. Formatos: GLB, GLTF. Máx 10MB.');
                }
                if (!empty($this->producto->modelo_3d)) {
                    $ruta_antigua_3d = __DIR__ . '/../' . $this->producto->modelo_3d;
                    if (file_exists($ruta_antigua_3d)) unlink($ruta_antigua_3d);
                }
                $this->producto->modelo_3d = $ruta_3d;
            } else {
                $this->producto->modelo_3d = $_POST['modelo_actual'] ?? null;
            }

            if($this->producto->actualizar()) {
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
