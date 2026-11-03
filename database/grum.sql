-- versión: 8
CREATE DATABASE IF NOT EXISTS grum CHARACTER SET utf8mb4; -- establece la distribución de carácteres a UTF-8, para tolerar los tíldes y caracteres especiales como Ñ
USE grum;


-- tabla de usuario
CREATE TABLE usuario (
  id_usuario INT UNSIGNED AUTO_INCREMENT NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  email VARCHAR(254) NOT NULL,
  contrasenia_hash CHAR(64) NOT NULL,
  salt CHAR(12) NOT NULL,
  estado ENUM('Activo', 'Suspendido', 'Eliminado') DEFAULT 'Activo' NOT NULL, -- enum: tipo de dato que puede tener diferentes opciones. en este caso: activo, suspendido, eliminado
  fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
  fecha_ultimo_acceso DATETIME NULL,
  fecha_baja DATETIME NULL,
  cambio_clave_pendiente BOOLEAN DEFAULT FALSE NOT NULL,
  fecha_modificacion DATETIME NULL,
  id_usuario_modificacion INT UNSIGNED NULL,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_usuario_email (email),
  CONSTRAINT fk_usuario_modificador FOREIGN KEY (id_usuario_modificacion) REFERENCES usuario (id_usuario)
);

-- tabla de empleado
CREATE TABLE empleado (
  id_usuario INT UNSIGNED NOT NULL,
  ci CHAR(8) NOT NULL,
  vencimiento_carne_salud DATE NOT NULL,
  fecha_modificacion DATETIME NULL,
  id_usuario_modificacion INT UNSIGNED NULL,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_empleado_ci (ci),
  CONSTRAINT ck_empleado_ci CHECK (ci REGEXP '^[0-9]{8}$'), -- verifica que la cédula solo tenga el formato adecuado
  CONSTRAINT fk_empleado_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario),
  CONSTRAINT fk_empleado_modificador FOREIGN KEY (id_usuario_modificacion) REFERENCES usuario (id_usuario)
);

-- tabla de instalaciones
CREATE TABLE instalacion (
  id_instalacion INT UNSIGNED AUTO_INCREMENT NOT NULL,
  tipo ENUM('Vertedero', 'Centro de acopio') NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  latitud DECIMAL(10, 7) NOT NULL,  -- decimal: 10 dígitos en total, 7 de ellos van después del punto: ejemplo 100.1234567
  longitud DECIMAL(10, 7) NOT NULL,
  capacidad_total DECIMAL(14, 2) NOT NULL,
  capacidad_ocupada DECIMAL(14, 2) DEFAULT 0 NOT NULL,
  tolerancia_capacidad DECIMAL(10, 2) NOT NULL,
  razon_social VARCHAR(150) NULL,
  rut CHAR(12) NULL,
  estado_operativo ENUM('Activa', 'Cerrado por capacidad', 'Fuera de servicio') DEFAULT 'Activa' NOT NULL,
  fecha_ingreso DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
  fecha_baja DATETIME NULL,
  fecha_modificacion DATETIME NULL,
  id_usuario_modificacion INT UNSIGNED NULL,
  PRIMARY KEY (id_instalacion),
  UNIQUE KEY uq_instalacion_rut (rut),
  CONSTRAINT ck_instalacion_latitud CHECK (latitud BETWEEN -90 AND 90), -- corrige los valores de la latitud y longitud
  CONSTRAINT ck_instalacion_longitud CHECK (longitud BETWEEN -180 AND 180),
  CONSTRAINT ck_instalacion_capacidad_total CHECK (capacidad_total > 0),  -- corrige el valor de la capacidad total para que sea mayor (o mayor e igual) a 0
  CONSTRAINT ck_instalacion_capacidad_ocupada CHECK (capacidad_ocupada >= 0),
  CONSTRAINT ck_instalacion_tolerancia CHECK (tolerancia_capacidad >= 0),
  CONSTRAINT ck_instalacion_rut CHECK (rut REGEXP '^[0-9]{12}$'), -- revisa el RUT de la empresa
  CONSTRAINT fk_instalacion_modificador FOREIGN KEY (id_usuario_modificacion) REFERENCES usuario (id_usuario)
);

-- tabla de administrador
CREATE TABLE administrador (
  id_usuario INT UNSIGNED NOT NULL,
  es_raiz BOOLEAN DEFAULT FALSE NOT NULL,
  fecha_alta DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
  fecha_baja DATETIME NULL,
  -- columna calculada: vale 1 solo para el raíz y nulo para el resto, así que al ser única no puede haber dos raíz
  raiz_unica TINYINT AS (IF(es_raiz, 1, NULL)) STORED,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_administrador_raiz (raiz_unica),
  CONSTRAINT fk_administrador_empleado FOREIGN KEY (id_usuario) REFERENCES empleado (id_usuario)
);

