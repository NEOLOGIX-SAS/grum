-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 25-07-2026 a las 02:52:45
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sigeru`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `admin`
--

CREATE TABLE `admin` (
  `cedula` varchar(15) NOT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignacion_cuadrilla`
--

CREATE TABLE `asignacion_cuadrilla` (
  `id_asignaciones` int(11) NOT NULL,
  `id_cuadrilla` int(11) NOT NULL,
  `id_ruta` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignacion_ruta`
--

CREATE TABLE `asignacion_ruta` (
  `matricula` varchar(15) NOT NULL,
  `id_ruta` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `camion`
--

CREATE TABLE `camion` (
  `matricula` varchar(15) NOT NULL,
  `marca` varchar(50) DEFAULT NULL,
  `modelo` varchar(50) DEFAULT NULL,
  `año` int(11) DEFAULT NULL,
  `nafta` decimal(5,2) DEFAULT NULL COMMENT 'Nivel de combustible',
  `carga_maxima` decimal(10,2) DEFAULT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'operativo',
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `contenedores`
--

CREATE TABLE `contenedores` (
  `id_contenedor` int(11) NOT NULL,
  `estado_operativo` varchar(20) NOT NULL,
  `estado_actividad` varchar(20) DEFAULT NULL,
  `tipo_residuo` varchar(30) NOT NULL,
  `capacidad_total` decimal(10,2) DEFAULT NULL,
  `capacidad_actual` decimal(10,2) DEFAULT NULL,
  `capacidad_alerta` decimal(10,2) DEFAULT NULL,
  `latitud` decimal(10,7) DEFAULT NULL,
  `longitud` decimal(10,7) DEFAULT NULL,
  `id_ruta` int(11) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuadrilla`
--

CREATE TABLE `cuadrilla` (
  `id_cuadrilla` int(11) NOT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `cuadrillero`
--

CREATE TABLE `cuadrillero` (
  `cedula` varchar(15) NOT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `empleados`
--

CREATE TABLE `empleados` (
  `cedula` varchar(15) NOT NULL,
  `id_usuario` int(11) NOT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `vencimiento_carne_salud` date DEFAULT NULL,
  `turno` varchar(20) DEFAULT NULL,
  `calle` varchar(150) DEFAULT NULL,
  `numero` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `incidencias`
--

CREATE TABLE `incidencias` (
  `uuid` char(36) NOT NULL,
  `motivo` varchar(50) NOT NULL,
  `tipo` varchar(50) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'abierta',
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `id_contenedor` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `instalacion_acopio_vertedero`
--

CREATE TABLE `instalacion_acopio_vertedero` (
  `rut` varchar(15) NOT NULL,
  `tipo` varchar(30) NOT NULL,
  `direccion` varchar(150) DEFAULT NULL,
  `latitud` decimal(10,7) DEFAULT NULL,
  `longitud` decimal(10,7) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modifica_contenedor`
--

CREATE TABLE `modifica_contenedor` (
  `id_modificacion` int(11) NOT NULL,
  `id_contenedor` int(11) NOT NULL,
  `cedula` varchar(15) NOT NULL,
  `fecha` datetime NOT NULL DEFAULT current_timestamp(),
  `estado` varchar(20) DEFAULT NULL,
  `latitud` decimal(10,7) DEFAULT NULL,
  `longitud` decimal(10,7) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `operario`
--

CREATE TABLE `operario` (
  `cedula` varchar(15) NOT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `operario_centro`
--

CREATE TABLE `operario_centro` (
  `cedula` varchar(15) NOT NULL,
  `rut` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rutas`
--

CREATE TABLE `rutas` (
  `id_ruta` int(11) NOT NULL,
  `horario` varchar(50) DEFAULT NULL,
  `frecuencia` varchar(50) DEFAULT NULL,
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ruta_contenedor`
--

CREATE TABLE `ruta_contenedor` (
  `id_ruta_contenedor` int(11) NOT NULL,
  `orden` int(11) NOT NULL,
  `id_ruta` int(11) NOT NULL,
  `id_contenedor` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ruta_contenedor_centro`
--

CREATE TABLE `ruta_contenedor_centro` (
  `id_ruta_contenedor_centro` int(11) NOT NULL,
  `camion_pesaje` decimal(10,2) DEFAULT NULL,
  `hora_llegada` datetime DEFAULT NULL,
  `id_ruta` int(11) NOT NULL,
  `matricula` varchar(15) NOT NULL,
  `rut` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `id_usuario` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `apellido` varchar(150) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `direccion` varchar(150) DEFAULT NULL,
  `email` varchar(150) NOT NULL,
  `contraseña_hash` varchar(255) NOT NULL,
  `salt` varchar(255) NOT NULL,
  `numero_telefono` varchar(20) DEFAULT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'activo',
  `fecha_creacion` datetime NOT NULL DEFAULT current_timestamp(),
  `tiempo_ultima_conexion` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `vecino`
--

CREATE TABLE `vecino` (
  `id_vecino` int(11) NOT NULL,
  `id_usuario` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`cedula`);

--
-- Indices de la tabla `asignacion_cuadrilla`
--
ALTER TABLE `asignacion_cuadrilla`
  ADD PRIMARY KEY (`id_asignaciones`),
  ADD KEY `fk_ac_cuadrilla` (`id_cuadrilla`),
  ADD KEY `fk_ac_ruta` (`id_ruta`);

--
-- Indices de la tabla `asignacion_ruta`
--
ALTER TABLE `asignacion_ruta`
  ADD PRIMARY KEY (`matricula`,`id_ruta`),
  ADD KEY `fk_ar_ruta` (`id_ruta`);

--
-- Indices de la tabla `camion`
--
ALTER TABLE `camion`
  ADD PRIMARY KEY (`matricula`);

--
-- Indices de la tabla `contenedores`
--
ALTER TABLE `contenedores`
  ADD PRIMARY KEY (`id_contenedor`),
  ADD KEY `fk_contenedores_ruta` (`id_ruta`);

--
-- Indices de la tabla `cuadrilla`
--
ALTER TABLE `cuadrilla`
  ADD PRIMARY KEY (`id_cuadrilla`);

--
-- Indices de la tabla `cuadrillero`
--
ALTER TABLE `cuadrillero`
  ADD PRIMARY KEY (`cedula`);

--
-- Indices de la tabla `empleados`
--
ALTER TABLE `empleados`
  ADD PRIMARY KEY (`cedula`),
  ADD KEY `fk_empleados_usuario` (`id_usuario`);

--
-- Indices de la tabla `incidencias`
--
ALTER TABLE `incidencias`
  ADD PRIMARY KEY (`uuid`),
  ADD KEY `fk_incidencias_contenedor` (`id_contenedor`),
  ADD KEY `fk_incidencias_usuario` (`id_usuario`);

--
-- Indices de la tabla `instalacion_acopio_vertedero`
--
ALTER TABLE `instalacion_acopio_vertedero`
  ADD PRIMARY KEY (`rut`);

--
-- Indices de la tabla `modifica_contenedor`
--
ALTER TABLE `modifica_contenedor`
  ADD PRIMARY KEY (`id_modificacion`),
  ADD KEY `fk_mc_contenedor` (`id_contenedor`),
  ADD KEY `fk_mc_empleado` (`cedula`);

--
-- Indices de la tabla `operario`
--
ALTER TABLE `operario`
  ADD PRIMARY KEY (`cedula`);

--
-- Indices de la tabla `operario_centro`
--
ALTER TABLE `operario_centro`
  ADD PRIMARY KEY (`cedula`),
  ADD KEY `fk_oc_instalacion` (`rut`);

--
-- Indices de la tabla `rutas`
--
ALTER TABLE `rutas`
  ADD PRIMARY KEY (`id_ruta`);

--
-- Indices de la tabla `ruta_contenedor`
--
ALTER TABLE `ruta_contenedor`
  ADD PRIMARY KEY (`id_ruta_contenedor`),
  ADD KEY `fk_rc_ruta` (`id_ruta`),
  ADD KEY `fk_rc_contenedor` (`id_contenedor`);

--
-- Indices de la tabla `ruta_contenedor_centro`
--
ALTER TABLE `ruta_contenedor_centro`
  ADD PRIMARY KEY (`id_ruta_contenedor_centro`),
  ADD KEY `fk_rcc_ruta` (`id_ruta`),
  ADD KEY `fk_rcc_camion` (`matricula`),
  ADD KEY `fk_rcc_instalacion` (`rut`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indices de la tabla `vecino`
--
ALTER TABLE `vecino`
  ADD PRIMARY KEY (`id_vecino`),
  ADD KEY `fk_vecino_usuario` (`id_usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `asignacion_cuadrilla`
--
ALTER TABLE `asignacion_cuadrilla`
  MODIFY `id_asignaciones` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `contenedores`
--
ALTER TABLE `contenedores`
  MODIFY `id_contenedor` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `cuadrilla`
--
ALTER TABLE `cuadrilla`
  MODIFY `id_cuadrilla` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `modifica_contenedor`
--
ALTER TABLE `modifica_contenedor`
  MODIFY `id_modificacion` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `rutas`
--
ALTER TABLE `rutas`
  MODIFY `id_ruta` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ruta_contenedor`
--
ALTER TABLE `ruta_contenedor`
  MODIFY `id_ruta_contenedor` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `ruta_contenedor_centro`
--
ALTER TABLE `ruta_contenedor_centro`
  MODIFY `id_ruta_contenedor_centro` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `usuario`
--
ALTER TABLE `usuario`
  MODIFY `id_usuario` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `vecino`
--
ALTER TABLE `vecino`
  MODIFY `id_vecino` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `fk_admin_empleado` FOREIGN KEY (`cedula`) REFERENCES `empleados` (`cedula`) ON DELETE CASCADE;

--
-- Filtros para la tabla `asignacion_cuadrilla`
--
ALTER TABLE `asignacion_cuadrilla`
  ADD CONSTRAINT `fk_ac_cuadrilla` FOREIGN KEY (`id_cuadrilla`) REFERENCES `cuadrilla` (`id_cuadrilla`),
  ADD CONSTRAINT `fk_ac_ruta` FOREIGN KEY (`id_ruta`) REFERENCES `rutas` (`id_ruta`);

--
-- Filtros para la tabla `asignacion_ruta`
--
ALTER TABLE `asignacion_ruta`
  ADD CONSTRAINT `fk_ar_camion` FOREIGN KEY (`matricula`) REFERENCES `camion` (`matricula`),
  ADD CONSTRAINT `fk_ar_ruta` FOREIGN KEY (`id_ruta`) REFERENCES `rutas` (`id_ruta`);

--
-- Filtros para la tabla `contenedores`
--
ALTER TABLE `contenedores`
  ADD CONSTRAINT `fk_contenedores_ruta` FOREIGN KEY (`id_ruta`) REFERENCES `rutas` (`id_ruta`) ON DELETE SET NULL;

--
-- Filtros para la tabla `cuadrillero`
--
ALTER TABLE `cuadrillero`
  ADD CONSTRAINT `fk_cuadrillero_empleado` FOREIGN KEY (`cedula`) REFERENCES `empleados` (`cedula`) ON DELETE CASCADE;

--
-- Filtros para la tabla `empleados`
--
ALTER TABLE `empleados`
  ADD CONSTRAINT `fk_empleados_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;

--
-- Filtros para la tabla `incidencias`
--
ALTER TABLE `incidencias`
  ADD CONSTRAINT `fk_incidencias_contenedor` FOREIGN KEY (`id_contenedor`) REFERENCES `contenedores` (`id_contenedor`),
  ADD CONSTRAINT `fk_incidencias_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`);

--
-- Filtros para la tabla `modifica_contenedor`
--
ALTER TABLE `modifica_contenedor`
  ADD CONSTRAINT `fk_mc_contenedor` FOREIGN KEY (`id_contenedor`) REFERENCES `contenedores` (`id_contenedor`),
  ADD CONSTRAINT `fk_mc_empleado` FOREIGN KEY (`cedula`) REFERENCES `empleados` (`cedula`);

--
-- Filtros para la tabla `operario`
--
ALTER TABLE `operario`
  ADD CONSTRAINT `fk_operario_empleado` FOREIGN KEY (`cedula`) REFERENCES `empleados` (`cedula`) ON DELETE CASCADE;

--
-- Filtros para la tabla `operario_centro`
--
ALTER TABLE `operario_centro`
  ADD CONSTRAINT `fk_oc_instalacion` FOREIGN KEY (`rut`) REFERENCES `instalacion_acopio_vertedero` (`rut`),
  ADD CONSTRAINT `fk_oc_operario` FOREIGN KEY (`cedula`) REFERENCES `operario` (`cedula`);

--
-- Filtros para la tabla `ruta_contenedor`
--
ALTER TABLE `ruta_contenedor`
  ADD CONSTRAINT `fk_rc_contenedor` FOREIGN KEY (`id_contenedor`) REFERENCES `contenedores` (`id_contenedor`),
  ADD CONSTRAINT `fk_rc_ruta` FOREIGN KEY (`id_ruta`) REFERENCES `rutas` (`id_ruta`);

--
-- Filtros para la tabla `ruta_contenedor_centro`
--
ALTER TABLE `ruta_contenedor_centro`
  ADD CONSTRAINT `fk_rcc_camion` FOREIGN KEY (`matricula`) REFERENCES `camion` (`matricula`),
  ADD CONSTRAINT `fk_rcc_instalacion` FOREIGN KEY (`rut`) REFERENCES `instalacion_acopio_vertedero` (`rut`),
  ADD CONSTRAINT `fk_rcc_ruta` FOREIGN KEY (`id_ruta`) REFERENCES `rutas` (`id_ruta`);

--
-- Filtros para la tabla `vecino`
--
ALTER TABLE `vecino`
  ADD CONSTRAINT `fk_vecino_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`id_usuario`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
