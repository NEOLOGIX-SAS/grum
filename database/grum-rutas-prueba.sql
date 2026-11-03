USE grum;

-- rutas de prueba; se cargan después de grum-usuarios-prueba.sql (ruta 1), grum-250-usuarios-prueba.sql, grum-instalaciones-prueba.sql y grum-contenedores-prueba.sql
-- cubren los dos tipos, los tres estados, las frecuencias, las atrasadas, los destinos que no están activos y las paradas en orden de visita
-- cada ruta programada o en curso tiene su propio camión y su propia cuadrilla; los empleados de grum-250-usuarios-prueba.sql se buscan por email porque su ID lo asigna la base
-- las fechas son relativas al momento de la carga, redondeadas al minuto
SET @ahora = DATE_FORMAT(NOW(), '%Y-%m-%d %H:%i:00');

-- cuadrilleros nuevos, con la misma clave que los demás: Prueba-Grum1
INSERT INTO usuario (nombre, email, contrasenia_hash, salt, fecha_creacion) VALUES
  ('Martín Cabrera', 'mcabrera@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-02-10 09:00:00'),
  ('Florencia Olivera', 'folivera@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-02-10 09:05:00'),
  ('Gonzalo Benítez', 'gbenitez@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-02-11 10:00:00'),
  ('Valentina Sosa', 'vsosa@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-02-11 10:30:00'),
  ('Joaquín Ferreira', 'jferreira@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-03-02 08:15:00'),
  ('Camila Rodríguez', 'crodriguez@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-03-02 08:20:00'),
  ('Santiago Correa', 'scorrea@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-03-15 14:00:00'),
  ('Paula Fernández', 'pfernandez@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-03-15 14:10:00'),
  ('Nicolás Cardozo', 'ncardozo@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-04-01 09:00:00'),
  ('Lucía Martínez', 'lmartinez@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-04-01 09:30:00'),
  ('Federico Silveira', 'fsilveira@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-04-20 11:00:00'),
  ('Carolina Moreira', 'cmoreira@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-04-20 11:20:00'),
  ('Bruno Pintos', 'bpintos@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-05-05 08:00:00'),
  ('Andrés Rivero', 'arivero@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-05-05 08:40:00'),
  ('Daniela Acuña', 'dacuna@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-05-18 13:00:00'),
  -- estos cuatro no están en ninguna ruta activa: quedan libres para el alta de una ruta
  ('Pablo Bentancur', 'pbentancur@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-06-01 09:00:00'),
  ('Sabrina Quintana', 'squintana@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-06-01 09:10:00'),
  ('Diego Barrios', 'dbarrios@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-06-12 15:00:00'),
  ('Ana Laura Pereyra', 'apereyra@grum.uy', '1231b8e0e2ef817975af3e04b71cbdcd0baa77d251548e89cb957a645535c2e2', 'eR3XRLKO4wO6', '2026-06-12 15:30:00');
INSERT INTO empleado (id_usuario, ci, vencimiento_carne_salud)
  SELECT u.id_usuario, e.ci, '2027-12-31'
  FROM (
    SELECT 'mcabrera@grum.uy' AS email, '66801430' AS ci
    UNION ALL SELECT 'folivera@grum.uy', '13628396'
    UNION ALL SELECT 'gbenitez@grum.uy', '53659868'
    UNION ALL SELECT 'vsosa@grum.uy', '20124088'
    UNION ALL SELECT 'jferreira@grum.uy', '52907036'
    UNION ALL SELECT 'crodriguez@grum.uy', '26735049'
    UNION ALL SELECT 'scorrea@grum.uy', '43012084'
    UNION ALL SELECT 'pfernandez@grum.uy', '39122639'
    UNION ALL SELECT 'ncardozo@grum.uy', '54392425'
    UNION ALL SELECT 'lmartinez@grum.uy', '34273691'
    UNION ALL SELECT 'fsilveira@grum.uy', '59048702'
    UNION ALL SELECT 'cmoreira@grum.uy', '22436930'
    UNION ALL SELECT 'bpintos@grum.uy', '59912183'
    UNION ALL SELECT 'arivero@grum.uy', '31900859'
    UNION ALL SELECT 'dacuna@grum.uy', '19031834'
    UNION ALL SELECT 'pbentancur@grum.uy', '31847051'
    UNION ALL SELECT 'squintana@grum.uy', '44549866'
    UNION ALL SELECT 'dbarrios@grum.uy', '37461534'
    UNION ALL SELECT 'apereyra@grum.uy', '32473994'
  ) e
  JOIN usuario u USING (email);