-- tabla de operario
CREATE TABLE operario (
  id_usuario INT UNSIGNED NOT NULL,
  id_instalacion INT UNSIGNED NOT NULL,
  fecha_alta DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
  fecha_baja DATETIME NULL,
  fecha_modificacion DATETIME NULL,
  id_usuario_modificacion INT UNSIGNED NULL,
  PRIMARY KEY (id_usuario),
  CONSTRAINT fk_operario_empleado FOREIGN KEY (id_usuario) REFERENCES empleado (id_usuario),
  CONSTRAINT fk_operario_instalacion FOREIGN KEY (id_instalacion) REFERENCES instalacion (id_instalacion),
  CONSTRAINT fk_operario_modificador FOREIGN KEY (id_usuario_modificacion) REFERENCES usuario (id_usuario)
);

-- tabla de cuadrillero
CREATE TABLE cuadrillero (
  id_usuario INT UNSIGNED NOT NULL,
  esta_trabajando BOOLEAN DEFAULT FALSE NOT NULL,
  fecha_alta DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
  fecha_baja DATETIME NULL,
  PRIMARY KEY (id_usuario),
  CONSTRAINT fk_cuadrillero_empleado FOREIGN KEY (id_usuario) REFERENCES empleado (id_usuario)
);

-- tabla de los tipos de residuos para la instalacion
CREATE TABLE instalacion_tipo_residuo (
  id_instalacion INT UNSIGNED NOT NULL,
  tipo_residuo ENUM('Orgánico', 'Reciclable', 'Mezclado') NOT NULL,
  PRIMARY KEY (id_instalacion, tipo_residuo),
  CONSTRAINT fk_itr_instalacion FOREIGN KEY (id_instalacion) REFERENCES instalacion (id_instalacion)
);

-- tabla de tipo de maquinaria
CREATE TABLE tipo_maquinaria (
  id_tipo_maquinaria INT UNSIGNED AUTO_INCREMENT NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  PRIMARY KEY (id_tipo_maquinaria),
  UNIQUE KEY uq_tipo_maquinaria_nombre (nombre)
);

-- tabla de maquinaria por instalación
CREATE TABLE instalacion_maquinaria (
  id_instalacion INT UNSIGNED NOT NULL,
  id_tipo_maquinaria INT UNSIGNED NOT NULL,
  cantidad INT UNSIGNED DEFAULT 0 NOT NULL,
  fecha_modificacion DATETIME NULL,
  id_usuario_modificacion INT UNSIGNED NULL,
  PRIMARY KEY (id_instalacion, id_tipo_maquinaria),
  CONSTRAINT fk_im_instalacion FOREIGN KEY (id_instalacion) REFERENCES instalacion (id_instalacion),
  CONSTRAINT fk_im_tipo_maquinaria FOREIGN KEY (id_tipo_maquinaria) REFERENCES tipo_maquinaria (id_tipo_maquinaria),
  CONSTRAINT fk_im_modificador FOREIGN KEY (id_usuario_modificacion) REFERENCES usuario (id_usuario)
);

-- tabla de contenedores
-- un contenedor puede estar en varias rutas, esa relación va en ruta_contenedor
CREATE TABLE contenedor (
  id_contenedor INT UNSIGNED AUTO_INCREMENT NOT NULL,
  tipo_residuo ENUM('Orgánico', 'Reciclable', 'Mezclado') NOT NULL,
  latitud DECIMAL(10, 7) NOT NULL,
  longitud DECIMAL(10, 7) NOT NULL,
  estado_operativo ENUM('Funcional', 'Mantenimiento', 'Deshabilitado', 'Eliminado') DEFAULT 'Funcional' NOT NULL,
  capacidad_total DECIMAL(10, 2) NOT NULL,
  es_repuesto BOOLEAN DEFAULT FALSE NOT NULL,
  fecha_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_baja DATETIME NULL,
  fecha_ultima_recogida DATETIME NULL,
  fecha_modificacion DATETIME NULL,
  id_usuario_modificacion INT UNSIGNED NULL,
  PRIMARY KEY (id_contenedor),
  CONSTRAINT ck_contenedor_latitud CHECK (latitud BETWEEN -90 AND 90),
  CONSTRAINT ck_contenedor_longitud CHECK (longitud BETWEEN -180 AND 180),
  CONSTRAINT ck_contenedor_capacidad CHECK (capacidad_total > 0),
  CONSTRAINT fk_contenedor_modificador FOREIGN KEY (id_usuario_modificacion) REFERENCES usuario (id_usuario)
);

