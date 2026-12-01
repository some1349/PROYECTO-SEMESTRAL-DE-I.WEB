-- =====================================================================
-- SportRes · Esquema de la base de datos (MySQL / MariaDB)
-- Importar dentro de la base de datos ya creada (phpMyAdmin > Importar).
-- Tablas = clases del modelo de la Fase 1: Usuario, Instalacion, Horario,
-- Bloqueo y Reserva.
-- =====================================================================

SET NAMES utf8mb4;

DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS bloqueos;
DROP TABLE IF EXISTS horarios;
DROP TABLE IF EXISTS instalaciones;
DROP TABLE IF EXISTS usuarios;

-- Usuario: persona con acceso. El rol define lo que puede hacer (CU-01, CU-07).
CREATE TABLE usuarios (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(100) NOT NULL,
  correo      VARCHAR(120) NOT NULL,
  telefono    VARCHAR(20)  NULL,
  clave_hash  VARCHAR(255) NOT NULL,                 -- contraseña cifrada (password_hash), nunca en texto
  rol         ENUM('CLIENTE','PERSONAL_OPERATIVO','ADMINISTRADOR') NOT NULL DEFAULT 'CLIENTE',
  activo      TINYINT(1)   NOT NULL DEFAULT 1,
  creado_en   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_correo (correo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Instalacion: cancha o instalación que se puede reservar (CU-05).
CREATE TABLE instalaciones (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(100) NOT NULL,
  deporte     VARCHAR(30)  NOT NULL,
  descripcion VARCHAR(300) NULL,
  capacidad   SMALLINT UNSIGNED NOT NULL DEFAULT 10,
  activa      TINYINT(1)   NOT NULL DEFAULT 1,       -- 0 = dada de baja
  PRIMARY KEY (id),
  KEY ix_instalaciones_deporte (deporte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Horario: configuración normal de una instalación (día, hora de inicio y fin, tarifa por hora).
CREATE TABLE horarios (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  instalacion_id INT UNSIGNED NOT NULL,
  dia_semana     TINYINT UNSIGNED NOT NULL,          -- 1 = lunes ... 7 = domingo
  hora_inicio    TIME NOT NULL,
  hora_fin       TIME NOT NULL,
  tarifa         DECIMAL(8,2) NOT NULL,              -- precio de cada hora dentro de este horario
  PRIMARY KEY (id),
  KEY ix_horarios_inst_dia (instalacion_id, dia_semana),
  CONSTRAINT fk_horarios_inst FOREIGN KEY (instalacion_id) REFERENCES instalaciones (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bloqueo: cierre puntual por mantenimiento en una fecha y horas concretas (CU-05).
CREATE TABLE bloqueos (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  instalacion_id INT UNSIGNED NOT NULL,
  fecha          DATE NOT NULL,
  hora_inicio    TIME NOT NULL,
  hora_fin       TIME NOT NULL,                      -- 24:00 = hasta el final del día
  motivo         VARCHAR(200) NOT NULL,
  creado_por     INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY ix_bloqueos_inst_fecha (instalacion_id, fecha),
  CONSTRAINT fk_bloqueos_inst FOREIGN KEY (instalacion_id) REFERENCES instalaciones (id) ON DELETE CASCADE,
  CONSTRAINT fk_bloqueos_usuario FOREIGN KEY (creado_por) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reserva: uso reservado de una instalación en una fecha y hora (CU-03, CU-04, CU-08, CU-09).
-- Si es presencial no tiene usuario: usa nombre_cliente y telefono_cliente.
-- "monto" guarda el precio al reservar, así un cambio de tarifa no altera reservas ya hechas.
CREATE TABLE reservas (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo           VARCHAR(12)  NULL,
  usuario_id       INT UNSIGNED NULL,
  nombre_cliente   VARCHAR(100) NULL,
  telefono_cliente VARCHAR(20)  NULL,
  instalacion_id   INT UNSIGNED NOT NULL,
  fecha            DATE NOT NULL,
  hora_inicio      TIME NOT NULL,                    -- cada reserva dura una hora
  monto            DECIMAL(8,2) NOT NULL,
  estado           ENUM('ACTIVA','CANCELADA','ASISTIDA') NOT NULL DEFAULT 'ACTIVA',
  origen           ENUM('WEB','PRESENCIAL') NOT NULL DEFAULT 'WEB',
  registrada_por   INT UNSIGNED NULL,                -- personal que la registró (presencial)
  creada_en        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- slot_activo vale 1 mientras la reserva ocupa el horario y NULL cuando se cancela.
  -- Con la llave única, la base de datos impide dos reservas activas en el mismo horario.
  slot_activo      TINYINT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reservas_codigo (codigo),
  UNIQUE KEY uq_reservas_slot (instalacion_id, fecha, hora_inicio, slot_activo),
  KEY ix_reservas_usuario (usuario_id, fecha),
  KEY ix_reservas_fecha (fecha),
  CONSTRAINT fk_reservas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL,
  CONSTRAINT fk_reservas_inst FOREIGN KEY (instalacion_id) REFERENCES instalaciones (id),
  CONSTRAINT fk_reservas_staff FOREIGN KEY (registrada_por) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
