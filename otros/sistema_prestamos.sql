-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost
-- Tiempo de generación: 03-12-2026 a las 22:02:53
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
-- Base de datos: `sistema_prestamos`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ambientes`
--

CREATE TABLE `ambientes` (
  `id_ambiente` int(11) NOT NULL,
  `nombre_ambiente` varchar(100) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `ambientes`
--

INSERT INTO `ambientes` (`id_ambiente`, `nombre_ambiente`, `descripcion`) VALUES
(1, 'Ambiente 4101', NULL),
(2, 'Ambiente 4102', NULL),
(3, 'Ambiente 4103', NULL),
(4, 'Ambiente 4104', NULL),
(5, 'Ambiente 4105', NULL),
(6, 'Ambiente 4106', NULL),
(7, 'Ambiente 4107', NULL),
(8, 'Ambiente 4108', NULL),
(9, 'Ambiente 4109', NULL),
(10, 'Ambiente 4110', NULL),
(11, 'Ambiente 4111', NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `devoluciones`
--

CREATE TABLE `devoluciones` (
  `id_devolucion` int(11) NOT NULL,
  `id_prestamo` int(11) NOT NULL,
  `fecha_hora_recepcion` datetime NOT NULL,
  `condiciones_entrega` varchar(50) DEFAULT NULL,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `equipos`
--

CREATE TABLE `equipos` (
  `Serial_pc` varchar(100) NOT NULL,
  `Tipo_pc` int(11) NOT NULL,
  `Model_pc` int(11) NOT NULL,
  `Id_ambiente` int(11) DEFAULT NULL,
  `codigo_inventario` varchar(30) NOT NULL,
  `Estado_pc` enum('Disponible','Prestado','Mantenimiento') NOT NULL DEFAULT 'Disponible',
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `formacion`
--

CREATE TABLE `formacion` (
  `Ficha_forma` int(11) NOT NULL,
  `Nom_forma` varchar(150) NOT NULL,
  `Nivel_forma` varchar(50) NOT NULL DEFAULT '',
  `Id_jornada_forma` int(11) DEFAULT NULL,
  `Id_ambiente` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `formacion`
--

INSERT INTO `formacion` (`Ficha_forma`, `Nom_forma`, `Nivel_forma`, `Id_jornada_forma`, `Id_ambiente`) VALUES
(3311947, 'Análisis y Desarrollo de Software', 'Tecnólogo', 1, 1),
(3311948, 'Análisis y Desarrollo de Software', 'Tecnólogo', 2, 2),
(3311949, 'Desarrollo de Multimedia y Web', 'Tecnólogo', 3, 3),
(3311950, 'Desarrollo de Multimedia y Web', 'Tecnólogo', 1, 4),
(3311951, 'Animación 3D', 'Tecnólogo', 2, 5),
(3311952, 'Animación 3D', 'Tecnólogo', 3, 6),
(3311953, 'Desarrollo de Videojuegos y Entornos Interactivos', 'Tecnólogo', 1, 7),
(3311954, 'Desarrollo de Videojuegos y Entornos Interactivos', 'Tecnólogo', 2, 8),
(3311955, 'Programación de Software', 'Técnico', 3, 9),
(3311956, 'Programación de Software', 'Técnico', 1, 10);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `jornada`
--

CREATE TABLE `jornada` (
  `Id_jornada` int(11) NOT NULL,
  `Nom_jornada` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `jornada`
--

INSERT INTO `jornada` (`Id_jornada`, `Nom_jornada`) VALUES
(1, 'Mañana'),
(3, 'Noche'),
(2, 'Tarde');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `marcas`
--

CREATE TABLE `marcas` (
  `id_marca` int(11) NOT NULL,
  `nombre_marca` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `marcas`
--

INSERT INTO `marcas` (`id_marca`, `nombre_marca`) VALUES
(5, 'Acer'),
(4, 'Asus'),
(7, 'BenQ'),
(3, 'Dell'),
(6, 'Epson'),
(2, 'HP'),
(1, 'Lenovo'),
(10, 'Optoma'),
(9, 'Sony'),
(8, 'ViewSonic');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modelos`
--