INSERT INTO cuadrillero (id_usuario, fecha_alta)
  SELECT id_usuario, fecha_creacion FROM usuario WHERE email IN ('mcabrera@grum.uy', 'folivera@grum.uy', 'gbenitez@grum.uy', 'vsosa@grum.uy', 'jferreira@grum.uy',
    'crodriguez@grum.uy', 'scorrea@grum.uy', 'pfernandez@grum.uy', 'ncardozo@grum.uy', 'lmartinez@grum.uy', 'fsilveira@grum.uy', 'cmoreira@grum.uy', 'bpintos@grum.uy',
    'arivero@grum.uy', 'dacuna@grum.uy', 'pbentancur@grum.uy', 'squintana@grum.uy', 'dbarrios@grum.uy', 'apereyra@grum.uy');

-- camiones: uno por ruta activa, dos libres para el alta de una ruta y uno dado de baja; la última ruta se enlaza al final, cuando las rutas ya existen
INSERT INTO camion (matricula, capacidad_carga, capacidad_tripulacion, tipo_carga, capacidad_combustible, marca, modelo, anio, estado, fecha_alta) VALUES
  ('SIM0101', 28000, 2, 'Lateral', 250, 'Mercedes-Benz', 'Atego 1726', 2019, 'Disponible', '2025-11-03 10:00:00'),
  ('SIM0102', 18000, 3, 'Trasera', 200, 'Volvo', 'FL 280', 2021, 'Disponible', '2025-11-03 10:15:00'),
  ('SIM0103', 30000, 4, 'Lateral', 300, 'Scania', 'P 320', 2022, 'En circulación', '2025-12-01 09:00:00'),
  ('SIM0104', 22000, 2, 'Frontal', 220, 'Iveco', 'Tector', 2017, 'No disponible', '2025-12-01 09:30:00'),
  ('SIM0105', 16000, 3, 'Trasera', 180, 'Volkswagen', 'Constellation 17.280', 2018, 'Disponible', '2026-01-15 11:00:00'),
  -- sin los datos opcionales
  ('SIM0106', 26000, 2, 'Lateral', NULL, NULL, NULL, NULL, 'Disponible', '2026-01-15 11:20:00'),
  ('SIM0107', 24000, 2, 'Frontal', 240, 'Mercedes-Benz', 'Axor', 2015, 'Disponible', '2026-02-02 08:00:00'),
  ('SIM0108', 14000, 4, 'Trasera', 160, 'Ford', 'Cargo 1723', 2016, 'Disponible', '2026-02-02 08:30:00'),
  ('SIM0109', 27000, 3, 'Lateral', 260, 'Volvo', 'FE', 2023, 'En circulación', '2026-03-10 10:00:00'),
  ('SIM0110', 15000, 2, 'Trasera', 170, 'Iveco', 'Eurocargo', 2020, 'Disponible', '2026-03-10 10:30:00'),
  ('SIM0111', 29000, 3, 'Lateral', 280, 'Scania', 'G 410', 2024, 'Disponible', '2026-05-20 09:00:00'),
  ('SIM0112', 20000, 2, 'Frontal', 210, 'Mercedes-Benz', 'Atego 1419', 2020, 'Disponible', '2026-05-20 09:20:00'),
  ('SIM0113', 19000, 2, 'Trasera', 190, 'Ford', 'Cargo 1517', 2009, 'Dado de baja', '2024-08-01 08:00:00');

