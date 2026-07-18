-- creamos BD de tienda
CREATE DATABASE IF NOT EXISTS db_tienda
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    
USE db_tienda;

  -- Tabla de usuarios (productos)
  CREATE TABLE productos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    descripcion TEXT NOT NULL ,
    precio 		DECIMAL(10.2) ,
	imagen 		VARCHAR(255) ,
    creado_en   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  );

SELECT * FROM db_tienda.productos;

-- Tabla de mesas (NUEVA)
CREATE TABLE IF NOT EXISTS mesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero INT NOT NULL UNIQUE,
    estado VARCHAR(20) DEFAULT 'libre' COMMENT 'libre, ocupada, reservada',
    pedido_total DECIMAL(10,2) DEFAULT 0.00
);

-- Insertamos 8 mesas, todas LIBRES
INSERT INTO mesas (numero, estado, pedido_total) VALUES 
(1, 'libre', 0.00),
(2, 'libre', 0.00),
(3, 'libre', 0.00),
(4, 'libre', 0.00),
(5, 'libre', 0.00),
(6, 'libre', 0.00),
(7, 'libre', 0.00),
(8, 'libre', 0.00);


-- 1. AÑADIMOS LA NUEVA COLUMNA 'CATEGORÍA' A LA TABLA PRODUCTOS
ALTER TABLE db_tienda.productos ADD COLUMN categoria VARCHAR(50) NOT NULL DEFAULT 'platos_principales' AFTER descripcion;

-- 2. ACTUALIZAMOS LOS PRODUCTOS ANTIGUOS (Los primeros 21 platos) PARA QUE TENGAN SU CATEGORÍA CORRECTA
UPDATE db_tienda.productos SET categoria = 'platos_principales' WHERE id <= 21;

-- ==========================================
-- 3. INSERTAMOS LOS NUEVOS PRODUCTOS
-- ==========================================

