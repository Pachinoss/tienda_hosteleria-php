# Configuración de Base de Datos — nombre de tu local

Guía completa para crear la base de datos de la aplicación y que funcione correctamente.

---

## 1. Parámetros de conexión

### Producción (hosting)
| Parámetro | Valor |
|---|---|
| Host | `fdb1027.runhosting.com` |
| Puerto | `3307` |
| Base de datos | `4776966_dbtienda` |
| Usuario | `4776966_dbtienda` |
| Contraseña | `231988aA` |

### Local (XAMPP)
| Parámetro | Valor |
|---|---|
| Host | `127.0.0.1` |
| Puerto | `3306` |
| Base de datos | `db_tienda` |
| Usuario | `root` |
| Contraseña | `231988aA` |

---

## 2. Crear la base de datos

```sql
CREATE DATABASE IF NOT EXISTS `4776966_dbtienda` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `4776966_dbtienda`;
```

> En local usa `CREATE DATABASE IF NOT EXISTS db_tienda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`

---

## 3. Tablas

### Tabla `productos`

```sql
CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT NOT NULL,
    categoria VARCHAR(50) NOT NULL DEFAULT 'platos_principales',
    precio DECIMAL(10,2),
    imagen VARCHAR(255),
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

### Tabla `mesas`

```sql
CREATE TABLE IF NOT EXISTS mesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero INT NOT NULL UNIQUE,
    estado VARCHAR(20) DEFAULT 'libre' COMMENT 'libre, ocupada, reservada',
    pedido_total DECIMAL(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 4. Datos semilla

### 8 mesas

```sql
INSERT IGNORE INTO mesas (numero, estado, pedido_total) VALUES
(1, 'libre', 0.00),
(2, 'libre', 0.00),
(3, 'libre', 0.00),
(4, 'libre', 0.00),
(5, 'libre', 0.00),
(6, 'libre', 0.00),
(7, 'libre', 0.00),
(8, 'libre', 0.00);
```

### 10 productos de ejemplo

```sql
INSERT INTO productos (id, nombre, descripcion, categoria, precio, imagen) VALUES
(1,  'Bandeja Paisa',         'Abundante plato con frijoles, arroz, chicharrón, carne molida, plátano maduro, huevo frito, arepa y aguacate.', 'platos_principales', 18.50, ''),
(2,  'Ajiaco Santafereño',    'Sopa tradicional de pollo con tres tipos de papa, mazorca, guascas, acompañada de crema de leche y alcaparras.', 'platos_principales', 15.00, ''),
(3,  'Sancocho de Gallina',   'Caldo sustancioso de gallina con papa, yuca, plátano verde y mazorca.', 'platos_principales', 16.00, ''),
(4,  'Empanadas Colombianas', 'Empanadas de masa de maíz amarillo, rellenas de carne desmechada y papa.', 'platos_principales', 6.50,  ''),
(5,  'Arepa de Huevo',        'Arepa de maíz amarillo frita, rellena con un huevo entero.', 'platos_principales', 5.50, ''),
(6,  'Café Colombiano',       'Café 100% colombiano de altura, preparado en filtro.', 'desayunos', 2.50, ''),
(7,  'Chocolate Santafereño', 'Chocolate caliente tradicional con queso y pan.', 'desayunos', 3.50, ''),
(8,  'Jugo de Lulo',          'Refrescante jugo natural de lulo colombiano.', 'jugos', 4.00, ''),
(9,  'Limonada de Coco',      'Limonada cremosa con leche de coco.', 'refrescos', 4.50, ''),
(10, 'Postre de Tres Leches', 'Bizcocho bañado en tres tipos de leche.', 'postres', 5.50, '');
```

---

## 5. Categorías válidas

| Categoría | Uso |
|---|---|
| `platos_principales` | Platos principales 🍔 |
| `desayunos` | Desayunos ☀️ |
| `jugos` | Jugos 🥤 |
| `refrescos` | Refrescos 🍹 |
| `postres` | Postres 🍰 |

---

## 6. Credenciales de administrador

| Parámetro | Valor |
|---|---|
| Usuario | `dueño` |
| Contraseña | `1234` |

---

## 7. Verificación final

Después de ejecutar todo el SQL, comprueba:

```sql
USE `4776966_dbtienda`;
SHOW TABLES;                          -- Debe mostrar: productos, mesas
SELECT COUNT(*) FROM productos;       -- Debe mostrar: 10
SELECT COUNT(*) FROM mesas;           -- Debe mostrar: 8
```

La aplicación queda lista para usarse con el login de admin (`dueño` / `1234`).
