-- =====================================================================
--  FilaCeroCR - MIGRACIÓN de una base de datos YA existente
--  Para quienes ya tienen filacerocr_db (usuarios, clientes, servicios,
--  horarios, citas) con sus datos. NO borra nada.
--  Requiere MariaDB (XAMPP) por el uso de "IF NOT EXISTS" en ALTER.
--
--  ANTES de ejecutar: haga una copia de seguridad
--      mysqldump -u root -P 3307 filacerocr_db > respaldo.sql
--
--  Es seguro ejecutarlo más de una vez.
--
--  Si falla en "uq_usuarios_correo" o "uq_horario" es porque ya hay datos
--  duplicados (mismo correo o mismo profesional+fecha+hora): elimine los
--  duplicados y vuelva a ejecutar.
-- =====================================================================
SET NAMES utf8mb4;   -- evita que los acentos se guarden mal al importar por consola
USE filacerocr_db;

-- 1) Tabla nueva: negocios
CREATE TABLE IF NOT EXISTS negocios (
    id_negocio  INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    tipo        VARCHAR(50)  NOT NULL,
    provincia   VARCHAR(50)  NULL,
    direccion   VARCHAR(150) NULL,
    telefono    VARCHAR(20)  NULL
) ENGINE=InnoDB;

-- 2) usuarios: espacio para el hash, negocio del profesional, correo único
ALTER TABLE usuarios MODIFY contrasena VARCHAR(255) NOT NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS id_negocio INT NULL;
ALTER TABLE usuarios ADD COLUMN IF NOT EXISTS fecha_registro TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE usuarios ADD UNIQUE INDEX IF NOT EXISTS uq_usuarios_correo (correo);
ALTER TABLE usuarios ADD CONSTRAINT fk_usuarios_negocio FOREIGN KEY IF NOT EXISTS (id_negocio)
    REFERENCES negocios (id_negocio) ON DELETE SET NULL;

-- 3) clientes: vínculo con la cuenta de acceso
ALTER TABLE clientes ADD COLUMN IF NOT EXISTS id_usuario INT NULL;
ALTER TABLE clientes MODIFY telefono VARCHAR(20) NULL;
-- Enlaza automáticamente a los clientes que ya tienen una cuenta con el mismo correo
UPDATE clientes c
   JOIN usuarios u ON u.correo = c.correo AND u.rol = 'cliente'
   SET c.id_usuario = u.id_usuario
 WHERE c.id_usuario IS NULL;
ALTER TABLE clientes ADD UNIQUE INDEX IF NOT EXISTS uq_clientes_usuario (id_usuario);
ALTER TABLE clientes ADD CONSTRAINT fk_clientes_usuario FOREIGN KEY IF NOT EXISTS (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE SET NULL;

-- 4) servicios: negocio y precio
ALTER TABLE servicios ADD COLUMN IF NOT EXISTS id_negocio INT NULL;
ALTER TABLE servicios ADD COLUMN IF NOT EXISTS precio DECIMAL(10,2) NOT NULL DEFAULT 0;
ALTER TABLE servicios ADD CONSTRAINT fk_servicios_negocio FOREIGN KEY IF NOT EXISTS (id_negocio)
    REFERENCES negocios (id_negocio) ON DELETE SET NULL;

-- 5) horarios: no permitir el mismo espacio dos veces
ALTER TABLE horarios ADD UNIQUE INDEX IF NOT EXISTS uq_horario (id_profesional, fecha, hora);

-- 6) citas: enlace con el horario reservado y nota del cliente
ALTER TABLE citas ADD COLUMN IF NOT EXISTS id_horario INT NULL;
ALTER TABLE citas ADD COLUMN IF NOT EXISTS nota VARCHAR(255) NULL;
ALTER TABLE citas ADD COLUMN IF NOT EXISTS fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE citas ADD CONSTRAINT fk_citas_horario FOREIGN KEY IF NOT EXISTS (id_horario)
    REFERENCES horarios (id_horario) ON DELETE SET NULL;

-- Nota sobre contraseñas: las que estén en texto plano se convierten a hash
-- automáticamente la primera vez que cada usuario inicia sesión
-- (ver iniciar_sesion.php). No hace falta tocarlas aquí.
