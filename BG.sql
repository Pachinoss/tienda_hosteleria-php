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
INSERT INTO productos (nombre, descripcion, precio, imagen, creado_en) VALUES
('Bandeja Paisa', 'Abundante plato con frijoles, arroz, chicharrón, carne molida, plátano maduro, huevo frito, arepa y aguacate.', 18.50, 'https://comedera.com/wp-content/uploads/sites/9/2021/11/bandeja-paisa-colombiana.jpg?w=500&amp;h=500&amp;crop=1', '2026-07-08 09:33:36'),
('Ajiaco Santafereño', 'Sopa tradicional de pollo con tres tipos de papa, mazorca, guascas, acompañada de crema de leche y alcaparras.', 15.00, 'https://img-global.cpcdn.com/steps/384a8ecf9e698929/400x400cq80/photo.jpg', '2026-07-08 09:33:36'),
('Sancocho de Gallina', 'Caldo sustancioso de gallina con papa, yuca, plátano verde y mazorca, servido con arroz y aguacate.', 16.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRv3_YjzpNLAGkTXs8z0YtBK3q6iylprT4Cp9ov4NUxlme53N4RPOrmAys&amp;s=10', '2026-07-08 09:33:36'),
('Mote de Queso', 'Sopa cremosa a base de ñame y queso costeño, con un toque de suero atollabuey y sofrito de cebolla y ajo.', 14.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRcCn7hjaySz07cEvymnvmCVsV377_fksO-Ajzk8STFN621ag_hK7TsQ40&amp;s=10', '2026-07-08 09:33:36'),
('Lechona Tolimense', 'Piel de cerdo crujiente rellena de carne de cerdo, arvejas y arroz, cocinada a fuego lento.', 17.00, 'https://comercio.tv/wp-content/uploads/2023/02/WhatsApp-Image-2023-02-15-at-9.07.58-PM.jpeg', '2026-07-08 09:33:36'),
('Empanadas Colombianas', 'Empanadas de masa de maíz amarillo, rellenas de un guiso de carne desmechada y papa, fritas hasta quedar crujientes.', 6.50, 'https://cdn-ilddihb.nitrocdn.com/MgqZCGPEMHvMRLsisMUCAIMWvgGMxqaj/assets/images/optimized/rev-cabea1b/www.goya.com/wp-content/uploads/2023/10/colombian-beef-and-pork-empanadas-900x900.jpg', '2026-07-08 09:33:36'),
('Arepa de Huevo', 'Arepa de maíz amarillo frita, rellena con un huevo entero y carne molida opcional.', 5.50, 'https://www.cocina-colombiana.com/base/stock/Recipe/arepa-de-huevo/arepa-de-huevo_web.jpg', '2026-07-08 09:33:36'),
('Patacones con Hogao', 'Discos de plátano verde fritos y aplastados, cubiertos con una salsa tradicional de tomate y cebolla larga.', 7.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS0bERB-Qht8jNQ_yRxILogSRu6S_QzJ4ijfKljLiSQAlzgk1O328Vgglw&amp;s=10', '2026-07-08 09:33:36'),
('Tamal Tolimense', 'Masa de maíz con carne de cerdo, pollo, tocino, zanahoria y arvejas, envuelto y cocido en hojas de plátano.', 12.00, 'https://vecinavegetariana.com/wp-content/uploads/2022/02/Tamales-colombianos-veganos-2-1-500x500.jpeg', '2026-07-08 09:33:36'),
('Cazuela de Mariscos', 'Estofado de mariscos del Pacífico y Caribe colombiano, preparado con leche de coco y especias locales.', 22.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSNsY1CsFABTAFieldrX4CBir8mpjTfF7WGTlYpCjYUuezmwVa8tMhf4iHN&amp;s=10', '2026-07-08 09:33:36'),
('Chuleta Valluna', 'Corte de lomo de cerdo apanado y frito, servido con arroz, papas a la francesa y ensalada.', 15.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRMRI6CFc91rkSRdMvk02BDOos11bsf2BsMejxL8Y6GR34JjAMGggzkHS8&amp;s=10', '2026-07-08 09:33:36'),
('Sobrebarriga al Horno', 'Corte de carne de res horneado lentamente hasta quedar tierno, cubierto con salsa criolla (hogao).', 16.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQHlzIm-b8OGFtcP1zcoea4y46crRSDcCenDoB5Hmi6uQoxikqysb8hS_H9&amp;s=10', '2026-07-08 09:33:36'),
('Pescado Frito con Patacón', 'Mojarra o pargo rojo entero frito, acompañado de arroz con coco, patacones y ensalada fresca.', 18.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR5lfPCMXNscUIoCUP0wyWU2OToWTUM7j4sBAqpaQENSbXrqN3SQufgxe8&amp;s=10', '2026-07-08 09:33:36'),
('Arroz con Pollo', 'Mezcla de arroz amarillo con pollo desmechado, verduras mixtas, salchichas y especias, servido con salsa de tomate.', 13.50, 'https://img-global.cpcdn.com/steps/49cc19dee4e61c88/400x400cq80/photo.jpg', '2026-07-08 09:33:36'),
('Chorizo Santarrosano', 'Chorizo tradicional de Santa Rosa de Cabal, servido con arepita blanca y limón.', 8.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRHjFW4kn3pu3VP99_r5azg1m89FjotIuwj7pBLzEfNv5WS18mkRQ9-tac&amp;s=10', '2026-07-08 09:33:36'),
('Chicharrón con Arepa', 'Tira de tocino carnoso frito hasta quedar crocante, acompañado de una arepa paisa y limón.', 9.00, 'https://gvij5ttcqhroocgh.public.blob.vercel-storage.com/cmjru1rxg0002qzt0mgetgeop/chicharrn-con-arepa-1769106301748.jpeg', '2026-07-08 09:33:36'),
('Sopa de Mondongo', 'Sopa espesa de callos de res, carne de cerdo, papa, yuca y verduras, servida con arroz, aguacate y banano.', 14.50, 'https://www.mycolombianrecipes.com/wp-content/uploads/2010/05/Como-hacer-mondongo-colombiano-360x360.jpg', '2026-07-08 09:33:36'),
('Arepa de Choclo', 'Arepa dulce elaborada con maíz tierno, servida caliente con una porción de queso fresco derretido encima.', 6.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTFDj0ezVDwdrGY-_nIFN4TiUOmS191AgW7aH0Czoidd9d4W5Ef8qUcJnT8&amp;s=10', '2026-07-08 09:33:36'),
('Caldo de Costilla', 'Consomé reconfortante a base de costilla de res, papa pastusa, cebolla y un toque de cilantro fresco.', 10.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT_o3ZfDdl-UOJlrxrDG1tKar2BtAqOMQuW_LFQ4JaBKx0_VWThqDi9Cywn&amp;s=10', '2026-07-08 09:33:36'),
('Sudado de Pollo', 'Pollo cocinado en su propio jugo con un guiso de tomate y cebolla, acompañado de papa, yuca y arroz blanco.', 13.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ6KLfWe7pC4dJEvVQRVeYmqS3BNzR8Aaet5JIaYZ8isM8D0V9zLcCo4YQ&amp;s=10', '2026-07-08 09:33:36'),
('Picada de la casa', 'La picada colombiana es un plato abundante y perfecto para compartir, con chicharrón crocante, chorizo, morcilla (rellena), papa criolla, yuca, patacones y carne de res o pollo', 22.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ2FF5CB92DR5M5QoGNrsb6ukaV-UiNMtmhI3MKYMz_bBAhAWlVCqAT7DE&amp;s=10', '2026-07-08 10:53:10');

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