CREATE TABLE `modelos` (
  `id_modelo` int(11) NOT NULL,
  `id_marca` int(11) NOT NULL,
  `nombre_modelo` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `modelos`
--

INSERT INTO `modelos` (`id_modelo`, `id_marca`, `nombre_modelo`) VALUES
(1, 1, 'ThinkPad E14 Gen 5'),
(2, 2, 'ProBook 450 G10'),
(3, 3, 'Latitude 3440'),
(4, 4, 'ExpertBook B1'),
(5, 5, 'TravelMate P2'),
(6, 6, 'PowerLite X49'),
(7, 7, 'MX560'),
(8, 8, 'PA503S'),
(9, 9, 'VPL-EX455'),
(10, 10, 'HD146X');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `multas`
--

CREATE TABLE `multas` (
  `id_multa` int(11) NOT NULL,
  `id_prestamo` int(11) NOT NULL,
  `id_tarifa` int(11) NOT NULL,
  `horas_retraso` decimal(10,2) DEFAULT NULL,
  `valor_total` decimal(10,2) DEFAULT NULL,
  `fecha_registro` datetime DEFAULT NULL,
  `estado` varchar(20) DEFAULT 'Pendiente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `prestamos`
--

CREATE TABLE `prestamos` (
  `id_prestamo` int(11) NOT NULL,
  `documento_aprendiz` varchar(20) NOT NULL,
  `documento_encargado` varchar(20) NOT NULL,
  `serial` varchar(100) NOT NULL,
  `fecha_hora_entrega` datetime NOT NULL,
  `fecha_hora_devolucion_prevista` datetime NOT NULL,
  `estado` varchar(20) NOT NULL DEFAULT 'Vigente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--

CREATE TABLE `roles` (
  `id_rol` int(11) NOT NULL,
  `nombre_rol` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `roles`
--

INSERT INTO `roles` (`id_rol`, `nombre_rol`) VALUES
(2, 'Aprendiz'),
(1, 'Instructor');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tarifa`
--

CREATE TABLE `tarifa` (
  `id_tarifa` int(11) NOT NULL,
  `valor_hora_ordinaria` decimal(10,2) NOT NULL,
  `valor_hora_fin_semana` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tarifa`
--

INSERT INTO `tarifa` (`id_tarifa`, `valor_hora_ordinaria`, `valor_hora_fin_semana`) VALUES
(1, 1000.00, 500.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_equipos`
--

CREATE TABLE `tipos_equipos` (
  `id_tipo_equipo` int(11) NOT NULL,
  `nombre_tipo` varchar(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `tipos_equipos`
--

INSERT INTO `tipos_equipos` (`id_tipo_equipo`, `nombre_tipo`) VALUES
(1, 'Portátil'),
(2, 'Proyector');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `turnos_espera`
--

CREATE TABLE `turnos_espera` (
  `id_turno` int(11) NOT NULL,
  `documento_aprendiz` varchar(20) NOT NULL,
  `fecha_hora_solicitud` datetime NOT NULL DEFAULT current_timestamp(),
  `estado` varchar(20) NOT NULL DEFAULT 'En espera',
  `reservado_por_turno` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `Id_usu` varchar(20) NOT NULL,
  `Rol_usu` int(11) NOT NULL,
  `ficha_usu` int(11) DEFAULT NULL,
  `nom_usu` varchar(120) NOT NULL,
  `Apel_usu` varchar(120) NOT NULL DEFAULT '',
  `contrasena` varchar(255) DEFAULT NULL,
  `validar_contrasena_temporal` tinyint(1) NOT NULL DEFAULT 1,
  `correo_usu` varchar(150) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `Id_estado_usu` varchar(20) NOT NULL DEFAULT 'Activo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`Id_usu`, `Rol_usu`, `ficha_usu`, `nom_usu`, `Apel_usu`, `contrasena`, `validar_contrasena_temporal`, `correo_usu`, `telefono`, `Id_estado_usu`) VALUES
('1023456789', 1, NULL, 'Cesar Arturo', 'Esquivel', '$2y$10$e2IMCFrZvZGIAKINSuUIPOst8kSGeFlZN6aDJdxJs/JGLSZhwbeYi', 0, 'esquivel7809@gmail.com', NULL, 'Activo');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `ambientes`
--
ALTER TABLE `ambientes`
  ADD PRIMARY KEY (`id_ambiente`),
  ADD UNIQUE KEY `uq_ambientes_nombre` (`nombre_ambiente`);

--
-- Indices de la tabla `devoluciones`
--
ALTER TABLE `devoluciones`
  ADD PRIMARY KEY (`id_devolucion`),
  ADD UNIQUE KEY `uq_devoluciones_prestamo` (`id_prestamo`);

--
-- Indices de la tabla `equipos`
--
ALTER TABLE `equipos`
  ADD PRIMARY KEY (`Serial_pc`),
  ADD UNIQUE KEY `uq_equipo_codigo_inventario` (`codigo_inventario`),
  ADD KEY `idx_equipo_tipo` (`Tipo_pc`),
  ADD KEY `idx_equipo_modelo` (`Model_pc`),
  ADD KEY `idx_equipo_ambiente` (`Id_ambiente`);

--
-- Indices de la tabla `formacion`
--
ALTER TABLE `formacion`
  ADD PRIMARY KEY (`Ficha_forma`),
  ADD KEY `idx_formacion_jornada` (`Id_jornada_forma`),
  ADD KEY `idx_formacion_ambiente` (`Id_ambiente`);

--
-- Indices de la tabla `jornada`
--
ALTER TABLE `jornada`
  ADD PRIMARY KEY (`Id_jornada`),
  ADD UNIQUE KEY `uq_jornada_nom` (`Nom_jornada`);

--
-- Indices de la tabla `marcas`
--
ALTER TABLE `marcas`
  ADD PRIMARY KEY (`id_marca`),
  ADD UNIQUE KEY `uq_marcas_nombre` (`nombre_marca`);

--
-- Indices de la tabla `modelos`
--
ALTER TABLE `modelos`
  ADD PRIMARY KEY (`id_modelo`),
  ADD UNIQUE KEY `uq_modelo_marca` (`id_marca`,`nombre_modelo`),
  ADD KEY `idx_modelos_marca` (`id_marca`);

--
-- Indices de la tabla `multas`
--
ALTER TABLE `multas`
  ADD PRIMARY KEY (`id_multa`),
  ADD UNIQUE KEY `uq_multas_prestamo` (`id_prestamo`),
  ADD KEY `idx_multas_tarifa` (`id_tarifa`);

--
-- Indices de la tabla `prestamos`
--
ALTER TABLE `prestamos`
  ADD PRIMARY KEY (`id_prestamo`),
  ADD KEY `idx_prestamos_aprendiz` (`documento_aprendiz`),
  ADD KEY `idx_prestamos_encargado` (`documento_encargado`),
  ADD KEY `idx_prestamos_serial` (`serial`);

--
-- Indices de la tabla `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `uq_roles_nombre` (`nombre_rol`);

--
-- Indices de la tabla `tarifa`
--
ALTER TABLE `tarifa`
  ADD PRIMARY KEY (`id_tarifa`);

--
-- Indices de la tabla `tipos_equipos`
--
ALTER TABLE `tipos_equipos`
  ADD PRIMARY KEY (`id_tipo_equipo`),
  ADD UNIQUE KEY `uq_tipos_equipos_nombre` (`nombre_tipo`);

--
-- Indices de la tabla `turnos_espera`
--
ALTER TABLE `turnos_espera`
  ADD PRIMARY KEY (`id_turno`),
  ADD KEY `idx_turnos_aprendiz` (`documento_aprendiz`),
  ADD KEY `idx_turnos_orden` (`estado`,`fecha_hora_solicitud`,`id_turno`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`Id_usu`),
  ADD KEY `idx_usuario_rol` (`Rol_usu`),
  ADD KEY `idx_usuario_formacion` (`ficha_usu`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `ambientes`
--
ALTER TABLE `ambientes`
  MODIFY `id_ambiente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT de la tabla `devoluciones`
--
ALTER TABLE `devoluciones`
  MODIFY `id_devolucion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `jornada`
--
ALTER TABLE `jornada`
  MODIFY `Id_jornada` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `marcas`
--
ALTER TABLE `marcas`
  MODIFY `id_marca` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `modelos`
--
ALTER TABLE `modelos`
  MODIFY `id_modelo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `multas`
--
ALTER TABLE `multas`
  MODIFY `id_multa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `prestamos`
--
ALTER TABLE `prestamos`
  MODIFY `id_prestamo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `roles`
--
ALTER TABLE `roles`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `tarifa`
--
ALTER TABLE `tarifa`
  MODIFY `id_tarifa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `tipos_equipos`
--
ALTER TABLE `tipos_equipos`
  MODIFY `id_tipo_equipo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT de la tabla `turnos_espera`
--
ALTER TABLE `turnos_espera`
  MODIFY `id_turno` int(11) NOT NULL AUTO_INCREMENT;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `devoluciones`
--
ALTER TABLE `devoluciones`
  ADD CONSTRAINT `fk_devoluciones_prestamos` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamos` (`id_prestamo`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `equipos`
--
ALTER TABLE `equipos`
  ADD CONSTRAINT `fk_equipo_ambiente` FOREIGN KEY (`Id_ambiente`) REFERENCES `ambientes` (`id_ambiente`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_equipo_modelo` FOREIGN KEY (`Model_pc`) REFERENCES `modelos` (`id_modelo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_equipo_tipo` FOREIGN KEY (`Tipo_pc`) REFERENCES `tipos_equipos` (`id_tipo_equipo`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `formacion`
--
ALTER TABLE `formacion`
  ADD CONSTRAINT `fk_formacion_ambiente` FOREIGN KEY (`Id_ambiente`) REFERENCES `ambientes` (`id_ambiente`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_formacion_jornada` FOREIGN KEY (`Id_jornada_forma`) REFERENCES `jornada` (`Id_jornada`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `modelos`
--
ALTER TABLE `modelos`
  ADD CONSTRAINT `fk_modelos_marcas` FOREIGN KEY (`id_marca`) REFERENCES `marcas` (`id_marca`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `multas`
--
ALTER TABLE `multas`
  ADD CONSTRAINT `fk_multas_prestamos` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamos` (`id_prestamo`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_multas_tarifa` FOREIGN KEY (`id_tarifa`) REFERENCES `tarifa` (`id_tarifa`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `prestamos`
--
ALTER TABLE `prestamos`
  ADD CONSTRAINT `fk_prestamo_aprendiz` FOREIGN KEY (`documento_aprendiz`) REFERENCES `usuario` (`Id_usu`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_prestamo_encargado` FOREIGN KEY (`documento_encargado`) REFERENCES `usuario` (`Id_usu`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_prestamo_equipo` FOREIGN KEY (`serial`) REFERENCES `equipos` (`Serial_pc`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `turnos_espera`
--
ALTER TABLE `turnos_espera`
  ADD CONSTRAINT `fk_turno_usuario` FOREIGN KEY (`documento_aprendiz`) REFERENCES `usuario` (`Id_usu`) ON UPDATE CASCADE;

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_usuario_formacion` FOREIGN KEY (`ficha_usu`) REFERENCES `formacion` (`Ficha_forma`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`Rol_usu`) REFERENCES `roles` (`id_rol`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
