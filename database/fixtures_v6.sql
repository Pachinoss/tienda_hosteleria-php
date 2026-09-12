-- Datos exclusivamente ficticios; cargar solo en una BD de pruebas vacía.
INSERT INTO mesas (id, numero) VALUES (12, 3), (13, 4);
INSERT INTO productos (nombre, descripcion, categoria, precio) VALUES
('Producto de prueba A', 'Dato ficticio para pruebas de pedidos', 'platos_principales', 0.10),
('Producto de prueba B', 'Dato ficticio para importes superiores a mil', 'postres', 1234.56);
