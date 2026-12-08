-- =====================================================================
--  FilaCeroCR - Script de base de datos (instalación limpia)
--  Motor: MySQL 8 / MariaDB 10.4+ (XAMPP)   ·   Codificación: utf8mb4
--
--  Uso (phpMyAdmin > Importar, o por consola):
--      mysql -u root -P 3307 < database/filacerocr.sql
--
--  Si YA tiene la base creada con datos, NO use este archivo:
--  use database/migracion.sql.
--
--  Cuentas de prueba (contraseña "1234", guardada con hash bcrypt):
--      admin@filacero.com    -> administrador
--      pro@filacero.com      -> profesional
--      cliente@filacero.com  -> cliente
-- =====================================================================

SET NAMES utf8mb4;   -- evita que los acentos se guarden mal al importar por consola
CREATE DATABASE IF NOT EXISTS filacerocr_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE filacerocr_db;

-- ---------------------------------------------------------------------
-- negocios: barberías, salones, clínicas, etc.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS negocios (
    id_negocio  INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    tipo        VARCHAR(50)  NOT NULL,
    provincia   VARCHAR(50)  NULL,
    direccion   VARCHAR(150) NULL,
    telefono    VARCHAR(20)  NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- usuarios: quienes inician sesión (administrador, profesional, cliente)
-- contrasena guarda un HASH (password_hash), nunca texto plano.
-- id_negocio solo aplica a los profesionales.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario     INT AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(100) NOT NULL,
    correo         VARCHAR(100) NOT NULL,
    contrasena     VARCHAR(255) NOT NULL,
    rol            ENUM('administrador','profesional','cliente') NOT NULL DEFAULT 'cliente',
    id_negocio     INT NULL,
    fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_correo (correo),
    CONSTRAINT fk_usuarios_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios (id_negocio) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- clientes: personas que reservan. id_usuario enlaza con su cuenta de
-- acceso (NULL si el cliente fue creado sin cuenta).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS clientes (
    id_cliente  INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario  INT NULL,
    nombre      VARCHAR(100) NOT NULL,
    correo      VARCHAR(100) NOT NULL,
    telefono    VARCHAR(20)  NULL,
    UNIQUE KEY uq_clientes_usuario (id_usuario),
    CONSTRAINT fk_clientes_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- servicios
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS servicios (
    id_servicio      INT AUTO_INCREMENT PRIMARY KEY,
    id_negocio       INT NULL,
    nombre_servicio  VARCHAR(100) NOT NULL,
    descripcion      TEXT NULL,
    duracion         INT NOT NULL,                 -- minutos
    precio           DECIMAL(10,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_servicios_negocio FOREIGN KEY (id_negocio)
        REFERENCES negocios (id_negocio) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- horarios: espacios que cada profesional ofrece.
-- La llave única impide registrar dos veces el mismo espacio.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS horarios (
    id_horario      INT AUTO_INCREMENT PRIMARY KEY,
    id_profesional  INT NOT NULL,
    fecha           DATE NOT NULL,
    hora            TIME NOT NULL,
    disponible      TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_horario (id_profesional, fecha, hora),
    CONSTRAINT fk_horarios_profesional FOREIGN KEY (id_profesional)
        REFERENCES usuarios (id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- citas (RESTRICT: no se borra un cliente/servicio/profesional con citas)
-- id_horario enlaza la cita con el espacio reservado.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS citas (
    id_cita         INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente      INT NOT NULL,
    id_profesional  INT NOT NULL,
    id_servicio     INT NOT NULL,
    id_horario      INT NULL,
    fecha           DATE NOT NULL,
    hora            TIME NOT NULL,
    estado          ENUM('Pendiente','Confirmada','En atención','Finalizada','Cancelada')
                    NOT NULL DEFAULT 'Pendiente',
    nota            VARCHAR(255) NULL,
    fecha_creacion  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_citas_prof_fecha (id_profesional, fecha, hora),
    CONSTRAINT fk_citas_cliente     FOREIGN KEY (id_cliente)
        REFERENCES clientes (id_cliente),
    CONSTRAINT fk_citas_profesional FOREIGN KEY (id_profesional)
        REFERENCES usuarios (id_usuario),
    CONSTRAINT fk_citas_servicio    FOREIGN KEY (id_servicio)
        REFERENCES servicios (id_servicio),
    CONSTRAINT fk_citas_horario     FOREIGN KEY (id_horario)
        REFERENCES horarios (id_horario) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================================
--  Datos de prueba (INSERT IGNORE: se puede importar de nuevo sin duplicar)
-- =====================================================================
INSERT IGNORE INTO negocios (id_negocio, nombre, tipo, provincia, direccion, telefono) VALUES
 (1, 'Barbería El Corte', 'Barbería', 'San José', 'Escazú, San José', '22220000');

INSERT IGNORE INTO usuarios (id_usuario, nombre, correo, contrasena, rol, id_negocio) VALUES
 (1, 'Administrador',        'admin@filacero.com',   '$2y$10$HXC07UUwosFl5avbIkxdwuuGe5TitBBYjL.9hyjTfmKWFHBvPBByK', 'administrador', NULL),
 (2, 'Andrés Profesional',   'pro@filacero.com',     '$2y$10$HXC07UUwosFl5avbIkxdwuuGe5TitBBYjL.9hyjTfmKWFHBvPBByK', 'profesional',   1),
 (3, 'María Rodríguez',      'cliente@filacero.com', '$2y$10$HXC07UUwosFl5avbIkxdwuuGe5TitBBYjL.9hyjTfmKWFHBvPBByK', 'cliente',       NULL);

INSERT IGNORE INTO clientes (id_cliente, id_usuario, nombre, correo, telefono) VALUES
 (1, 3, 'María Rodríguez', 'cliente@filacero.com', '88880000');

INSERT IGNORE INTO servicios (id_servicio, id_negocio, nombre_servicio, descripcion, duracion, precio) VALUES
 (1, 1, 'Corte clásico',       'Corte tradicional con máquina y tijera.', 30, 6000),
 (2, 1, 'Corte y barba',       'Corte más perfilado de barba.',           50, 9500),
 (3, 1, 'Afeitado con toalla', 'Afeitado clásico con toalla caliente.',   25, 5000);

INSERT IGNORE INTO horarios (id_horario, id_profesional, fecha, hora, disponible) VALUES
 (1, 2, CURDATE() + INTERVAL 1 DAY, '09:00:00', 0),
 (2, 2, CURDATE() + INTERVAL 1 DAY, '09:30:00', 1),
 (3, 2, CURDATE() + INTERVAL 1 DAY, '10:00:00', 1),
 (4, 2, CURDATE() + INTERVAL 2 DAY, '09:00:00', 1),
 (5, 2, CURDATE() + INTERVAL 2 DAY, '09:30:00', 1);

INSERT IGNORE INTO citas (id_cita, id_cliente, id_profesional, id_servicio, id_horario, fecha, hora, estado) VALUES
 (1, 1, 2, 1, 1, CURDATE() + INTERVAL 1 DAY, '09:00:00', 'Confirmada');
