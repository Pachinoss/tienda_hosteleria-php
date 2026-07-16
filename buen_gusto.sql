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




-- refrescos
INSERT INTO productos (nombre, descripcion, precio, imagen, creado_en) VALUES
('Colombiana', 'Refresco gaseoso sabor a cola al champaña, bebida emblemática de Colombia ideal para acompañar cualquier plato.', 2.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Colombiana_drink.jpg?width=500', '2026-07-16 12:58:45'),
('Manzana Postobón', 'Gaseosa colombiana dulce y refrescante con un característico sabor y color a manzana rosada.', 2.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Postobon_Manzana.jpg?width=500', '2026-07-16 12:58:45'),
('Pony Malta', 'Bebida de malta pasteurizada, dulce, nutritiva y sin alcohol. Un clásico colombiano.', 2.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Pony_Malta.jpg?width=500', '2026-07-16 12:58:45'),
('Uva Postobón', 'Gaseosa tradicional colombiana con un intenso y dulce sabor a uva.', 2.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Grape_soda.jpg?width=500', '2026-07-16 12:58:45'),
('Coca-Cola Sabor Original', 'Bebida carbonatada de cola, el clásico refresco mundial servido bien frío.', 2.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Coca-Cola_glass_bottle.jpg?width=500', '2026-07-16 12:58:45'),
('Coca-Cola Zero', 'Bebida carbonatada de cola sin azúcar y sin calorías.', 2.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Coca-Cola_Zero_bottle.jpg?width=500', '2026-07-16 12:58:45'),
('Sprite', 'Refresco carbonatado transparente con sabor cítrico a limón y lima.', 2.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Sprite_bottle.jpg?width=500', '2026-07-16 12:58:45'),
('Jugo de Lulo', 'Jugo natural de lulo, fruta tropical con un equilibrio perfecto entre dulce y ácido. Refrescante y espeso.', 3.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Jugo_de_lulo.jpg?width=500', '2026-07-16 12:58:45'),
('Jugo de Mora', 'Jugo natural de mora batido, espeso y dulce, un acompañante clásico en los almuerzos colombianos.', 3.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Jugo_de_mora.jpg?width=500', '2026-07-16 12:58:45'),
('Jugo de Maracuyá', 'Jugo natural de la fruta de la pasión, refrescante, cítrico y muy tropical.', 3.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Passion_fruit_juice.jpg?width=500', '2026-07-16 12:58:45'),
('Limonada de Coco', 'Bebida refrescante y cremosa típica de la costa, a base de zumo de limón, crema de coco y hielo frappé.', 4.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Limonada_de_coco.jpg?width=500', '2026-07-16 12:58:45'),
('Limonada Natural', 'Clásica limonada natural preparada al momento con limones frescos y mucho hielo.', 3.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Lemonade.jpg?width=500', '2026-07-16 12:58:45'),
('Té Helado (Ice Tea)', 'Té negro frío con sabor a limón o durazno, ideal para calmar la sed.', 2.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Iced_tea.jpg?width=500', '2026-07-16 12:58:45'),
('Agua Mineral sin Gas', 'Botella de agua mineral pura y refrescante.', 1.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Water_bottle.jpg?width=500', '2026-07-16 12:58:45'),
('Agua Mineral con Gas', 'Botella de agua mineral carbonatada.', 1.80, 'https://commons.wikimedia.org/wiki/Special:FilePath/Sparkling_water.jpg?width=500', '2026-07-16 12:58:45');

-- postres
INSERT INTO productos (nombre, descripcion, precio, imagen, creado_en) VALUES
('Arroz con Leche', 'Postre clásico colombiano de arroz cocinado a fuego lento en leche entera, leche condensada y canela, espolvoreado con uvas pasas.', 4.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Arroz_con_leche.jpg?width=500', '2026-07-16 13:03:42'),
('Postre de Natas', 'Exquisito postre andino elaborado con la nata de la leche hervida, almíbar, leche condensada y uvas pasas.', 5.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Postre_de_natas.jpg?width=500', '2026-07-16 13:03:42'),
('Brevas con Arequipe', 'Higos tiernos cocidos en almíbar, cortados por la mitad y generosamente rellenos del tradicional dulce de leche colombiano.', 4.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Brevas_con_arequipe.jpg?width=500', '2026-07-16 13:03:42'),
('Cuajada con Melao', 'Porción de queso fresco (cuajada) bañado en un dulce y espeso jarabe de panela derretida.', 4.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Cuajada_con_melao.jpg?width=500', '2026-07-16 13:03:42'),
('Merengón de Frutas', 'Capas crujientes de merengue horneado, rellenas de crema chantilly y frutas frescas como guanábana, fresa o melocotón.', 6.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Merengon.jpg?width=500', '2026-07-16 13:03:42'),
('Oblea Colombiana', 'Dos galletas tipo oblea grandes y crujientes, rellenas de abundante arequipe (dulce de leche), queso rallado, crema de leche y mermelada de mora.', 3.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Obleas.jpg?width=500', '2026-07-16 13:03:42'),
('Tres Leches', 'Bizcocho esponjoso bañado en una mezcla de leche evaporada, leche condensada y crema de leche, cubierto de merengue suave.', 5.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Tres_leches_cake.jpg?width=500', '2026-07-16 13:03:42'),
('Casquitos de Guayaba', 'Mitades de guayaba dulce cocinadas a fuego lento en un espeso almíbar, a menudo servidas con un toque de queso fresco.', 4.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Dulce_de_guayaba.jpg?width=500', '2026-07-16 13:03:42'),
('Plátano Calado', 'Rodajas de plátano muy maduro horneadas o cocinadas a fuego lento en almíbar de panela y canela, acompañadas de queso.', 4.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Platano_calado.jpg?width=500', '2026-07-16 13:03:42'),
('Dulce de Papayuela', 'Trozos de papayuela (fruta andina) confitados en almíbar dulce, un clásico de la cocina cundiboyacense.', 4.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Dulce_de_papayuela.jpg?width=500', '2026-07-16 13:03:42');

-- panaderia
INSERT INTO productos (nombre, descripcion, precio, imagen, creado_en) VALUES
('Pandebono', 'Panecillo horneado a base de almidón de yuca, maíz y queso, con una textura suave y esponjosa por dentro.', 1.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Pandebono.jpg?width=500', '2026-07-16 01:04:23'),
('Almojábana', 'Panecillo redondo y esponjoso horneado con harina de maíz y abundante queso cuajada.', 1.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Almojabana.jpg?width=500', '2026-07-16 01:04:23'),
('Buñuelo Colombiano', 'Bola de masa frita hecha de queso costeño molido y maicena, crujiente por fuera y suave por dentro.', 1.20, 'https://commons.wikimedia.org/wiki/Special:FilePath/Bunuelo_colombiano.jpg?width=500', '2026-07-16 01:04:23'),
('Roscón con Bocadillo', 'Pan dulce horneado en forma de anillo, cubierto de azúcar y generosamente relleno de dulce de guayaba (bocadillo).', 2.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Roscon.jpg?width=500', '2026-07-16 01:04:23'),
('Roscón con Arequipe', 'Pan dulce horneado en forma de anillo, espolvoreado con azúcar y relleno del tradicional dulce de leche.', 2.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Roscon_de_arequipe.jpg?width=500', '2026-07-16 01:04:23'),
('Pan de Yuca', 'Delicioso pan en forma de herradura horneado con almidón de yuca y queso, con una corteza ligeramente tostada.', 1.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Pan_de_yuca.jpg?width=500', '2026-07-16 01:04:23'),
('Pastel de Gloria', 'Pastelito de masa de hojaldre relleno de dulce de guayaba y queso, cubierto con una fina capa de azúcar.', 2.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Pastel_de_gloria.jpg?width=500', '2026-07-16 01:04:23'),
('Pan Blandito', 'El clásico pan colombiano de panadería, suave, esponjoso y ligeramente dulce, con una corteza delgada.', 1.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Pan_blandito.jpg?width=500', '2026-07-16 01:04:23'),
('Cucas', 'Galletas tradicionales horneadas a base de panela, con un sabor rústico a melaza y especias.', 1.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Galletas_cucas.jpg?width=500', '2026-07-16 01:04:23'),
('Mantecada', 'Bizcocho suave y poroso elaborado con harina de maíz, mantequilla y un toque de aguardiente que le da un sabor único.', 3.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Mantecada.jpg?width=500', '2026-07-16 01:04:23');

-- desayunos
INSERT INTO productos (nombre, descripcion, precio, imagen, creado_en) VALUES
('Calentado Tradicional', 'Mezcla frita de arroz y frijoles del día anterior, acompañada de huevo frito, arepa, chicharrón y tajadas de plátano maduro.', 12.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Calentado_colombiano.jpg?width=500', '2026-07-16 01:04:53'),
('Changua Bogotana', 'Sopa reconfortante de leche con cilantro, cebolla, calados (pan tostado) y huevos escalfados en el caldo.', 8.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Changua.jpg?width=500', '2026-07-16 01:04:53'),
('Huevos Pericos', 'Huevos revueltos preparados con un sofrito tradicional de cebolla larga y tomate rojo, acompañados de arepa blanca.', 6.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Huevos_pericos.jpg?width=500', '2026-07-16 01:04:53'),
('Cayeye Costeño', 'Puré suave de guineo verde (banano) mezclado con mantequilla, coronado con abundante queso costeño rallado y salsa de hogao.', 7.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Cayeye.jpg?width=500', '2026-07-16 01:04:53'),
('Bistec a Caballo', 'Corte jugoso de res a la plancha bañado en salsa criolla con un par de huevos fritos encima, servido con arepa blanca.', 14.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Bistec_a_caballo.jpg?width=500', '2026-07-16 01:04:53'),
('Arepa Boyacense', 'Arepa dulce de maíz amarillo, asada a la plancha y rellena en el centro con abundante queso campesino.', 4.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Arepa_boyacense.jpg?width=500', '2026-07-16 01:04:53'),
('Desayuno de Tamal', 'Generosa porción de tamal tradicional acompañado de una taza de chocolate caliente espumoso y pan de bono.', 13.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Tamal_con_chocolate.jpg?width=500', '2026-07-16 01:04:53'),
('Carimañolas', 'Masas fritas y crujientes en forma de torpedo elaboradas con yuca molida y rellenas de carne molida o queso costeño.', 5.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Carimañola.jpg?width=500', '2026-07-16 01:04:53'),
('Arepa con Queso', 'Arepa tradicional de maíz blanco, asada a la parrilla, untada con mantequilla y cubierta con una capa gruesa de queso fresco derretido.', 3.50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Arepa_con_queso.jpg?width=500', '2026-07-16 01:04:53'),
('Migas de Arepa', 'Trozos de arepa blanca remojados y revueltos en sartén con huevo frito, tomate fresco y cebolla larga.', 6.00, 'https://commons.wikimedia.org/wiki/Special:FilePath/Arepa_paisa.jpg?width=500', '2026-07-16 01:04:53');


-- mesas
USE db_tienda;

CREATE TABLE mesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero INT NOT NULL UNIQUE,
    estado VARCHAR(20) DEFAULT 'libre' COMMENT 'libre, ocupada, reservada',
    pedido_total DECIMAL(10,2) DEFAULT 0.00
);

-- Insertamos las 8 mesas
INSERT INTO mesas (numero, estado, pedido_total) VALUES 
(1, 'libre', 0.00),
(2, 'ocupada', 22.50),
(3, 'libre', 0.00),
(4, 'reservada', 0.00),
(5, 'ocupada', 15.00),
(6, 'libre', 0.00),
(7, 'libre', 0.00),
(8, 'ocupada', 38.00);