-- ============================================================
-- Migración: conexión del módulo de vecinos (src/vecinos) a sigeru
-- Ejecutar DESPUÉS de importar sigeru_dump.sql
-- ============================================================

USE sigeru;

-- El formulario "Mi perfil" pide barrio además de dirección.
ALTER TABLE usuario
  ADD COLUMN barrio VARCHAR(100) DEFAULT NULL AFTER direccion;

-- El formulario "Reportar incidencia" es de texto libre (no elige
-- un contenedor puntual), así que id_contenedor pasa a ser opcional
-- y se agregan barrio/dirección como texto.
ALTER TABLE incidencias
  MODIFY id_contenedor INT NULL,
  ADD COLUMN barrio VARCHAR(100) DEFAULT NULL AFTER tipo,
  ADD COLUMN direccion VARCHAR(150) DEFAULT NULL AFTER barrio;

-- No existía tabla para las preferencias de notificación del vecino.
CREATE TABLE IF NOT EXISTS preferencias_notificacion (
  id_usuario INT PRIMARY KEY,
  email_activo TINYINT(1) NOT NULL DEFAULT 1,
  whatsapp_activo TINYINT(1) NOT NULL DEFAULT 1,
  recordatorio_activo TINYINT(1) NOT NULL DEFAULT 0,
  newsletter_activo TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_preferencias_usuario
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
    ON DELETE CASCADE
);

-- Vecino de prueba para testear signin.php (email: vecino1@correo.uy / clave: vecino123)
INSERT INTO usuario (nombre, apellido, email, contraseña_hash, salt, numero_telefono, direccion, barrio)
VALUES (
  'Vecino1', 'Pérez', 'vecino1@correo.uy',
  '$2y$12$kmbwJ9.oxJBzyYpsyRJpHOfn8o0Yz06WMzQaDvaETgVSUWTY7oSFe',
  '9521678e1d8fbcdbd39ad0be226a0c73',
  '+598 00 000 000', 'Av. Brasil 2450', 'Pocitos'
);

SET @id_vecino_prueba := LAST_INSERT_ID();

INSERT INTO vecino (id_usuario) VALUES (@id_vecino_prueba);
INSERT INTO preferencias_notificacion (id_usuario) VALUES (@id_vecino_prueba);
