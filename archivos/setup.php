<?php
/**
 * Asistente de instalación local para El Buen Gusto.
 * Ejecuta: http://localhost/Proyectos/tienda_hosteleria-php/setup.php
 */

// Cargar configuración
$host = '127.0.0.1';
$port = '3307';
$user = 'root';
$pass = '';
$dbname = 'db_tienda';

$mensajes = [];
$error = false;

// Conexión sin base de datos (para crearla)
try {
    $pdo = new PDO("mysql:host=$host;port=$port", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    $mensajes[] = ['tipo' => 'success', 'texto' => '✅ Conexión a MySQL exitosa'];

    // Crear base de datos
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $mensajes[] = ['tipo' => 'success', 'texto' => "✅ Base de datos '$dbname' creada o ya existente"];

    // Conectar a la base de datos
    $pdo->exec("USE `$dbname`");

    // Crear tabla productos
    $pdo->exec("CREATE TABLE IF NOT EXISTS productos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(100) NOT NULL,
        descripcion TEXT NOT NULL,
        categoria VARCHAR(50) NOT NULL DEFAULT 'platos_principales',
        precio DECIMAL(10,2),
        imagen VARCHAR(255),
        creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $mensajes[] = ['tipo' => 'success', 'texto' => '✅ Tabla `productos` lista'];

    // Crear tabla mesas
    $pdo->exec("CREATE TABLE IF NOT EXISTS mesas (
        id INT AUTO_INCREMENT PRIMARY KEY,
        numero INT NOT NULL UNIQUE,
        estado VARCHAR(20) DEFAULT 'libre' COMMENT 'libre, ocupada, reservada',
        pedido_total DECIMAL(10,2) DEFAULT 0.00
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $mensajes[] = ['tipo' => 'success', 'texto' => '✅ Tabla `mesas` lista'];

    // Insertar mesas si no existen
    $count = $pdo->query("SELECT COUNT(*) FROM mesas")->fetchColumn();
    if ($count == 0) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO mesas (numero, estado, pedido_total) VALUES (?, 'libre', 0.00)");
        for ($i = 1; $i <= 8; $i++) {
            $stmt->execute([$i]);
        }
        $mensajes[] = ['tipo' => 'success', 'texto' => '✅ 8 mesas insertadas'];
    } else {
        $mensajes[] = ['tipo' => 'info', 'texto' => "ℹ️ $count mesas ya existen"];
    }

    // Insertar productos semilla si no hay ninguno
    $count = $pdo->query("SELECT COUNT(*) FROM productos")->fetchColumn();
    if ($count == 0) {
        $productos = [
            [1, 'Bandeja Paisa', 'Abundante plato con frijoles, arroz, chicharrón, carne molida, plátano maduro, huevo frito, arepa y aguacate.', 'platos_principales', 18.50, 'https://comedera.com/wp-content/uploads/sites/9/2021/11/bandeja-paisa-colombiana.jpg?w=500&h=500&crop=1'],
            [2, 'Ajiaco Santafereño', 'Sopa tradicional de pollo con tres tipos de papa, mazorca, guascas, acompañada de crema de leche y alcaparras.', 'platos_principales', 15.00, 'https://img-global.cpcdn.com/steps/384a8ecf9e698929/400x400cq80/photo.jpg'],
            [3, 'Sancocho de Gallina', 'Caldo sustancioso de gallina con papa, yuca, plátano verde y mazorca.', 'platos_principales', 16.00, ''],
            [4, 'Empanadas Colombianas', 'Empanadas de masa de maíz amarillo, rellenas de carne desmechada y papa.', 'platos_principales', 6.50, ''],
            [5, 'Arepa de Huevo', 'Arepa de maíz amarillo frita, rellena con un huevo entero.', 'platos_principales', 5.50, ''],
            [6, 'Café Colombiano', 'Café 100% colombiano de altura, preparado en filtro.', 'desayunos', 2.50, ''],
            [7, 'Chocolate Santafereño', 'Chocolate caliente tradicional con queso y pan.', 'desayunos', 3.50, ''],
            [8, 'Jugo de Lulo', 'Refrescante jugo natural de lulo colombiano.', 'jugos', 4.00, ''],
            [9, 'Limonada de Coco', 'Limonada cremosa con leche de coco.', 'refrescos', 4.50, ''],
            [10, 'Postre de Tres Leches', 'Bizcocho bañado en tres tipos de leche.', 'postres', 5.50, ''],
        ];
        $stmt = $pdo->prepare("INSERT INTO productos (id, nombre, descripcion, categoria, precio, imagen) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($productos as $p) {
            $stmt->execute($p);
        }
        $mensajes[] = ['tipo' => 'success', 'texto' => '✅ 10 productos de ejemplo insertados'];
    } else {
        $mensajes[] = ['tipo' => 'info', 'texto' => "ℹ️ $count productos ya existen"];
    }

    // Crear directorio de uploads
    $upload_dir = __DIR__ . '/views/public/img/productos';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
        $mensajes[] = ['tipo' => 'success', 'texto' => '✅ Directorio de uploads creado'];
    }

} catch (PDOException $e) {
    $error = true;
    $mensajes[] = ['tipo' => 'danger', 'texto' => '❌ Error: ' . $e->getMessage()];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalación - El Buen Gusto</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #fff8f0; }
        .card { border: none; border-radius: 12px; }
    </style>
</head>
<body class="d-flex align-items-center min-vh-100">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card shadow-lg p-4">
                    <div class="text-center mb-4">
                        <img src="views/public/img/logoenpng.png" alt="Logo" width="80" height="80" class="rounded-circle border border-warning mb-3">
                        <h2 class="fw-bold">El Buen Gusto</h2>
                        <p class="text-muted">Asistente de instalación local</p>
                    </div>

                    <?php foreach ($mensajes as $msg): ?>
                        <div class="alert alert-<?php echo $msg['tipo']; ?> py-2 small mb-2">
                            <?php echo $msg['texto']; ?>
                        </div>
                    <?php endforeach; ?>

                    <hr class="my-4">

                    <?php if (!$error): ?>
                        <div class="text-center">
                            <a href="index.php" class="btn btn-warning btn-lg fw-bold px-5">
                                <i class="fas fa-arrow-right me-2"></i> Ir a la App
                            </a>
                            <p class="text-muted small mt-3">
                                <strong>Admin:</strong> usuario: <code>dueño</code> / contraseña: <code>1234</code>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning small">
                            <strong>⚠️ No se pudo conectar a MySQL.</strong><br>
                            Asegúrate de que MySQL esté iniciado en XAMPP (puerto 3306).
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