-- tabla de incidencias
CREATE TABLE incidencia (
  id_incidencia INT UNSIGNED AUTO_INCREMENT NOT NULL,
  motivo ENUM('Rotura', 'Desborde', 'Basura fuera de lugar', 'Vandalizado', 'Otro') NOT NULL,
  descripcion TEXT NOT NULL,
  foto VARCHAR(255) NULL,
  estado ENUM('Abierta', 'En curso', 'Resuelta', 'Cancelada') DEFAULT 'Abierta' NOT NULL,
  fecha_hora_creacion DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
  fecha_hora_resolucion DATETIME NULL,
  id_usuario_reporta INT UNSIGNED NOT NULL,
  id_contenedor INT UNSIGNED NOT NULL,
  fecha_modificacion DATETIME NULL,
  id_usuario_modificacion INT UNSIGNED NULL,
  PRIMARY KEY (id_incidencia),
  CONSTRAINT fk_incidencia_reporta FOREIGN KEY (id_usuario_reporta) REFERENCES usuario (id_usuario),
  CONSTRAINT fk_incidencia_contenedor FOREIGN KEY (id_contenedor) REFERENCES contenedor (id_contenedor),
  CONSTRAINT fk_incidencia_modificador FOREIGN KEY (id_usuario_modificacion) REFERENCES usuario (id_usuario)
);

-- tabla de camión
-- id_ruta_ultima se enlaza a ruta con un ALTER al final, porque ruta referencia a camion
CREATE TABLE camion (
  matricula CHAR(7) NOT NULL,
  capacidad_carga DECIMAL(10, 2) NOT NULL,
  capacidad_tripulacion TINYINT UNSIGNED NOT NULL,
  tipo_carga ENUM('Lateral', 'Trasera', 'Frontal') NOT NULL,
  capacidad_combustible DECIMAL(8, 2) NULL,
  marca VARCHAR(50) NULL,
  modelo VARCHAR(50) NULL,
  anio SMALLINT UNSIGNED NULL,
  estado ENUM('Disponible', 'En circulación', 'No disponible', 'Mantenimiento', 'Dado de baja') DEFAULT 'Disponible' NOT NULL,
  fecha_alta DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
  id_ruta_ultima INT UNSIGNED NULL,
  fecha_modificacion DATETIME NULL,
  id_usuario_modificacion INT UNSIGNED NULL,
  PRIMARY KEY (matricula),
  UNIQUE KEY uq_camion_ultima_ruta (id_ruta_ultima),  -- una ruta es la última de un camión (los NULL no chocan entre sí)
  CONSTRAINT ck_camion_matricula CHECK (matricula REGEXP '^[A-Z]{3}[0-9]{4}$'), -- acepta también minúsculas, así que la aplicación las pasa a mayúsculas antes de guardar
  CONSTRAINT ck_camion_carga CHECK (capacidad_carga > 0),
  CONSTRAINT ck_camion_tripulacion CHECK (capacidad_tripulacion > 0),
  CONSTRAINT ck_camion_combustible CHECK (capacidad_combustible > 0),
  CONSTRAINT ck_camion_anio CHECK (anio > 0),
  CONSTRAINT fk_camion_modificador FOREIGN KEY (id_usuario_modificacion) REFERENCES usuario (id_usuario)
);

-- tabla de rutas
CREATE TABLE ruta (
  id_ruta INT UNSIGNED AUTO_INCREMENT NOT NULL,
  tipo ENUM('Recolección', 'Resolución de incidencia') NOT NULL,
  tipo_residuo ENUM('Orgánico', 'Reciclable', 'Mezclado') NOT NULL,
  fecha_hora_inicio DATETIME NOT NULL,
  fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP NOT NULL,
  iniciada BOOLEAN DEFAULT FALSE NOT NULL,
  ultimo_inicio DATETIME NULL,
  parada_actual SMALLINT UNSIGNED NULL,
  ultima_finalizacion DATETIME NULL,
  fecha_cancelacion DATETIME NULL,
  matricula CHAR(7) NOT NULL,
  id_instalacion_destino INT UNSIGNED NOT NULL,
  id_incidencia INT UNSIGNED NULL,
  id_operario_finaliza INT UNSIGNED NULL,
  fecha_modificacion DATETIME NULL,
  id_usuario_modificacion INT UNSIGNED NULL,
  PRIMARY KEY (id_ruta),
  -- solo la ruta de resolución tiene incidencia
  CONSTRAINT ck_ruta_incidencia CHECK ((tipo = 'Recolección') = (id_incidencia IS NULL)),
  -- la parada actual es el orden de una parada y solo tiene valor mientras la ruta está iniciada
  CONSTRAINT ck_ruta_parada_actual CHECK (parada_actual IS NULL OR (iniciada AND parada_actual > 0)),
  CONSTRAINT fk_ruta_camion FOREIGN KEY (matricula) REFERENCES camion (matricula),
  CONSTRAINT fk_ruta_destino FOREIGN KEY (id_instalacion_destino) REFERENCES instalacion (id_instalacion),
  CONSTRAINT fk_ruta_incidencia FOREIGN KEY (id_incidencia) REFERENCES incidencia (id_incidencia),
  CONSTRAINT fk_ruta_operario FOREIGN KEY (id_operario_finaliza) REFERENCES operario (id_usuario),
  CONSTRAINT fk_ruta_modificador FOREIGN KEY (id_usuario_modificacion) REFERENCES usuario (id_usuario)
);

