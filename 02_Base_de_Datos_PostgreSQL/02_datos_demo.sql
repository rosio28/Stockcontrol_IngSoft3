-- DATOS ILUSTRATIVOS DE DEMOSTRACIÓN. No representan datos reales de ninguna empresa.
BEGIN;
-- Usuarios de demostración (contraseñas: admin123 / encargado123; solo para demostración académica).
INSERT INTO usuarios (nombre_usuario, nombre_completo, rol, clave_hash) VALUES
 ('admin','Administrador del sistema','ADMINISTRADOR','$2y$10$Q.C0iArSPHFyzNFBxGqqheF53c.OLEcamN9w.spAp1cX8Qm3bQUBK'),
 ('encargado','Encargado de almacén (demo)','ENCARGADO','$2y$10$2H6I35uo7EqXFZZcUHDoZOq8ZOL4c9lm.cs4pMalf7f14mXDw7CXu');

INSERT INTO categorias (nombre, descripcion) VALUES
 ('Papelería','Papel, cuadernos y bloques'),
 ('Escritura','Bolígrafos, lápices y marcadores'),
 ('Archivo','Carpetas, folders y archivadores'),
 ('Accesorios de escritorio','Grapadoras, tijeras y cintas');

INSERT INTO productos (codigo,nombre,descripcion,id_categoria,precio_unitario,stock,stock_minimo) VALUES
 ('PAP-001','Resma papel bond carta 75 g','Resma de 500 hojas',1,42.00,40,10),
 ('PAP-002','Cuaderno universitario 100 hojas','Tapa blanda cuadriculado',1,8.50,25,10),
 ('ESC-001','Bolígrafo azul punta media','Caja individual',2,1.50,120,30),
 ('ESC-002','Lápiz HB','Unidad',2,1.00,5,20),
 ('ESC-003','Marcador permanente negro','Punta redonda',2,6.00,0,8),
 ('ARC-001','Folder manila tamaño carta','Paquete de 25',3,18.00,15,5),
 ('ARC-002','Archivador palanca A-Z','Lomo ancho',3,25.00,5,5),
 ('ACC-001','Grapadora metálica','Capacidad 20 hojas',4,35.00,3,4),
 ('ACC-002','Cinta adhesiva transparente','Rollo 18 mm',4,3.00,60,15);

INSERT INTO movimientos (id_producto,tipo,cantidad,stock_anterior,stock_resultante,motivo,id_usuario)
SELECT id_producto,'ENTRADA',stock,0,stock,'Inventario inicial (demo)',(SELECT id_usuario FROM usuarios WHERE nombre_usuario='encargado') FROM productos WHERE stock>0;
COMMIT;
