USE grum;

-- instalaciones de prueba para la tabla del administrador; se cargan después de grum-datos-iniciales-prueba.sql, que crea la instalación 1
-- cubren los tres estados, la ocupación vacía, normal, en aviso (80%), llena y por encima del total, cada combinación de residuos y la maquinaria con 0, 1 o varias unidades
INSERT INTO instalacion (id_instalacion, tipo, nombre, latitud, longitud, capacidad_total, capacidad_ocupada, tolerancia_capacidad, razon_social, rut, estado_operativo) VALUES
  -- vacía, sin maquinaria ni datos opcionales
  (2, 'Centro de acopio', 'Centro de acopio Cerro', -34.8862000, -56.2558000, 80000, 0, 2000, NULL, NULL, 'Activa'),
  -- 45%, con una sola unidad de maquinaria
  (3, 'Centro de acopio', 'Centro de acopio Piedras Blancas', -34.8240000, -56.1430000, 120000, 54000, 5000, 'Acopio Piedras Blancas S.R.L.', '213456780011', 'Activa'),
  -- 79,99%: queda justo por debajo del aviso
  (4, 'Vertedero', 'Usina Felipe Cardoso', -34.8170000, -56.1225000, 2000000, 1599980, 50000, 'Intendencia de Montevideo', '219876540012', 'Activa'),
  -- 80% exacto: empieza el aviso
  (5, 'Centro de acopio', 'Planta de clasificación Colón', -34.8010000, -56.2240000, 60000, 48000, 3000, NULL, NULL, 'Activa'),
  -- 95%, con RUT y sin razón social
  (6, 'Centro de acopio', 'Centro de acopio Malvín Norte', -34.8770000, -56.1050000, 40000, 38000, 1000, NULL, '215551230011', 'Activa'),
  -- 100% exacto: cerrada por capacidad
  (7, 'Vertedero', 'Vertedero Usina 8', -34.7950000, -56.1620000, 900000, 900000, 30000, 'Disposición Final Usina 8 S.A.', '124563210013', 'Cerrado por capacidad'),
  -- 105%: pasó el total, dentro de la tolerancia
  (8, 'Vertedero', 'Vertedero Chacarita', -34.8445000, -56.1250000, 300000, 315000, 20000, NULL, NULL, 'Cerrado por capacidad'),
  -- fuera de servicio con 30%
  (9, 'Centro de acopio', 'Centro de acopio Paso de la Arena', -34.8410000, -56.3050000, 70000, 21000, 2000, NULL, NULL, 'Fuera de servicio'),
  -- fuera de servicio y llena: el estado elegido se mantiene aunque llegue al 100%
  (10, 'Vertedero', 'Vertedero Casavalle', -34.8380000, -56.1770000, 50000, 50000, 0, 'Servicios Ambientales Casavalle S.A.', '217778880017', 'Fuera de servicio'),
  -- nombre de 100 caracteres, el máximo permitido
  (11, 'Centro de acopio', 'Centro de acopio y clasificación de residuos reciclables del barrio de Carrasco Norte, en Montevideo', -34.8650000, -56.0600000, 150000, 15000, 4000, NULL, NULL, 'Activa'),
  -- capacidades con decimales: 83,35%, sin tolerancia
  (12, 'Centro de acopio', 'Punto de acopio Prado', -34.8580000, -56.2050000, 1500.50, 1250.75, 0, NULL, NULL, 'Activa'),
  -- capacidades grandes, con mucha maquinaria
  (13, 'Vertedero', 'Vertedero Regional Melilla', -34.7500000, -56.3200000, 750000000, 312500000, 5000000, NULL, NULL, 'Activa'),
  -- caracteres especiales en el nombre y razón social sin RUT
  (14, 'Centro de acopio', 'Acopio "El Trébol" & Cía <Centro>', -34.9050000, -56.1900000, 25000, 5000, 500, 'El Trébol & Cía', NULL, 'Activa');

