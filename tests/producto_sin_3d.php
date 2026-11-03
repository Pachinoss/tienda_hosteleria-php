<?php
// CRUD aislado en memoria, sin cargar .env ni conectar a la base del negocio.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../models/producto.php';
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('CREATE TABLE productos (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, descripcion TEXT NOT NULL, precio NUMERIC, imagen TEXT, categoria TEXT)');
$producto = new Producto($db);
$producto->nombre = 'Plato de prueba';
$producto->descripcion = 'Descripción de prueba';
$producto->precio = '12.50';
$producto->imagen = '';
$producto->categoria = 'platos_principales';
if (!$producto->crear()) throw new RuntimeException('No se pudo crear el producto');
$producto->id = (int)$db->lastInsertId();
$producto->nombre = 'Plato actualizado';
$producto->precio = '14.25';
$producto->imagen = 'https://example.com/plato.jpg?width=800&format=webp';
if (!$producto->actualizar()) throw new RuntimeException('No se pudo actualizar el producto');
$lectura = new Producto($db);
$lectura->id = $producto->id;
if (!$lectura->leerUno() || $lectura->nombre !== 'Plato actualizado' || (float)$lectura->precio !== 14.25) {
    throw new RuntimeException('El detalle no conserva los cambios');
}
if ($lectura->imagen !== $producto->imagen) throw new RuntimeException('La URL de imagen no conserva sus parámetros');
if (count($lectura->leerTodos()->fetchAll(PDO::FETCH_ASSOC)) !== 1) throw new RuntimeException('Listado incorrecto');
if (!$lectura->eliminar() || $db->query('SELECT COUNT(*) FROM productos')->fetchColumn() != 0) throw new RuntimeException('Borrado incorrecto');
restore_error_handler();
echo "OK: crear, actualizar, leer, listar y borrar productos sin columna 3D; base aislada en memoria.\n";
