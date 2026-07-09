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