-- dada de baja: no aparece en la tabla
INSERT INTO instalacion (id_instalacion, tipo, nombre, latitud, longitud, capacidad_total, capacidad_ocupada, tolerancia_capacidad, fecha_baja) VALUES
  (15, 'Centro de acopio', 'Centro de acopio Pocitos (dado de baja)', -34.9100000, -56.1500000, 30000, 0, 1000, '2026-09-01 10:00:00');

-- modificada por el administrador raíz, para el registro de cambios de su consulta
UPDATE instalacion SET fecha_modificacion = '2026-10-10 14:30:00', id_usuario_modificacion = 1 WHERE id_instalacion = 11;

-- residuos: los tres juntos se muestran como "Todo" en la tabla
INSERT INTO instalacion_tipo_residuo (id_instalacion, tipo_residuo) VALUES
  (2, 'Reciclable'),
  (3, 'Orgánico'), (3, 'Reciclable'),
  (4, 'Orgánico'), (4, 'Reciclable'), (4, 'Mezclado'),
  (5, 'Reciclable'), (5, 'Mezclado'),
  (6, 'Orgánico'),
  (7, 'Orgánico'), (7, 'Reciclable'), (7, 'Mezclado'),
  (8, 'Mezclado'),
  (9, 'Orgánico'), (9, 'Mezclado'),
  (10, 'Orgánico'), (10, 'Reciclable'), (10, 'Mezclado'),
  (11, 'Reciclable'),
  (12, 'Orgánico'), (12, 'Reciclable'),
  (13, 'Orgánico'), (13, 'Reciclable'), (13, 'Mezclado'),
  (14, 'Reciclable'),
  (15, 'Reciclable');

-- maquinaria de cada instalación, una fila por tipo del catálogo
INSERT INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria, cantidad)
  SELECT 3, id_tipo_maquinaria, IF(nombre = 'Pala', 1, 0) FROM tipo_maquinaria;
INSERT INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria, cantidad)
  SELECT 4, id_tipo_maquinaria, CASE nombre WHEN 'Compactador' THEN 3 WHEN 'Pala' THEN 2 WHEN 'Excavadora' THEN 2 WHEN 'Balanza para camiones' THEN 1 WHEN 'Equipos de monitoreo de gases' THEN 4 ELSE 0 END FROM tipo_maquinaria;
INSERT INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria, cantidad)
  SELECT 5, id_tipo_maquinaria, CASE nombre WHEN 'Prensa enfardadora' THEN 1 WHEN 'Cinta transportadora' THEN 2 WHEN 'Clasificadores' THEN 6 WHEN 'Autoelevador' THEN 1 ELSE 0 END FROM tipo_maquinaria;
INSERT INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria, cantidad)
  SELECT 7, id_tipo_maquinaria, CASE nombre WHEN 'Compactador' THEN 2 WHEN 'Excavadora' THEN 1 ELSE 0 END FROM tipo_maquinaria;
INSERT INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria, cantidad)
  SELECT 8, id_tipo_maquinaria, IF(nombre IN ('Compactador', 'Pala'), 1, 0) FROM tipo_maquinaria;
INSERT INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria, cantidad)
  SELECT 13, id_tipo_maquinaria, CASE nombre WHEN 'Compactador' THEN 25 WHEN 'Pala' THEN 20 WHEN 'Excavadora' THEN 18 WHEN 'Grúa' THEN 6 WHEN 'Balanza para camiones' THEN 4 WHEN 'Equipos de monitoreo de gases' THEN 12 WHEN 'Equipo de mantenimiento' THEN 35 ELSE 0 END FROM tipo_maquinaria;
-- el resto arranca con 0 de cada tipo, como en el alta
INSERT IGNORE INTO instalacion_maquinaria (id_instalacion, id_tipo_maquinaria)
  SELECT i.id_instalacion, t.id_tipo_maquinaria FROM instalacion i CROSS JOIN tipo_maquinaria t WHERE i.id_instalacion BETWEEN 2 AND 15;