-- REFRESCOS
INSERT INTO productos (nombre, descripcion, precio, imagen, creado_en, categoria) VALUES
('Colombiana', 'Refresco gaseoso sabor a cola al champaña, bebida emblemática de Colombia ideal para acompañar cualquier plato.', 2.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4a/Colombiana_drink.jpg/500px-Colombiana_drink.jpg', '2026-07-16 12:58:45', 'refrescos'),
('Manzana Postobón', 'Gaseosa colombiana dulce y refrescante con un característico sabor y color a manzana rosada.', 2.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/0f/Postobon_Manzana.jpg/500px-Postobon_Manzana.jpg', '2026-07-16 12:58:45', 'refrescos'),
('Pony Malta', 'Bebida de malta pasteurizada, dulce, nutritiva y sin alcohol. Un clásico colombiano.', 2.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4a/Pony_Malta.jpg/500px-Pony_Malta.jpg', '2026-07-16 12:58:45', 'refrescos'),
('Uva Postobón', 'Gaseosa tradicional colombiana con un intenso y dulce sabor a uva.', 2.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7e/Grape_soda.jpg/500px-Grape_soda.jpg', '2026-07-16 12:58:45', 'refrescos'),
('Coca-Cola Sabor Original', 'Bebida carbonatada de cola, el clásico refresco mundial servido bien frío.', 2.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/84/Coca-Cola_glass_bottle.jpg/500px-Coca-Cola_glass_bottle.jpg', '2026-07-16 12:58:45', 'refrescos'),
('Coca-Cola Zero', 'Bebida carbonatada de cola sin azúcar y sin calorías.', 2.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f5/Coca-Cola_Zero_bottle.jpg/500px-Coca-Cola_Zero_bottle.jpg', '2026-07-16 12:58:45', 'refrescos'),
('Sprite', 'Refresco carbonatado transparente con sabor cítrico a limón y lima.', 2.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8f/Sprite_bottle.jpg/500px-Sprite_bottle.jpg', '2026-07-16 12:58:45', 'refrescos'),
('Jugo de Lulo', 'Jugo natural de lulo, fruta tropical con un equilibrio perfecto entre dulce y ácido. Refrescante y espeso.', 3.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1b/Lulo_juice.jpg/500px-Lulo_juice.jpg', '2026-07-16 12:58:45', 'jugos'),
('Jugo de Mora', 'Jugo natural de mora batido, espeso y dulce, un acompañante clásico en los almuerzos colombianos.', 3.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6f/Mora_juice.jpg/500px-Mora_juice.jpg', '2026-07-16 12:58:45', 'jugos'),
('Jugo de Maracuyá', 'Jugo natural de la fruta de la pasión, refrescante, cítrico y muy tropical.', 3.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/e/ef/Passion_fruit_juice.jpg/500px-Passion_fruit_juice.jpg', '2026-07-16 12:58:45', 'jugos'),
('Limonada de Coco', 'Bebida refrescante y cremosa típica de la costa, a base de zumo de limón, crema de coco y hielo frappé.', 4.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/2c/Coconut_lemonade.jpg/500px-Coconut_lemonade.jpg', '2026-07-16 12:58:45', 'jugos'),
('Limonada Natural', 'Clásica limonada natural preparada al momento con limones frescos y mucho hielo.', 3.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d4/Lemonade.jpg/500px-Lemonade.jpg', '2026-07-16 12:58:45', 'jugos'),
('Té Helado (Ice Tea)', 'Té negro frío con sabor a limón o durazno, ideal para calmar la sed.', 2.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6c/Iced_tea.jpg/500px-Iced_tea.jpg', '2026-07-16 12:58:45', 'refrescos'),
('Agua Mineral sin Gas', 'Botella de agua mineral pura y refrescante.', 1.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6e/Water_bottle.jpg/500px-Water_bottle.jpg', '2026-07-16 12:58:45', 'refrescos'),
('Agua Mineral con Gas', 'Botella de agua mineral carbonatada.', 1.80, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c2/Sparkling_water.jpg/500px-Sparkling_water.jpg', '2026-07-16 12:58:45', 'refrescos');

-- POSTRES
INSERT INTO productos (nombre, descripcion, precio, imagen, creado_en, categoria) VALUES
('Arroz con Leche', 'Postre clásico colombiano de arroz cocinado a fuego lento en leche entera, leche condensada y canela.', 4.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f8/Arroz_con_leche.jpg/500px-Arroz_con_leche.jpg', '2026-07-16 13:03:42', 'postres'),
('Postre de Natas', 'Exquisito postre andino elaborado con la nata de la leche hervida, almíbar, leche condensada y uvas pasas.', 5.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5a/Postre_de_natas.jpg/500px-Postre_de_natas.jpg', '2026-07-16 13:03:42', 'postres'),
('Brevas con Arequipe', 'Higos tiernos cocidos en almíbar, cortados por la mitad y rellenos del tradicional dulce de leche colombiano.', 4.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/28/Brevas_con_arequipe.jpg/500px-Brevas_con_arequipe.jpg', '2026-07-16 13:03:42', 'postres'),
('Cuajada con Melao', 'Porción de queso fresco (cuajada) bañado en un dulce y espeso jarabe de panela derretida.', 4.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/78/Cuajada_con_melao.jpg/500px-Cuajada_con_melao.jpg', '2026-07-16 13:03:42', 'postres'),
('Merengón de Frutas', 'Capas crujientes de merengue horneado, rellenas de crema chantilly y frutas frescas.', 6.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/0b/Merengon.jpg/500px-Merengon.jpg', '2026-07-16 13:03:42', 'postres'),
('Oblea Colombiana', 'Dos galletas tipo oblea crujientes, rellenas de arequipe, queso rallado, crema y mermelada de mora.', 3.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/73/Obleas.jpg/500px-Obleas.jpg', '2026-07-16 13:03:42', 'postres'),
('Tres Leches', 'Bizcocho esponjoso bañado en una mezcla de leche evaporada, condensada y crema, cubierto de merengue.', 5.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5c/Tres_leches_cake.jpg/500px-Tres_leches_cake.jpg', '2026-07-16 13:03:42', 'postres'),
('Casquitos de Guayaba', 'Mitades de guayaba dulce cocinadas en un espeso almíbar, a menudo servidas con queso fresco.', 4.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/34/Dulce_de_guayaba.jpg/500px-Dulce_de_guayaba.jpg', '2026-07-16 13:03:42', 'postres'),
('Plátano Calado', 'Rodajas de plátano muy maduro horneadas en almíbar de panela y canela, acompañadas de queso.', 4.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1c/Platano_calado.jpg/500px-Platano_calado.jpg', '2026-07-16 13:03:42', 'postres'),
('Dulce de Papayuela', 'Trozos de papayuela (fruta andina) confitados en almíbar dulce, un clásico de la cocina cundiboyacense.', 4.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8c/Dulce_de_papayuela.jpg/500px-Dulce_de_papayuela.jpg', '2026-07-16 13:03:42', 'postres');

-- PANADERÍA
INSERT INTO productos (nombre, descripcion, precio, imagen, creado_en, categoria) VALUES
('Pandebono', 'Panecillo horneado a base de almidón de yuca, maíz y queso, suave y esponjoso por dentro.', 1.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/ad/Pandebono.jpg/500px-Pandebono.jpg', '2026-07-16 01:04:23', 'panaderia'),
('Almojábana', 'Panecillo redondo y esponjoso horneado con harina de maíz y abundante queso cuajada.', 1.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/b/b7/Almojabana.jpg/500px-Almojabana.jpg', '2026-07-16 01:04:23', 'panaderia'),
('Buñuelo Colombiano', 'Bola de masa frita hecha de queso costeño molido y maicena, crujiente por fuera y suave por dentro.', 1.20, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/14/Bunuelo_colombiano.jpg/500px-Bunuelo_colombiano.jpg', '2026-07-16 01:04:23', 'panaderia'),
('Roscón con Bocadillo', 'Pan dulce horneado en forma de anillo, cubierto de azúcar y generosamente relleno de dulce de guayaba.', 2.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d2/Roscon.jpg/500px-Roscon.jpg', '2026-07-16 01:04:23', 'panaderia'),
('Roscón con Arequipe', 'Pan dulce horneado en forma de anillo, espolvoreado con azúcar y relleno del tradicional dulce de leche.', 2.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6a/Roscon_de_arequipe.jpg/500px-Roscon_de_arequipe.jpg', '2026-07-16 01:04:23', 'panaderia'),
('Pan de Yuca', 'Delicioso pan en forma de herradura horneado con almidón de yuca y queso.', 1.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/d/d1/Pan_de_yuca.jpg/500px-Pan_de_yuca.jpg', '2026-07-16 01:04:23', 'panaderia'),
('Pastel de Gloria', 'Pastelito de masa de hojaldre relleno de dulce de guayaba y queso, cubierto con una fina capa de azúcar.', 2.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/f/f0/Pastel_de_gloria.jpg/500px-Pastel_de_gloria.jpg', '2026-07-16 01:04:23', 'panaderia'),
('Pan Blandito', 'El clásico pan colombiano de panadería, suave, esponjoso y ligeramente dulce.', 1.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4c/Pan_blandito.jpg/500px-Pan_blandito.jpg', '2026-07-16 01:04:23', 'panaderia'),
('Cucas', 'Galletas tradicionales horneadas a base de panela, con un sabor rústico a melaza y especias.', 1.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/94/Galletas_cucas.jpg/500px-Galletas_cucas.jpg', '2026-07-16 01:04:23', 'panaderia'),
('Mantecada', 'Bizcocho suave y poroso elaborado con harina de maíz, mantequilla y un toque de aguardiente.', 3.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/29/Mantecada.jpg/500px-Mantecada.jpg', '2026-07-16 01:04:23', 'panaderia');

-- DESAYUNOS
INSERT INTO productos (nombre, descripcion, precio, imagen, creado_en, categoria) VALUES
('Calentado Tradicional', 'Mezcla frita de arroz y frijoles del día anterior, acompañada de huevo frito, arepa, chicharrón y tajadas.', 12.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/86/Calentado_colombiano.jpg/500px-Calentado_colombiano.jpg', '2026-07-16 01:04:53', 'desayunos'),
('Changua Bogotana', 'Sopa reconfortante de leche con cilantro, cebolla, calados (pan tostado) y huevos escalfados en el caldo.', 8.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5e/Changua.jpg/500px-Changua.jpg', '2026-07-16 01:04:53', 'desayunos'),
('Huevos Pericos', 'Huevos revueltos preparados con un sofrito tradicional de cebolla larga y tomate rojo, acompañados de arepa blanca.', 6.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/55/Huevos_pericos.jpg/500px-Huevos_pericos.jpg', '2026-07-16 01:04:53', 'desayunos'),
('Cayeye Costeño', 'Puré suave de guineo verde (banano) mezclado con mantequilla, coronado con queso costeño rallado y salsa de hogao.', 7.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/c/c8/Cayeye.jpg/500px-Cayeye.jpg', '2026-07-16 01:04:53', 'desayunos'),
('Bistec a Caballo', 'Corte jugoso de res a la plancha bañado en salsa criolla con huevos fritos encima, servido con arepa blanca.', 14.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/14/Bistec_a_caballo.jpg/500px-Bistec_a_caballo.jpg', '2026-07-16 01:04:53', 'desayunos'),
('Arepa Boyacense', 'Arepa dulce de maíz amarillo, asada a la plancha y rellena con abundante queso campesino.', 4.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/a/a4/Arepa_boyacense.jpg/500px-Arepa_boyacense.jpg', '2026-07-16 01:04:53', 'desayunos'),
('Desayuno de Tamal', 'Generosa porción de tamal tradicional acompañado de una taza de chocolate caliente espumoso y pan de bono.', 13.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/1/1c/Tamal_con_chocolate.jpg/500px-Tamal_con_chocolate.jpg', '2026-07-16 01:04:53', 'desayunos'),
('Carimañolas', 'Masas fritas y crujientes en forma de torpedo elaboradas con yuca molida y rellenas de carne molida o queso.', 5.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/74/Carimañola.jpg/500px-Carimañola.jpg', '2026-07-16 01:04:53', 'desayunos'),
('Arepa con Queso', 'Arepa tradicional de maíz blanco, asada a la parrilla, untada con mantequilla y cubierta de queso derretido.', 3.50, 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/98/Arepa_con_queso.jpg/500px-Arepa_con_queso.jpg', '2026-07-16 01:04:53', 'desayunos'),
('Migas de Arepa', 'Trozos de arepa blanca remojados y revueltos en sartén con huevo frito, tomate fresco y cebolla larga.', 6.00, 'https://upload.wikimedia.org/wikipedia/commons/thumb/0/03/Arepa_paisa.jpg/500px-Arepa_paisa.jpg', '2026-07-16 01:04:53', 'desayunos');