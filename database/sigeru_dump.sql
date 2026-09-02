-- ============================================================
-- SiGeRU - Sistema de Gestión de Residuos Urbanos
-- Script de creación de base de datos (MySQL 8)
-- Generado a partir del Diagrama Entidad-Relación
-- ============================================================

CREATE DATABASE IF NOT EXISTS sigeru
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE sigeru;

-- ============================================================
-- 1. USUARIO (tabla base para todos los roles)
-- ============================================================
CREATE TABLE usuario (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    apellido VARCHAR(150) NOT NULL,
<<<<<<< Updated upstream:database/sigeru_dump.sql
=======
    direccion VARCHAR(150),
>>>>>>> Stashed changes:src/data_base/sigeru_dump.sql
    email VARCHAR(150) NOT NULL UNIQUE,
    contraseña_hash VARCHAR(255) NOT NULL,
    salt VARCHAR(255) NOT NULL,
    numero_telefono VARCHAR(20),
    estado VARCHAR(20) NOT NULL DEFAULT 'activo',
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tiempo_ultima_conexion DATETIME
);

-- ============================================================
-- 2. EMPLEADOS (extiende a usuario, con datos adicionales)
-- ============================================================
CREATE TABLE empleados (
    cedula VARCHAR(15) PRIMARY KEY,
    id_usuario INT NOT NULL,
    fecha_nacimiento DATE,
    vencimiento_carne_salud DATE,
    turno VARCHAR(20),
    calle VARCHAR(150),
    numero VARCHAR(20),
    CONSTRAINT fk_empleados_usuario 
        FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
        ON DELETE CASCADE
);

-- ============================================================
-- 3. SUBTIPOS DE EMPLEADO
-- ============================================================
CREATE TABLE admin (
    cedula VARCHAR(15) PRIMARY KEY,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_admin_empleado
        FOREIGN KEY (cedula) REFERENCES empleados(cedula)
        ON DELETE CASCADE
);

CREATE TABLE operario (
    cedula VARCHAR(15) PRIMARY KEY,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_operario_empleado
        FOREIGN KEY (cedula) REFERENCES empleados(cedula)
        ON DELETE CASCADE
);

CREATE TABLE cuadrillero (
    cedula VARCHAR(15) PRIMARY KEY,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cuadrillero_empleado
        FOREIGN KEY (cedula) REFERENCES empleados(cedula)
        ON DELETE CASCADE
);

-- ============================================================
-- 4. VECINO (extiende a usuario)
-- ============================================================
CREATE TABLE vecino (
    id_vecino INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    CONSTRAINT fk_vecino_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
        ON DELETE CASCADE
);

