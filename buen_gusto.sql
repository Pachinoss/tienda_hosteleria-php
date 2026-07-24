-- creamos BD de tienda
CREATE DATABASE IF NOT EXISTS db_tienda
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    
USE db_tienda;

  -- Tabla de usuarios (productos)
  CREATE TABLE productos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    descripcion TEXT NOT NULL ,
    categoria VARCHAR(50) NOT NULL DEFAULT 'platos_principales',
    precio 		DECIMAL(10.2) ,
	  imagen 		VARCHAR(255) ,
    creado_en   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
  );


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


INSERT INTO productos (id, nombre, descripcion, categoria, precio, imagen, creado_en) VALUES
(1, 'Bandeja Paisa', 'Abundante plato con frijoles, arroz, chicharrón, carne molida, plátano maduro, huevo frito, arepa y aguacate.', 'platos_principales', 18.50, 'https://comedera.com/wp-content/uploads/sites/9/2021/11/bandeja-paisa-colombiana.jpg?w=500&amp;h=500&amp;crop=1', '2026-07-08 09:33:36'),
(2, 'Ajiaco Santafereño', 'Sopa tradicional de pollo con tres tipos de papa, mazorca, guascas, acompañada de crema de leche y alcaparras.', 'platos_principales', 15.00, 'https://img-global.cpcdn.com/steps/384a8ecf9e698929/400x400cq80/photo.jpg', '2026-07-08 09:33:36'),
(3, 'Sancocho de Gallina', 'Caldo sustancioso de gallina con papa, yuca, plátano verde y mazorca, servido con arroz y aguacate.', 'platos_principales', 16.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRv3_YjzpNLAGkTXs8z0YtBK3q6iylprT4Cp9ov4NUxlme53N4RPOrmAys&amp;s=10', '2026-07-08 09:33:36'),
(4, 'Mote de Queso', 'Sopa cremosa a base de ñame y queso costeño, con un toque de suero atollabuey y sofrito de cebolla y ajo.', 'platos_principales', 14.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRcCn7hjaySz07cEvymnvmCVsV377_fksO-Ajzk8STFN621ag_hK7TsQ40&amp;s=10', '2026-07-08 09:33:36'),
(5, 'Lechona Tolimense', 'Piel de cerdo crujiente rellena de carne de cerdo, arvejas y arroz, cocinada a fuego lento.', 'platos_principales', 17.00, 'https://comercio.tv/wp-content/uploads/2023/02/WhatsApp-Image-2023-02-15-at-9.07.58-PM.jpeg', '2026-07-08 09:33:36'),
(6, 'Empanadas Colombianas', 'Empanadas de masa de maíz amarillo, rellenas de un guiso de carne desmechada y papa, fritas hasta quedar crujientes.', 'platos_principales', 6.50, 'https://cdn-ilddihb.nitrocdn.com/MgqZCGPEMHvMRLsisMUCAIMWvgGMxqaj/assets/images/optimized/rev-cabea1b/www.goya.com/wp-content/uploads/2023/10/colombian-beef-and-pork-empanadas-900x900.jpg', '2026-07-08 09:33:36'),
(7, 'Arepa de Huevo', 'Arepa de maíz amarillo frita, rellena con un huevo entero y carne molida opcional.', 'platos_principales', 5.50, 'https://www.cocina-colombiana.com/base/stock/Recipe/arepa-de-huevo/arepa-de-huevo_web.jpg', '2026-07-08 09:33:36'),
(8, 'Patacones con Hogao', 'Discos de plátano verde fritos y aplastados, cubiertos con una salsa tradicional de tomate y cebolla larga.', 'platos_principales', 7.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS0bERB-Qht8jNQ_yRxILogSRu6S_QzJ4ijfKljLiSQAlzgk1O328Vgglw&amp;s=10', '2026-07-08 09:33:36'),
(9, 'Tamal Tolimense', 'Masa de maíz con carne de cerdo, pollo, tocino, zanahoria y arvejas, envuelto y cocido en hojas de plátano.', 'platos_principales', 12.00, 'https://vecinavegetariana.com/wp-content/uploads/2022/02/Tamales-colombianos-veganos-2-1-500x500.jpeg', '2026-07-08 09:33:36'),
(10, 'Cazuela de Mariscos', 'Estofado de mariscos del Pacífico y Caribe colombiano, preparado con leche de coco y especias locales.', 'platos_principales', 22.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSNsY1CsFABTAFieldrX4CBir8mpjTfF7WGTlYpCjYUuezmwVa8tMhf4iHN&amp;s=10', '2026-07-08 09:33:36'),
(11, 'Chuleta Valluna', 'Corte de lomo de cerdo apanado y frito, servido con arroz, papas a la francesa y ensalada.', 'platos_principales', 15.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRMRI6CFc91rkSRdMvk02BDOos11bsf2BsMejxL8Y6GR34JjAMGggzkHS8&amp;s=10', '2026-07-08 09:33:36'),
(12, 'Sobrebarriga al Horno', 'Corte de carne de res horneado lentamente hasta quedar tierno, cubierto con salsa criolla (hogao).', 'platos_principales', 16.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQHlzIm-b8OGFtcP1zcoea4y46crRSDcCenDoB5Hmi6uQoxikqysb8hS_H9&amp;s=10', '2026-07-08 09:33:36'),
(13, 'Pescado Frito con Patacón', 'Mojarra o pargo rojo entero frito, acompañado de arroz con coco, patacones y ensalada fresca.', 'platos_principales', 18.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR5lfPCMXNscUIoCUP0wyWU2OToWTUM7j4sBAqpaQENSbXrqN3SQufgxe8&amp;s=10', '2026-07-08 09:33:36'),
(14, 'Arroz con Pollo', 'Mezcla de arroz amarillo con pollo desmechado, verduras mixtas, salchichas y especias, servido con salsa de tomate.', 'platos_principales', 13.50, 'https://img-global.cpcdn.com/steps/49cc19dee4e61c88/400x400cq80/photo.jpg', '2026-07-08 09:33:36'),
(15, 'Chorizo Santarrosano', 'Chorizo tradicional de Santa Rosa de Cabal, servido con arepita blanca y limón.', 'platos_principales', 8.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRHjFW4kn3pu3VP99_r5azg1m89FjotIuwj7pBLzEfNv5WS18mkRQ9-tac&amp;s=10', '2026-07-08 09:33:36'),
(16, 'Chicharrón con Arepa', 'Tira de tocino carnoso frito hasta quedar crocante, acompañado de una arepa paisa y limón.', 'platos_principales', 9.00, 'https://gvij5ttcqhroocgh.public.blob.vercel-storage.com/cmjru1rxg0002qzt0mgetgeop/chicharrn-con-arepa-1769106301748.jpeg', '2026-07-08 09:33:36'),
(17, 'Sopa de Mondongo', 'Sopa espesa de callos de res, carne de cerdo, papa, yuca y verduras, servida con arroz, aguacate y banano.', 'platos_principales', 14.50, 'https://www.mycolombianrecipes.com/wp-content/uploads/2010/05/Como-hacer-mondongo-colombiano-360x360.jpg', '2026-07-08 09:33:36'),
(18, 'Arepa de Choclo', 'Arepa dulce elaborada con maíz tierno, servida caliente con una porción de queso fresco derretido encima.', 'platos_principales', 6.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTFDj0ezVDwdrGY-_nIFN4TiUOmS191AgW7aH0Czoidd9d4W5Ef8qUcJnT8&amp;s=10', '2026-07-08 09:33:36'),
(19, 'Caldo de Costilla', 'Consomé reconfortante a base de costilla de res, papa pastusa, cebolla y un toque de cilantro fresco.', 'platos_principales', 10.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT_o3ZfDdl-UOJlrxrDG1tKar2BtAqOMQuW_LFQ4JaBKx0_VWThqDi9Cywn&amp;s=10', '2026-07-08 09:33:36'),
(20, 'Sudado de Pollo', 'Pollo cocinado en su propio jugo con un guiso de tomate y cebolla, acompañado de papa, yuca y arroz blanco.', 'platos_principales', 13.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ6KLfWe7pC4dJEvVQRVeYmqS3BNzR8Aaet5JIaYZ8isM8D0V9zLcCo4YQ&amp;s=10', '2026-07-08 09:33:36'),
(21, 'Picada de la casaa', 'La picada colombiana es un plato abundante y perfecto para compartir, con chicharrón crocante, chorizo, morcilla (rellena), papa criolla, yuca, patacones y carne de res o pollo', 'platos_principales', 22.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ2FF5CB92DR5M5QoGNrsb6ukaV-UiNMtmhI3MKYMz_bBAhAWlVCqAT7DE&amp;s=10', '2026-07-08 10:53:10'),
(22, 'Colombiana', 'Refresco gaseoso sabor a cola al champaña, bebida emblemática de Colombia ideal para acompañar cualquier plato.', 'refrescos', 2.50, 'https://naturehunter.co.uk/wp-content/uploads/2023/07/1675454424.png', '2026-07-16 12:58:45'),
(23, 'Manzana Postobón', 'Gaseosa colombiana dulce y refrescante con un característico sabor y color a manzana rosada.', 'refrescos', 2.50, 'https://www.sobreelcielo.es/web/image/product.product/197/image_1024/%5B074-2%5D%20MANZANA%20POSTOBON?unique=c047670', '2026-07-16 12:58:45'),
(24, 'Pony Malta', 'Bebida de malta pasteurizada, dulce, nutritiva y sin alcohol. Un clásico colombiano.', 'refrescos', 2.50, 'https://www.sobreelcielo.es/web/image/product.product/419/image_1024/%5B0250%5D%20PONY%20MALTA%20LATA%20330ML?unique=9d03a7b', '2026-07-16 12:58:45'),
(25, 'Uva Postobón', 'Gaseosa tradicional colombiana con un intenso y dulce sabor a uva.', 'refrescos', 2.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS7GIkHUZahGQthQISluykb4tIPaOTNjnpQh9orMZH5vguoFsougZNyptQ&amp;s=10', '2026-07-16 12:58:45'),
(26, 'Coca-Cola Sabor Original', 'Bebida carbonatada de cola, el clásico refresco mundial servido bien frío.', 'refrescos', 2.00, 'https://teycoval.com/wp-content/uploads/2021/02/cocacola-original.jpg', '2026-07-16 12:58:45'),
(27, 'Coca-Cola Zero', 'Bebida carbonatada de cola sin azúcar y sin calorías.', 'refrescos', 2.00, 'https://pamplona.e-leclerc.es/documents/10180/10815/5449000131805_G.jpg', '2026-07-16 12:58:45'),
(28, 'Sprite', 'Refresco carbonatado transparente con sabor cítrico a limón y lima.', 'refrescos', 2.00, 'https://soria.e-leclerc.es/documents/10180/10815/5449000205520_G.jpg', '2026-07-16 12:58:45'),
(29, 'Batido de Lulo', 'Batiudo natural de lulo, fruta tropical con un equilibrio perfecto entre dulce y ácido. Refrescante y espeso.', 'jugos', 3.50, 'https://luloskin.com/cdn/shop/articles/BLOG_POST_IMAGE_1920_x_1080_px_or_169_2.jpg?v=1771626321', '2026-07-16 12:58:45'),
(30, 'Batido de Mora', 'Batido natural de mora, espeso y dulce, un acompañante clásico en los almuerzos colombianos.', 'jugos', 3.50, 'https://s1.abcstatics.com/abc/sevilla/media/gurme/2023/09/27/s/batido-moras1-k4RE--1024x512@abc.jpg', '2026-07-16 12:58:45'),
(31, 'Batido de Maracuyá', 'Batido natural de Maracuya, muy refrescante, cítrico y muy tropical.', 'jugos', 3.50, 'https://img.magnific.com/foto-gratis/frasco-jugo-maracuya-fruta-pasion-fresca-cortada-mitad-piso-oscuro_1150-35258.jpg?semt=ais_hybrid&amp;amp;w=740&amp;amp;q=80', '2026-07-16 12:58:45'),
(32, 'Limonada de Coco', 'Bebida refrescante y cremosa típica de la costa, a base de zumo de limón, crema de coco y hielo frappé.', 'jugos', 4.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRKBqwcpCnHUsbGvxIJ6KAgaNcj1wrVa5bXVC1MhiGm-hbWxJ6csh_iAzHf&amp;s=10', '2026-07-16 12:58:45'),
(33, 'Limonada Natural', 'Clásica limonada natural preparada al momento con limones frescos y mucho hielo.', 'jugos', 3.00, 'https://static.eldiario.es/clip/75ff90bf-4b37-45d7-a5ff-73de8faf77b7_16-9-discover-aspect-ratio_default_0.jpg', '2026-07-16 12:58:45'),
(34, 'Té Helado (Ice Tea)', 'Té negro frío con sabor a limón o durazno, ideal para calmar la sed.', 'refrescos', 2.50, 'https://upload.wikimedia.org/wikipedia/commons/e/e1/NCI_iced_tea.jpg', '2026-07-16 12:58:45'),
(35, 'Agua Mineral sin Gas', 'Botella de agua mineral pura y refrescante.', 'refrescos', 1.50, 'https://www.supermercadosplaza.es/documents/10180/10467/020468_G.jpg', '2026-07-16 12:58:45'),
(36, 'Agua Mineral con Gas', 'Botella de agua mineral carbonatada.', 'refrescos', 1.80, 'https://static.carrefour.es/hd_510x_/img_pim_food/637102_00_1.jpg', '2026-07-16 12:58:45'),
(37, 'Arroz con Leche', 'Postre clásico colombiano de arroz cocinado a fuego lento en leche entera, leche condensada y canela.', 'postres', 4.50, 'https://cdn.colombia.com/gastronomia/2011/08/04/arroz-de-leche-1618.gif', '2026-07-16 13:03:42'),
(38, 'Postre de Natas', 'Exquisito postre andino elaborado con la nata de la leche hervida, almíbar, leche condensada y uvas pasas.', 'postres', 5.00, 'https://www.infobae.com/new-resizer/FY6D4hYGMIYHFnWDYcqiLFpEK0w=/arc-anglerfish-arc2-prod-infobae/public/XEV6V2HLX5CGZB24J7XUEVKGFE.jpg', '2026-07-16 13:03:42'),
(39, 'Brevas con Arequipe', 'Higos tiernos cocidos en almíbar, cortados por la mitad y rellenos del tradicional dulce de leche colombiano.', 'postres', 4.00, 'https://media.mdzol.com/p/d9d3d855550608dd4c1b11ef75f80fcd/adjuntos/373/imagenes/001/036/0001036644/1200x675/smart/como-preparar-brevas-arequipe-al-estilo-tradicional-foto-shutterstock.png', '2026-07-16 13:03:42'),
(40, 'Cuajada con Melao', 'Porción de queso fresco (cuajada) bañado en un dulce y espeso jarabe de panela derretida.', 'postres', 4.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQbGf_BJsP1TNzIUuVlCyrhRlutwUuxqpSlU_bwllR229LKYlQjvcYb9Xw&amp;s=10', '2026-07-16 13:03:42'),
(41, 'Merengón de Frutas', 'Capas crujientes de merengue horneado, rellenas de crema chantilly y frutas frescas.', 'postres', 6.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQXMfDx07_XXT1DYlnmjK1I7C3zfMbC-Uf5Nr-sM7-_1KoDcgLqNYsjr7A1&amp;s=10', '2026-07-16 13:03:42'),
(42, 'Oblea Colombiana', 'Dos galletas tipo oblea crujientes, rellenas de arequipe, queso rallado, crema y mermelada de mora.', 'postres', 3.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQC8FJwgJHN0Vp72C76Sx1PAMTdh1D9W_-ANbsX1UGSLCHDNPYqTnrE1ybd&amp;s=10', '2026-07-16 13:03:42'),
(43, 'Tres Leches', 'Bizcocho esponjoso bañado en una mezcla de leche evaporada, condensada y crema, cubierto de merengue.', 'postres', 5.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ6v8PhkzGNFRoqUi9ixf2jDHWNEGk_4vZ-Ruxy3s6SmewwCgFMl0yx7dk&amp;s=10', '2026-07-16 13:03:42'),
(44, 'Casquitos de Guayaba', 'Mitades de guayaba dulce cocinadas en un espeso almíbar, a menudo servidas con queso fresco.', 'postres', 4.00, 'https://www.cocina-colombiana.com/base/stock/Recipe/casquitos-de-guayaba/casquitos-de-guayaba_web.jpg.webp', '2026-07-16 13:03:42'),
(45, 'Plátano Calado', 'Rodajas de plátano muy maduro horneadas en almíbar de panela y canela, acompañadas de queso.', 'postres', 4.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTPlRJgbFVwLGMKIJ8aEM-OVwETa5MaznDkUUWHb0bnxk2AZSR3mfS1V7qZ&amp;s=10', '2026-07-16 13:03:42'),
(46, 'Dulce de Papayuela', 'Trozos de papayuela (fruta andina) confitados en almíbar dulce, un clásico de la cocina cundiboyacense.', 'postres', 4.00, 'https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEivgwkzaASLmw71iv4wPQnecUIDUdFlG9zpOcZdtxlra2lpBzrUQLnhvfDqm1hz2yOhmYK7kPY4FfFLISCc7KcgUJy2hfmcCrBdMD928A9l828tF3ODwNIOfPOQnZSCGTtw1Kb5rUahuQU/s1600/papayuela+8.JPG', '2026-07-16 13:03:42'),
(47, 'Pandebono', 'Panecillo horneado a base de almidón de yuca, maíz y queso, suave y esponjoso por dentro.', 'panaderia', 1.50, 'https://cdn0.recetasgratis.net/es/posts/0/9/1/pandebono_56190_orig.jpg', '2026-07-16 01:04:23'),
(48, 'Almojábana', 'Panecillo redondo y esponjoso horneado con harina de maíz y abundante queso cuajada.', 'panaderia', 1.50, 'https://cdn-blog.arriendo.com/co/blog/wp-content/uploads/2021/03/almojabana-historia-y-receta-scaled.jpg', '2026-07-16 01:04:23'),
(49, 'Buñuelo Colombiano', 'Bola de masa frita hecha de queso costeño molido y maicena, crujiente por fuera y suave por dentro.', 'panaderia', 1.20, 'https://victoria.com.co/cdn/shop/articles/Bunuelos_colombianos.png?v=1765554718', '2026-07-16 01:04:23'),
(50, 'Roscón con Bocadillo', 'Pan dulce horneado en forma de anillo, cubierto de azúcar y generosamente relleno de dulce de guayaba.', 'panaderia', 2.00, 'https://sweetysalado.com/wp-content/uploads/2014/06/DSC_0264NN.jpg', '2026-07-16 01:04:23'),
(51, 'Roscón con Arequipe', 'Pan dulce horneado en forma de anillo, espolvoreado con azúcar y relleno del tradicional dulce de leche.', 'panaderia', 2.00, 'https://cdn1.totalcommerce.cloud/mercadozapatoca/product-image/es/roscon-arequipe-pequeno-1.webp', '2026-07-16 01:04:23'),
(52, 'Pan de Yuca', 'Delicioso pan en forma de herradura horneado con almidón de yuca y queso.', 'panaderia', 1.50, 'https://i.pinimg.com/474x/86/7c/92/867c92d27a758e1a49500ba0150c4471.jpg', '2026-07-16 01:04:23'),
(53, 'Pastel de Gloria', 'Pastelito de masa de hojaldre relleno de dulce de guayaba y queso, cubierto con una fina capa de azúcar.', 'panaderia', 2.50, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT94xST5Xnlh8p_RqQpCj81rCwyOulbcX0ZawruJbg6mSYZQvPf6xzguM4&amp;s=10', '2026-07-16 01:04:23'),
(54, 'Pan Blandito', 'El clásico pan colombiano de panadería, suave, esponjoso y ligeramente dulce.', 'panaderia', 1.00, 'https://vecinavegetariana.com/wp-content/uploads/2022/04/Pan-Blandito-Colombian-Bread-Rolls-4-1-1024x755.jpeg', '2026-07-16 01:04:23'),
(55, 'Cucas', 'Galletas tradicionales horneadas a base de panela, con un sabor rústico a melaza y especias.', 'panaderia', 1.00, 'https://i.pinimg.com/736x/5c/da/26/5cda2614f8b1494577c16286cf902c50.jpg', '2026-07-16 01:04:23'),
(56, 'Mantecada', 'Bizcocho suave y poroso elaborado con harina de maíz, mantequilla y un toque de aguardiente.', 'panaderia', 3.00, 'https://cloudfront-us-east-1.images.arcpublishing.com/elespectador/74H3UAF735DXZPLADGFQOW37H4.jpg', '2026-07-16 01:04:23'),
(57, 'Calentado Tradicional', 'Mezcla frita de arroz y frijoles del día anterior, acompañada de huevo frito, arepa, chicharrón y tajadas.', 'desayunos', 12.00, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRXtXSGi_1SmKLcyL0g8htroBFUIMqOxKxn8zObuALKR3d80e64xZISAs57&amp;s=10', '2026-07-16 01:04:53'),
(58, 'Changua Bogotana', 'Sopa reconfortante de leche con cilantro, cebolla, calados (pan tostado) y huevos escalfados en el caldo.', 'desayunos', 8.50, 'https://vecinavegetariana.com/wp-content/uploads/2022/09/Changua-Colombiana-Colombian-Milk-and-Eggs-Breakfast-Soup-1-500x500.jpg', '2026-07-16 01:04:53'),
(59, 'Huevos Pericos', 'Huevos revueltos preparados con un sofrito tradicional de cebolla larga y tomate rojo, acompañados de arepa blanca.', 'desayunos', 6.50, 'https://cdn.colombia.com/gastronomia/2017/07/10/huevos-pericos-colombianos-3033.jpg', '2026-07-16 01:04:53'),
(60, 'Cayeye Costeño', 'Puré suave de guineo verde (banano) mezclado con mantequilla, coronado con queso costeño rallado y salsa de hogao.', 'desayunos', 7.00, 'https://i.ytimg.com/vi/Tc16eW47wmQ/sddefault.jpg', '2026-07-16 01:04:53'),
(61, 'Bistec a Caballo', 'Corte jugoso de res a la plancha bañado en salsa criolla con huevos fritos encima, servido con arepa blanca.', 'desayunos', 14.00, 'https://nochesclifton.com/wp-content/uploads/2024/10/Blood-sausage.-17-1.jpg', '2026-07-16 01:04:53'),
(62, 'Arepa Boyacense', 'Arepa dulce de maíz amarillo, asada a la plancha y rellena con abundante queso campesino.', 'desayunos', 4.00, 'https://cloudfront-us-east-1.images.arcpublishing.com/elespectador/MMSF4T4WD5HFLIZBHYYDXIBWZQ.jpg', '2026-07-16 01:04:53'),
(63, 'Desayuno de Tamal', 'Generosa porción de tamal tradicional acompañado de una taza de chocolate caliente espumoso y pan de bono.', 'desayunos', 13.50, 'https://cloudfront-us-east-1.images.arcpublishing.com/elespectador/7JVAPGYV6BGB3PXCVSJPSZYKFU.jpg', '2026-07-16 01:04:53'),
(64, 'Carimañolas', 'Masas fritas y crujientes en forma de torpedo elaboradas con yuca molida y rellenas de carne molida o queso.', 'desayunos', 5.50, 'https://cloudfront-us-east-1.images.arcpublishing.com/elespectador/VF7QRBWOAZHOBLHDQHTC23KC5Q.jpg', '2026-07-16 01:04:53'),
(65, 'Arepa con Queso', 'Arepa tradicional de maíz blanco, asada a la parrilla, untada con mantequilla y cubierta de queso derretido.', 'desayunos', 3.50, 'https://cdn3.myrealfood.app/s3-myrealfood/recipes/5mkW4POQeKzvoenUanVF/thumb/main_0_400x400_1679180391399.jpg', '2026-07-16 01:04:53'),
(66, 'Migas de Arepa', 'Trozos de arepa blanca remojados y revueltos en sartén con huevo frito, tomate fresco y cebolla larga.', 'desayunos', 12.00, 'https://www.mycolombianrecipes.com/wp-content/uploads/2010/03/Colombian-Migas-de-Arepa.jpg', '2026-07-16 01:04:53');
