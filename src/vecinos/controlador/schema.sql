-- ===========================
--   NEOLOGIX — BASE DE DATOS
--   Tabla: usuario
--   Basado en: Material teórico PHP - Ejemplo 6 (Oauth 2.0)
-- ===========================

CREATE DATABASE IF NOT EXISTS neologix_db;

CREATE TABLE IF NOT EXISTS neologix_db.usuario (
  id           INT(11)      NOT NULL AUTO_INCREMENT,
  usr_name     VARCHAR(100) NOT NULL,
  usr_email    VARCHAR(100) UNIQUE NOT NULL,
  usr_pass     VARCHAR(100) NOT NULL,
  usr_rol      VARCHAR(50)  NOT NULL DEFAULT 'vecino',  -- Roles: administrador, cuadrilla, operario, vecino
  imagen       VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (id)
);

-- Usuario de prueba para testear el login
INSERT INTO neologix_db.usuario (usr_name, usr_email, usr_pass, usr_rol)
VALUES ('Admin Neologix', 'admin@neologix.com', '123456', 'administrador');