-- incidencias de las rutas de resolución y tres abiertas sin ruta, una por residuo, para el alta
INSERT INTO incidencia (id_incidencia, motivo, descripcion, estado, fecha_hora_creacion, fecha_hora_resolucion, id_usuario_reporta, id_contenedor, fecha_modificacion, id_usuario_modificacion) VALUES
  (2, 'Desborde', 'Hay bolsas apiladas alrededor del contenedor desde el fin de semana.', 'Abierta', @ahora - INTERVAL 1 DAY, NULL,
    (SELECT id_usuario FROM usuario WHERE email = 'agustina.mendez@example.com'), 125, NULL, NULL),
  (3, 'Rotura', 'La tapa está partida y no cierra.', 'En curso', @ahora - INTERVAL 2 DAY, NULL,
    (SELECT id_usuario FROM usuario WHERE email = 'victoria.nunez@example.com'), 70, @ahora - INTERVAL 45 MINUTE, (SELECT id_usuario FROM usuario WHERE email = 'rpereira@grum.uy')),
  (4, 'Basura fuera de lugar', 'Tiraron escombros al lado del contenedor.', 'Resuelta', TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '18:20:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '10:30:00'),
    (SELECT id_usuario FROM usuario WHERE email = 'lorena.romero@example.com'), 130, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '10:30:00'), (SELECT id_usuario FROM usuario WHERE email = 'scorrea@grum.uy')),
  (5, 'Rotura', 'Se rompió una rueda y el contenedor quedó inclinado.', 'Abierta', @ahora - INTERVAL 5 HOUR, NULL,
    (SELECT id_usuario FROM usuario WHERE email = 'natalia.suarez@example.com'), 20, NULL, NULL),
  (6, 'Vandalizado', 'El contenedor está todo pintado y con la palanca arrancada.', 'Abierta', @ahora - INTERVAL 3 DAY, NULL,
    (SELECT id_usuario FROM usuario WHERE email = 'agustina.mendez@example.com'), 90, NULL, NULL),
  (7, 'Otro', 'El contenedor quedó en medio de la calle y molesta el tránsito.', 'Abierta', @ahora - INTERVAL 10 HOUR, NULL,
    (SELECT id_usuario FROM usuario WHERE email = 'victoria.nunez@example.com'), 133, NULL, NULL);