-- tabla de los dias de la ruta
CREATE TABLE ruta_dia (
  id_ruta INT UNSIGNED NOT NULL,
  dia_semana ENUM('Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo') NOT NULL,
  PRIMARY KEY (id_ruta, dia_semana),
  CONSTRAINT fk_ruta_dia_ruta FOREIGN KEY (id_ruta) REFERENCES ruta (id_ruta)
);

-- tabla de ruta de cuadrillero
CREATE TABLE ruta_cuadrillero (
  id_ruta INT UNSIGNED NOT NULL,
  id_cuadrillero INT UNSIGNED NOT NULL,
  es_coordinador BOOLEAN DEFAULT FALSE NOT NULL,
  -- columna calculada: vale 1 solo para el coordinador y nulo para el resto
  coordinador_unico TINYINT AS (IF(es_coordinador, 1, NULL)) STORED,
  PRIMARY KEY (id_ruta, id_cuadrillero),
  -- solo un coordinador por ruta
  UNIQUE KEY uq_ruta_coordinador (id_ruta, coordinador_unico),
  CONSTRAINT fk_rc_ruta FOREIGN KEY (id_ruta) REFERENCES ruta (id_ruta),
  CONSTRAINT fk_rc_cuadrillero FOREIGN KEY (id_cuadrillero) REFERENCES cuadrillero (id_usuario)
);

-- tabla de contenedores asignados a cada ruta
CREATE TABLE ruta_contenedor (
  id_ruta INT UNSIGNED NOT NULL,
  id_contenedor INT UNSIGNED NOT NULL,
  orden SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_ruta, id_contenedor),
  -- dos contenedores de la misma ruta no pueden compartir el mismo orden
  UNIQUE KEY uq_ruta_contenedor_orden (id_ruta, orden),
  CONSTRAINT ck_ruta_contenedor_orden CHECK (orden > 0),
  CONSTRAINT fk_rct_ruta FOREIGN KEY (id_ruta) REFERENCES ruta (id_ruta),
  CONSTRAINT fk_rct_contenedor FOREIGN KEY (id_contenedor) REFERENCES contenedor (id_contenedor)
);

-- se modifica camion con la clave a ruta
ALTER TABLE camion ADD CONSTRAINT fk_camion_ruta_ultima FOREIGN KEY (id_ruta_ultima) REFERENCES ruta (id_ruta);

-- se insertan los tipos de maquinarias
INSERT INTO tipo_maquinaria (nombre) VALUES ('Compactador'), ('Pala'), ('Excavadora'), ('Prensa enfardadora'), ('Cinta transportadora'), ('Tolvas'), ('Clasificadores'), ('Autoelevador'), ('Grúa'), ('Equipos de lavado'), ('Balanza para camiones'), ('Equipos de monitoreo de gases'), ('Equipo de mantenimiento');

-- se inserta el usuario administrador raiz
INSERT INTO usuario (nombre, email, contrasenia_hash, salt) VALUES ('Administrador Raíz', 'admin@grum.uy', '73965af70f0de2b757c61d55c599b2eafc106ce9b01ea8f31d49c9d512d7ba9e', 'fDFnt00iGArq');
-- email: admin@grum.uy
-- contraseña: admin
-- obtenemos el id que le asignó el motor al usuario creado
SET @idRaiz = LAST_INSERT_ID(); -- este debería ser ID = 1
INSERT INTO empleado (id_usuario, ci, vencimiento_carne_salud) VALUES (@idRaiz, '00000000', '2099-12-31');
INSERT INTO administrador (id_usuario, es_raiz) VALUES (@idRaiz, TRUE);
