USE grum;

-- insert de datos
-- se inserta tres contenedores de prueba de ejemplo
INSERT INTO contenedor (id_contenedor, tipo_residuo, latitud, longitud, estado_operativo, capacidad_total, es_repuesto) VALUES (1, 'Orgánico', -34.899161, -56.132794, 'Funcional', 3200, FALSE), (2, 'Reciclable', -34.878759, -56.100628, 'Funcional', 3200, FALSE), (3, 'Mezclado', -34.898717, -56.130308, 'Mantenimiento', 3200, TRUE);

-- creamos dos camiones de ejemplo
INSERT INTO camion (matricula, capacidad_carga, capacidad_tripulacion, tipo_carga, estado) VALUES ('SIM0001', 30000, 2, 'Lateral', 'Disponible'), ('SDK1234', 25000, 3, 'Trasera', 'Mantenimiento');

-- creamos una instalación de ejemplo
INSERT INTO instalacion (id_instalacion, tipo, nombre, latitud, longitud, capacidad_total, capacidad_ocupada, tolerancia_capacidad, razon_social, rut) VALUES (1, 'Vertedero', 'Vertedero San Nicolás', -34.8205000, -56.1305000, 500000, 120000, 10000, 'Residuos de Prueba S.A.', '211234560019');
INSERT INTO instalacion_tipo_residuo (id_instalacion, tipo_residuo) VALUES (1, 'Orgánico'), (1, 'Mezclado');
-- la instalación arranca con cantidad 0 de cada maquinaria del catálogo
INSERT INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria) SELECT 1, id_tipo_maquinaria FROM tipo_maquinaria;

-- creamos una incidencia de ejemplo, reportada por el administrador raíz
INSERT INTO incidencia (id_incidencia, motivo, descripcion, id_usuario_reporta, id_contenedor) VALUES (1, 'Desborde', 'El contenedor está lleno y hay bolsas en la vereda.', 1, 1);

-- creamos a dos cuadrilleros y a un operario de ejemplo
-- contraseña de los tres: Prueba-Grum1
INSERT INTO usuario (id_usuario, nombre, email, contrasenia_hash, salt) VALUES (2, 'Amancio Ortega', 'aortega@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6'), (3, 'Bob Marley', 'bmarley@grum.uy', 'c69f7a30ad50a2656841d5f531d026036b9bd9513d2eece47f0bfa2e5febf351', 'qU5pI4ivkkyL'), (4, 'Camilo Juan Pablo', 'cjuanpablo@grum.uy', '7cf698a107eb0fe80c8e0de4c95c1adfb55e90f4226635bbfe4fe869168dcd28', '5Mi9gNljcvPl');
INSERT INTO empleado (id_usuario, ci, vencimiento_carne_salud) VALUES (2, '45123455', '2027-06-30'), (3, '39876543', '2027-06-30'), (4, '51239878', '2027-06-30');
INSERT INTO cuadrillero (id_usuario) VALUES (2), (3);
INSERT INTO operario (id_usuario, id_instalacion) VALUES (4, 1);

-- creamos una ruta de ejemplo para resolver la incidencia 1, que sale mañana a las 08:00
INSERT INTO ruta (id_ruta, tipo, tipo_residuo, fecha_hora_inicio, matricula, id_instalacion_destino, id_incidencia) VALUES (1, 'Resolución de incidencia', 'Orgánico', TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '08:00:00'), 'SIM0001', 1, 1);
INSERT INTO ruta_cuadrillero (id_ruta, id_cuadrillero, es_coordinador) VALUES (1, 2, TRUE), (1, 3, FALSE);