-- recién creadas, el último cambio queda a nombre del administrador que las creó; al iniciar, del coordinador; al finalizar, del operario
INSERT INTO ruta (id_ruta, tipo, tipo_residuo, fecha_hora_inicio, fecha_creacion, iniciada, ultima_finalizacion, matricula, id_instalacion_destino, id_incidencia, id_operario_finaliza, fecha_modificacion, id_usuario_modificacion) VALUES
  -- programada para mañana
  (2, 'Recolección', 'Orgánico', TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '07:00:00'), @ahora - INTERVAL 2 DAY, FALSE, NULL, 'SIM0101', 6, NULL, NULL, NULL, 1),
  -- con frecuencia (lunes, miércoles y viernes) y todavía sin salir: arranca el próximo lunes
  (3, 'Recolección', 'Reciclable', TIMESTAMP(CURDATE() + INTERVAL 7 - WEEKDAY(CURDATE()) DAY, '06:00:00'), @ahora - INTERVAL 5 DAY, FALSE, NULL, 'SIM0102', 2, NULL, NULL, NULL, 1),
  -- en curso desde hace una hora, con la cuadrilla completa (4) y todos los orgánicos
  (4, 'Recolección', 'Orgánico', @ahora - INTERVAL 1 HOUR, @ahora - INTERVAL 3 DAY, TRUE, NULL, 'SIM0103', 4, NULL, NULL,
    @ahora - INTERVAL 65 MINUTE, (SELECT id_usuario FROM usuario WHERE email = 'ccastro@grum.uy')),
  -- con frecuencia todos los días: terminó hace una hora y vuelve a salir mañana; el coordinador todavía no liberó el camión
  (5, 'Recolección', 'Orgánico', TIMESTAMP(DATE(@ahora - INTERVAL 7 DAY), TIME(@ahora - INTERVAL 2 HOUR)), @ahora - INTERVAL 8 DAY, FALSE, @ahora - INTERVAL 1 HOUR, 'SIM0104', 1, NULL, 4,
    @ahora - INTERVAL 1 HOUR, 4),
  -- con frecuencia (martes, jueves y sábado): arrancó el martes de hace tres semanas, terminó el martes de hace dos y no volvió a salir, así que está atrasada
  (6, 'Recolección', 'Orgánico', TIMESTAMP(CURDATE() - INTERVAL WEEKDAY(CURDATE()) + 20 DAY, '06:00:00'), @ahora - INTERVAL 30 DAY, FALSE,
    TIMESTAMP(CURDATE() - INTERVAL WEEKDAY(CURDATE()) + 13 DAY, '09:30:00'), 'SIM0105', 1, NULL, (SELECT id_usuario FROM usuario WHERE email = 'vpereira@grum.uy'),
    TIMESTAMP(CURDATE() - INTERVAL WEEKDAY(CURDATE()) + 13 DAY, '09:30:00'), (SELECT id_usuario FROM usuario WHERE email = 'vpereira@grum.uy')),
  -- sin frecuencia y atrasada: debía salir hace tres horas
  (7, 'Recolección', 'Reciclable', @ahora - INTERVAL 3 HOUR, @ahora - INTERVAL 4 DAY, FALSE, NULL, 'SIM0106', 3, NULL, NULL, NULL, 1),
  -- el destino se cerró por capacidad después de crearla; un administrador la modificó ayer
  (8, 'Recolección', 'Orgánico', TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '07:30:00'), @ahora - INTERVAL 6 DAY, FALSE, NULL, 'SIM0107', 7, NULL, NULL,
    @ahora - INTERVAL 1 DAY, (SELECT id_usuario FROM usuario WHERE email = 'hrocha@grum.uy')),
  -- el destino está fuera de servicio
  (9, 'Recolección', 'Reciclable', TIMESTAMP(CURDATE() + INTERVAL 4 DAY, '08:00:00'), @ahora - INTERVAL 2 DAY, FALSE, NULL, 'SIM0108', 10, NULL, NULL, NULL, 1),
  -- resolución programada; el camión pasó a mantenimiento después de asignarse
  (10, 'Resolución de incidencia', 'Mezclado', TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '10:00:00'), @ahora - INTERVAL 20 HOUR, FALSE, NULL, 'SDK1234', 5, 2, NULL, NULL, 1),
  -- resolución en curso, con un destino de nombre largo
  (11, 'Resolución de incidencia', 'Reciclable', @ahora - INTERVAL 40 MINUTE, @ahora - INTERVAL 1 DAY, TRUE, NULL, 'SIM0109', 11, 3, NULL,
    @ahora - INTERVAL 45 MINUTE, (SELECT id_usuario FROM usuario WHERE email = 'rpereira@grum.uy')),
  -- sale en 5 minutos: al cargar los datos ya se puede iniciar (10 minutos de preparación); pasada su hora queda atrasada
  (12, 'Recolección', 'Reciclable', @ahora + INTERVAL 5 MINUTE, @ahora - INTERVAL 1 DAY, FALSE, NULL, 'SIM0110', 14, NULL, NULL, NULL, 1),
  -- finalizada hace tres días, sin frecuencia
  (13, 'Recolección', 'Orgánico', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '07:00:00'), @ahora - INTERVAL 5 DAY, FALSE, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:40:00'), 'SIM0101', 1, NULL, 4,
    TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:40:00'), 4),
  -- resolución finalizada, con la incidencia resuelta
  (14, 'Resolución de incidencia', 'Mezclado', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '19:00:00'), FALSE, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '11:15:00'), 'SIM0102', 1, 4,
    (SELECT id_usuario FROM usuario WHERE email = 'rnunez@grum.uy'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '11:15:00'), (SELECT id_usuario FROM usuario WHERE email = 'rnunez@grum.uy')),
  -- finalizada hace un mes
  (15, 'Recolección', 'Orgánico', TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '06:00:00'), TIMESTAMP(CURDATE() - INTERVAL 32 DAY, '16:00:00'), FALSE, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '13:00:00'), 'SIM0106', 1, NULL,
    (SELECT id_usuario FROM usuario WHERE email = 'lviera@grum.uy'), TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '13:00:00'), (SELECT id_usuario FROM usuario WHERE email = 'lviera@grum.uy'));

-- las rutas que se cargan en curso arrancaron a su hora de inicio y van por la primera parada
UPDATE ruta SET ultimo_inicio = fecha_hora_inicio, parada_actual = 1 WHERE iniciada;

INSERT INTO ruta_dia (id_ruta, dia_semana) VALUES
  (3, 'Lunes'), (3, 'Miércoles'), (3, 'Viernes'),
  (5, 'Lunes'), (5, 'Martes'), (5, 'Miércoles'), (5, 'Jueves'), (5, 'Viernes'), (5, 'Sábado'), (5, 'Domingo'),
  (6, 'Martes'), (6, 'Jueves'), (6, 'Sábado');