-- ============================================================
-- 5. CUADRILLA
-- ============================================================
CREATE TABLE cuadrilla (
    id_cuadrilla INT AUTO_INCREMENT PRIMARY KEY,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 6. CAMION
-- (sin FK directa a ruta: la relación pasa por Asignacion_ruta)
-- ============================================================
CREATE TABLE camion (
    matricula VARCHAR(15) PRIMARY KEY,
    marca VARCHAR(50),
    modelo VARCHAR(50),
    año INT,
    capacidad_combustible DECIMAL(5,2) COMMENT 'Nivel de combustible',
    carga_maxima DECIMAL(10,2),
    estado VARCHAR(20) NOT NULL DEFAULT 'operativo',
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 7. RUTAS
-- ============================================================
CREATE TABLE rutas (
    id_ruta INT AUTO_INCREMENT PRIMARY KEY,
    horario VARCHAR(50),
    frecuencia VARCHAR(50),
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 8. CONTENEDORES
-- ============================================================
CREATE TABLE contenedores (
    id_contenedor INT AUTO_INCREMENT PRIMARY KEY,
    estado_operativo VARCHAR(20) NOT NULL,
    estado_actividad VARCHAR(20),
    tipo_residuo VARCHAR(30) NOT NULL,
    capacidad_total DECIMAL(10,2),
    capacidad_actual DECIMAL(10,2),
    capacidad_alerta DECIMAL(10,2),
    latitud DECIMAL(10,7),
    longitud DECIMAL(10,7),
    id_ruta INT,
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_contenedores_ruta
        FOREIGN KEY (id_ruta) REFERENCES rutas(id_ruta)
        ON DELETE SET NULL
);

-- ============================================================
-- 9. INSTALACION (centro de acopio / vertedero)
-- ============================================================
CREATE TABLE instalacion_acopio_vertedero (
    rut VARCHAR(15) PRIMARY KEY,
    tipo VARCHAR(30) NOT NULL,
    direccion VARCHAR(150),
    latitud DECIMAL(10,7),
    longitud DECIMAL(10,7),
    fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- 10. INCIDENCIAS
-- (con FK directa a contenedor y a usuario reportante)
-- ============================================================
CREATE TABLE incidencias (
    uuid CHAR(36) PRIMARY KEY,
    motivo VARCHAR(50) NOT NULL,
    tipo VARCHAR(50),
    descripcion TEXT,
    foto VARCHAR(255),
    estado VARCHAR(20) NOT NULL DEFAULT 'abierta',
    fecha DATE NOT NULL,
    hora TIME NOT NULL,
    id_contenedor INT NOT NULL,
    id_usuario INT NOT NULL,
    CONSTRAINT fk_incidencias_contenedor
        FOREIGN KEY (id_contenedor) REFERENCES contenedores(id_contenedor),
    CONSTRAINT fk_incidencias_usuario
        FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
);

-- ============================================================
-- 11. RUTA_CONTENEDOR (junction N:N con orden de visita)
-- ============================================================
CREATE TABLE ruta_contenedor (
    id_ruta_contenedor INT AUTO_INCREMENT PRIMARY KEY,
    orden INT NOT NULL,
    id_ruta INT NOT NULL,
    id_contenedor INT NOT NULL,
    CONSTRAINT fk_rc_ruta
        FOREIGN KEY (id_ruta) REFERENCES rutas(id_ruta),
    CONSTRAINT fk_rc_contenedor
        FOREIGN KEY (id_contenedor) REFERENCES contenedores(id_contenedor)
);

-- ============================================================
-- 12. RUTA_CONTENEDOR_CENTRO (recepción de camión en centro)
-- ============================================================
CREATE TABLE ruta_contenedor_centro (
    id_ruta_contenedor_centro INT AUTO_INCREMENT PRIMARY KEY,
    camion_pesaje DECIMAL(10,2),
    hora_llegada DATETIME,
    id_ruta INT NOT NULL,
    matricula VARCHAR(15) NOT NULL,
    rut VARCHAR(15) NOT NULL,
    CONSTRAINT fk_rcc_ruta
        FOREIGN KEY (id_ruta) REFERENCES rutas(id_ruta),
    CONSTRAINT fk_rcc_camion
        FOREIGN KEY (matricula) REFERENCES camion(matricula),
    CONSTRAINT fk_rcc_instalacion
        FOREIGN KEY (rut) REFERENCES instalacion_acopio_vertedero(rut)
);

-- ============================================================
-- 13. OPERARIO_CENTRO (junction Operario - Instalación)
-- ============================================================
CREATE TABLE operario_centro (
    cedula VARCHAR(15) PRIMARY KEY,
    rut VARCHAR(15) NOT NULL,
    CONSTRAINT fk_oc_operario
        FOREIGN KEY (cedula) REFERENCES operario(cedula),
    CONSTRAINT fk_oc_instalacion
        FOREIGN KEY (rut) REFERENCES instalacion_acopio_vertedero(rut)
);

-- ============================================================
-- 14. MODIFICA_CONTENEDOR (historial de cambios - auditoría)
-- ============================================================
CREATE TABLE modifica_contenedor (
    id_modificacion INT AUTO_INCREMENT PRIMARY KEY,
    id_contenedor INT NOT NULL,
    cedula VARCHAR(15) NOT NULL,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    estado VARCHAR(20),
    latitud DECIMAL(10,7),
    longitud DECIMAL(10,7),
    CONSTRAINT fk_mc_contenedor
        FOREIGN KEY (id_contenedor) REFERENCES contenedores(id_contenedor),
    CONSTRAINT fk_mc_empleado
        FOREIGN KEY (cedula) REFERENCES empleados(cedula)
);

-- ============================================================
-- 15. ASIGNACION_CUADRILLA (junction Cuadrilla - Ruta)
-- ============================================================
CREATE TABLE asignacion_cuadrilla (
    id_asignaciones INT AUTO_INCREMENT PRIMARY KEY,
    id_cuadrilla INT NOT NULL,
    id_ruta INT NOT NULL,
    CONSTRAINT fk_ac_cuadrilla
        FOREIGN KEY (id_cuadrilla) REFERENCES cuadrilla(id_cuadrilla),
    CONSTRAINT fk_ac_ruta
        FOREIGN KEY (id_ruta) REFERENCES rutas(id_ruta)
);

-- ============================================================
-- 16. ASIGNACION_RUTA (junction Camión - Ruta, clave compuesta)
-- ============================================================
CREATE TABLE asignacion_ruta (
    matricula VARCHAR(15) NOT NULL,
    id_ruta INT NOT NULL,
    PRIMARY KEY (matricula, id_ruta),
    CONSTRAINT fk_ar_camion
        FOREIGN KEY (matricula) REFERENCES camion(matricula),
    CONSTRAINT fk_ar_ruta
        FOREIGN KEY (id_ruta) REFERENCES rutas(id_ruta)
);
