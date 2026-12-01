-- Datos de demostración. Cuentas: cliente@sportres.com / Cliente123,
-- operativo@sportres.com / Operativo123, admin@sportres.com / Admin123
SET NAMES utf8mb4;
INSERT INTO usuarios (nombre, correo, telefono, clave_hash, rol) VALUES
('Ana Pérez','cliente@sportres.com','6000-1111','$2y$10$axOWSzSNX0SJyTLWxsge6O/Ggvf/svLSaNNa08jHsfTrpt8Y/lLra','CLIENTE'),
('Luis Gómez','operativo@sportres.com','6000-2222','$2y$10$rnCcRIV6JmVHh.D1LU0x/eM9pD.VEA.1YfGilGqpajeZCTA3qU/9i','PERSONAL_OPERATIVO'),
('María Díaz','admin@sportres.com','6000-3333','$2y$10$2F3crHKeJjhPS96tmVZ.P.uBpMlWkUpbzh5YU75sL7x7Umf3ZvKEu','ADMINISTRADOR');

INSERT INTO instalaciones (nombre, deporte, descripcion, capacidad, activa) VALUES
('Cancha Fútbol 5 · A','Fútbol','Césped sintético con iluminación nocturna.',10,1),
('Baloncesto Central','Baloncesto','Cancha techada con piso de madera.',10,1),
('Pádel Norte 1','Pádel','Cancha de cristal para dobles.',4,1),
('Cancha Fútbol 7','Fútbol','Cancha grande, en mantenimiento general.',14,0);

-- Horario: lunes a domingo, mañana 08-12 y tarde 16-20
INSERT INTO horarios (instalacion_id, dia_semana, hora_inicio, hora_fin, tarifa)
SELECT i.id, d.n, h.ini, h.fin, i.tarifa
FROM (SELECT 1 id, 25.00 tarifa UNION SELECT 2, 18.00 UNION SELECT 3, 30.00 UNION SELECT 4, 40.00) i
CROSS JOIN (SELECT 1 n UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7) d
CROSS JOIN (SELECT '08:00:00' ini,'12:00:00' fin UNION SELECT '16:00:00','20:00:00') h;

INSERT INTO bloqueos (instalacion_id, fecha, hora_inicio, hora_fin, motivo, creado_por)
VALUES (1, CURDATE() + INTERVAL 2 DAY, '19:00:00','20:00:00','Mantenimiento de iluminación',3);

INSERT INTO reservas (codigo, usuario_id, instalacion_id, fecha, hora_inicio, monto, estado, origen, slot_activo) VALUES
('SR-100001',1,1,CURDATE(),'16:00:00',25,'ACTIVA','WEB',1),
('SR-100002',1,3,CURDATE()+INTERVAL 5 DAY,'19:00:00',30,'ACTIVA','WEB',1),
('SR-100003',1,2,CURDATE()-INTERVAL 10 DAY,'18:00:00',18,'ASISTIDA','WEB',1),
('SR-100004',1,1,CURDATE()-INTERVAL 15 DAY,'10:00:00',25,'CANCELADA','WEB',NULL);