-- cuadrillas de 2 a 4 con su coordinador; las de las rutas en curso son los cuadrilleros que grum-250-usuarios-prueba.sql deja trabajando
INSERT INTO ruta_cuadrillero (id_ruta, id_cuadrillero, es_coordinador)
  SELECT r.id_ruta, u.id_usuario, u.email = r.coordinador
  FROM (
    SELECT 2 AS id_ruta, 'mrodriguez@grum.uy' AS coordinador, 'mrodriguez@grum.uy,eumpierrez@grum.uy' AS cuadrilla
    UNION ALL SELECT 3, 'mcabrera@grum.uy', 'mcabrera@grum.uy,folivera@grum.uy,gbenitez@grum.uy'
    UNION ALL SELECT 4, 'ccastro@grum.uy', 'ccastro@grum.uy,jviera@grum.uy,lgomez@grum.uy,rsilva@grum.uy'
    UNION ALL SELECT 5, 'vsosa@grum.uy', 'vsosa@grum.uy,jferreira@grum.uy'
    UNION ALL SELECT 6, 'crodriguez@grum.uy', 'crodriguez@grum.uy,scorrea@grum.uy'
    UNION ALL SELECT 7, 'pfernandez@grum.uy', 'pfernandez@grum.uy,ncardozo@grum.uy'
    UNION ALL SELECT 8, 'lmartinez@grum.uy', 'lmartinez@grum.uy,fsilveira@grum.uy'
    UNION ALL SELECT 9, 'cmoreira@grum.uy', 'cmoreira@grum.uy,bpintos@grum.uy'
    UNION ALL SELECT 10, 'arivero@grum.uy', 'arivero@grum.uy,dacuna@grum.uy'
    UNION ALL SELECT 11, 'rpereira@grum.uy', 'rpereira@grum.uy,mgomez@grum.uy'
    UNION ALL SELECT 12, 'ralvarez@grum.uy', 'ralvarez@grum.uy,hlarrosa@grum.uy'
    UNION ALL SELECT 13, 'mrodriguez@grum.uy', 'mrodriguez@grum.uy,eumpierrez@grum.uy'
    UNION ALL SELECT 14, 'scorrea@grum.uy', 'scorrea@grum.uy,crodriguez@grum.uy,gbenitez@grum.uy'
    UNION ALL SELECT 15, 'ralvarez@grum.uy', 'ralvarez@grum.uy,hlarrosa@grum.uy'
  ) r
  JOIN usuario u ON FIND_IN_SET(u.email, r.cuadrilla);

-- paradas de las rutas de recolección: los contenedores funcionales en la calle de su residuo, en el orden en que los recorre una vuelta alrededor del centro de Montevideo (en sentido antihorario con ASC, horario con DESC)
-- hay 61 orgánicos y 60 reciclables: la vuelta se corta en 60, menos en la ruta en curso, que lleva los 61
INSERT INTO ruta_contenedor (id_ruta, id_contenedor, orden)
  SELECT id_ruta, id_contenedor, orden FROM (
  SELECT r.id_ruta, c.id_contenedor, ROW_NUMBER() OVER (PARTITION BY r.id_ruta ORDER BY r.sentido * ATAN2(c.latitud + 34.86, c.longitud + 56.17)) AS orden
  FROM (
    SELECT 2 AS id_ruta, 'Orgánico' AS tipo, 1 AS sentido
    UNION ALL SELECT 3, 'Reciclable', 1
    UNION ALL SELECT 4, 'Orgánico', -1
    UNION ALL SELECT 5, 'Orgánico', -1
    UNION ALL SELECT 6, 'Orgánico', 1
    UNION ALL SELECT 7, 'Reciclable', -1
    UNION ALL SELECT 8, 'Orgánico', 1
    UNION ALL SELECT 9, 'Reciclable', 1
    UNION ALL SELECT 12, 'Reciclable', -1
    UNION ALL SELECT 13, 'Orgánico', 1
    UNION ALL SELECT 15, 'Orgánico', -1
  ) r
  JOIN contenedor c ON c.tipo_residuo = r.tipo AND c.estado_operativo = 'Funcional' AND NOT c.es_repuesto
  ) paradas
  WHERE orden <= 60 OR id_ruta = 4;

-- última ruta de cada camión que ya salió
UPDATE camion SET id_ruta_ultima = CASE matricula
    WHEN 'SIM0101' THEN 13 WHEN 'SIM0102' THEN 14 WHEN 'SIM0103' THEN 4 WHEN 'SIM0104' THEN 5
    WHEN 'SIM0105' THEN 6 WHEN 'SIM0106' THEN 15 WHEN 'SIM0109' THEN 11 END
  WHERE matricula IN ('SIM0101', 'SIM0102', 'SIM0103', 'SIM0104', 'SIM0105', 'SIM0106', 'SIM0109');
