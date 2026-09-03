-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 02, 2026 at 10:57 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `imya_solutions`
--

CREATE DATABASE IF NOT EXISTS `imya_solutions`;
USE `imya_solutions`;

-- --------------------------------------------------------

--
-- Table structure for table `administrador`
--

CREATE TABLE `administrador` (
  `id_administrador` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `dni` varchar(20) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `fecha_ingreso` date DEFAULT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `administrador`
--

INSERT INTO `administrador` (`id_administrador`, `nombre`, `apellido`, `dni`, `telefono`, `email`, `fecha_ingreso`, `password`) VALUES
(1, 'Carlos', 'Gomez', '30111222', '1144556677', 'carlos@imya.com', '2026-08-22', '$2y$10$pUvr6WHnjW9XgN8u/7dkx.FQ5HnbIWs8V3HsS.TIRPp23M0tHej.6');

-- --------------------------------------------------------

--
-- Table structure for table `cliente`
--

CREATE TABLE `cliente` (
  `id_cliente` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `dni` varchar(20) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` varchar(100) DEFAULT NULL,
  `fecha_ingreso` date DEFAULT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `nombre`, `apellido`, `dni`, `telefono`, `email`, `direccion`, `fecha_ingreso`, `password`) VALUES
(1, 'Lucia', 'Fernandez', '35444555', '1155667788', 'lucia@imya.com', 'Mitre 100', '2026-08-22', '$2y$10$pUvr6WHnjW9XgN8u/7dkx.FQ5HnbIWs8V3HsS.TIRPp23M0tHej.6'),
(2, 'jairo', 'burga', '35444556', '11 3040 5590', 'jairo.burga@gmail.com', NULL, NULL, '$2y$10$zu3YlOKFZhfNVr3c5/VB1umGZDuTRGzmDY28Ccv5pQhGG7Jdo8lVy');

-- --------------------------------------------------------

--
-- Table structure for table `dispositivo`
--

CREATE TABLE `dispositivo` (
  `id_dispositivo` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `tipo_dispositivo` varchar(30) NOT NULL,
  `marca` varchar(30) DEFAULT NULL,
  `modelo` varchar(50) DEFAULT NULL,
  `nro_serie` varchar(50) DEFAULT NULL,
  `estado_fisico` varchar(100) DEFAULT NULL,
  `descripcion_falla` varchar(255) DEFAULT NULL,
  `fecha_registro` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dispositivo`
--

INSERT INTO `dispositivo` (`id_dispositivo`, `id_cliente`, `tipo_dispositivo`, `marca`, `modelo`, `nro_serie`, `estado_fisico`, `descripcion_falla`, `fecha_registro`) VALUES
(1, 1, 'Notebook', 'Lenovo', 'IdeaPad 3', 'SN-98765', 'Sin golpes', 'No enciende', '2026-08-22');

-- --------------------------------------------------------

--
-- Table structure for table `historialestadoreparacion`
--

CREATE TABLE `historialestadoreparacion` (
  `id_historial` int(11) NOT NULL,
  `id_reparacion` int(11) NOT NULL,
  `estado_anterior` varchar(30) DEFAULT NULL,
  `estado_nuevo` varchar(30) NOT NULL,
  `fecha_cambio` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `historialestadoreparacion`
--

INSERT INTO `historialestadoreparacion` (`id_historial`, `id_reparacion`, `estado_anterior`, `estado_nuevo`, `fecha_cambio`) VALUES
(1, 1, 'presupuestado', 'ingresado', '2026-08-25 18:56:11');

-- --------------------------------------------------------

--
-- Table structure for table `historialreparacion`
--

CREATE TABLE `historialreparacion` (
  `id_historial` int(11) NOT NULL,
  `id_reparacion` int(11) NOT NULL,
  `estado_anterior` varchar(30) DEFAULT NULL,
  `estado_nuevo` varchar(30) NOT NULL,
  `fecha_cambio` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `historialreparacion`
--

INSERT INTO `historialreparacion` (`id_historial`, `id_reparacion`, `estado_anterior`, `estado_nuevo`, `fecha_cambio`) VALUES
(1, 1, 'ingresado', 'aprobado', '2026-08-25 19:31:38'),
(2, 1, 'aprobado', 'entregado', '2026-08-25 19:35:23'),
(3, 1, 'entregado', 'aprobado', '2026-08-26 07:58:41'),
(4, 1, 'aprobado', 'en_diagnostico', '2026-08-26 13:48:09'),
(5, 1, 'en_diagnostico', 'presupuestado', '2026-08-31 18:57:07'),
(6, 1, 'presupuestado', 'aprobado', '2026-08-31 18:57:33');

-- --------------------------------------------------------

--
-- Table structure for table `mensaje`
--

CREATE TABLE `mensaje` (
  `id_mensaje` int(11) NOT NULL,
  `id_reparacion` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_tecnico` int(11) DEFAULT NULL,
  `contenido` varchar(500) NOT NULL,
  `fecha_hora` datetime DEFAULT current_timestamp(),
  `leido` tinyint(1) DEFAULT 0,
  `emisor` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mensaje`
--

INSERT INTO `mensaje` (`id_mensaje`, `id_reparacion`, `id_cliente`, `id_tecnico`, `contenido`, `fecha_hora`, `leido`, `emisor`) VALUES
(2, 1, 1, 1, 'El error encontrado fue: dafafa', '2026-08-22 09:11:00', 0, 'tecnico'),
(3, 1, 1, 1, 'dafdadwa', '2026-08-22 09:11:09', 0, 'tecnico'),
(4, 1, 1, 1, 'El presupuesto es: $1.720,00\nDetalle: Cambio de componente dafafafcy mano de obra', '2026-08-22 09:21:06', 0, 'tecnico'),
(5, 1, 1, 1, 'El presupuesto es: $1.720,00\nDetalle: Cambio de componente dafafafcy mano de obra', '2026-08-22 09:21:10', 0, 'tecnico'),
(6, 1, 1, 1, 'El presupuesto es: $110,00\nDetalle: nose xd', '2026-08-22 09:21:52', 0, 'tecnico'),
(7, 1, 1, 1, 'El cliente rechazó el presupuesto.', '2026-08-22 09:24:21', 0, 'cliente'),
(8, 1, 1, 1, 'El presupuesto es: $2.332,00', '2026-08-22 09:30:45', 0, 'tecnico'),
(9, 1, 1, 1, 'El presupuesto es: $2.211,00\nDetalle: nose', '2026-08-22 09:41:52', 0, 'tecnico'),
(10, 1, 1, 1, 'El presupuesto es: $1.678,00\nDetalle: nose xd', '2026-08-22 09:42:18', 0, 'tecnico'),
(11, 1, 1, 1, 'El presupuesto es: $1.111,00', '2026-08-22 09:48:31', 0, 'tecnico'),
(12, 1, 1, 1, 'El presupuesto es: $111,00\nDetalle: nose xds', '2026-08-22 09:48:50', 0, 'tecnico'),
(13, 1, 1, 1, 'El cliente solicita negociar el presupuesto.\nPresupuesto actual: $111,00\nPropuesta del cliente: 101', '2026-08-22 09:50:26', 0, 'cliente'),
(14, 1, 1, 1, 'ok', '2026-08-22 09:50:42', 0, 'tecnico'),
(15, 1, 1, 1, 'El cliente aprobó el presupuesto.', '2026-08-22 09:50:56', 0, 'cliente'),
(16, 1, 1, 1, 'El técnico realizó una nueva propuesta: $112,00. El nuevo presupuesto está pendiente de aprobación.', '2026-08-22 09:59:14', 0, 'tecnico'),
(17, 1, 1, 1, 'El cliente solicita negociar el presupuesto.\nPresupuesto actual: $112,00\nPropuesta del cliente: 111', '2026-08-22 09:59:57', 0, 'cliente'),
(18, 1, 1, 1, 'El cliente solicita negociar el presupuesto.\nPresupuesto actual: $112,00\nPropuesta del cliente: 114', '2026-08-22 10:03:16', 0, 'cliente'),
(19, 1, 1, 1, '[NEGOCIACION] El técnico realizó una nueva propuesta: $115,00', '2026-08-22 10:05:08', 0, 'tecnico'),
(20, 1, 1, 1, 'El cliente solicita negociar el presupuesto.\nPresupuesto actual: $115,00\nPropuesta del cliente: 109', '2026-08-22 10:05:31', 0, 'cliente'),
(21, 1, 1, 1, 'El cliente rechazó el presupuesto.', '2026-08-22 10:06:43', 0, 'cliente'),
(22, 1, 1, 1, '[NEGOCIACION_CERRADA] El técnico aceptó la propuesta del cliente por $109,00. Se creó un nuevo presupuesto pendiente de aprobación.', '2026-08-22 10:07:01', 0, 'tecnico'),
(23, 1, 1, 1, '[NEGOCIACION_CERRADA] El técnico aceptó la propuesta del cliente por $109,00. Se creó un nuevo presupuesto pendiente de aprobación.', '2026-08-22 10:07:07', 0, 'tecnico'),
(24, 1, 1, 1, 'El cliente rechazó el presupuesto.', '2026-08-22 10:07:30', 0, 'cliente'),
(25, 1, 1, 1, 'El cliente rechazó el presupuesto.', '2026-08-22 10:08:06', 0, 'cliente'),
(26, 1, 1, 1, '100', '2026-08-22 10:08:31', 0, 'cliente'),
(27, 1, 1, 1, 'El cliente rechazó el presupuesto.', '2026-08-22 10:08:48', 0, 'cliente'),
(28, 1, 1, 1, 'El cliente aprobó el presupuesto.', '2026-08-22 10:08:54', 0, 'cliente'),
(29, 1, 1, 1, 'El cliente rechazó el presupuesto.', '2026-08-22 10:09:01', 0, 'cliente'),
(30, 1, 1, 1, '[NEGOCIACION_CERRADA] El técnico aceptó la propuesta del cliente por $109,00. Se creó un nuevo presupuesto pendiente de aprobación.', '2026-08-22 10:11:49', 0, 'tecnico'),
(31, 1, 1, 1, 'El cliente aprobó el presupuesto.', '2026-08-22 10:29:21', 0, 'cliente'),
(32, 1, 1, 1, 'dada', '2026-08-22 10:40:30', 0, 'cliente'),
(34, 1, 1, 1, 'a', '2026-08-22 10:42:48', 0, 'cliente'),
(36, 1, 1, 1, 'da', '2026-08-22 10:44:39', 0, 'cliente'),
(42, 1, 1, 1, 'El presupuesto es: $1.000,00\nDetalle: destrozado', '2026-08-23 11:23:29', 0, 'tecnico'),
(44, 1, 1, 1, 'adios', '2026-08-25 07:24:09', 0, 'tecnico'),
(46, 1, 1, 1, 'El presupuesto es: $1,00', '2026-08-25 07:37:07', 0, 'tecnico'),
(47, 1, 1, 1, 'El error encontrado fue: 2', '2026-08-25 07:37:11', 0, 'tecnico'),
(48, 1, 1, 1, 'Estará listo para el: 27/08/2026', '2026-08-25 07:37:18', 0, 'tecnico'),
(49, 1, 1, 1, 'hola', '2026-08-25 07:45:03', 0, 'tecnico'),
(50, 1, 1, 1, 'hola', '2026-08-25 07:45:36', 0, 'cliente'),
(51, 1, 1, 1, 'El presupuesto es: $1.000,00\nDetalle: destrozado', '2026-08-25 07:52:00', 0, 'tecnico'),
(52, 1, 1, 1, 'no gracias', '2026-08-25 08:02:45', 0, 'cliente'),
(53, 1, 1, 1, 'El presupuesto es: $1.000,00\nDetalle: deztrosado y mojado y roto y nose que mas', '2026-08-25 17:56:54', 0, 'tecnico'),
(54, 1, 1, 1, 'El presupuesto es: $1.000,00\nDetalle: deztrosado y mojado y roto y nose que mas xd', '2026-08-25 18:02:54', 0, 'tecnico'),
(55, 1, 1, 1, 'El cliente rechazó el presupuesto.', '2026-08-25 18:17:04', 0, 'cliente'),
(56, 1, 1, 1, 'El presupuesto es: $100,00\nDetalle: deztrosado y mojado y roto y nose que mas xd', '2026-08-25 18:56:03', 0, 'tecnico'),
(57, 1, 1, 1, 'El presupuesto es: $100,00\nDetalle: deztrosado y mojado y roto y nose que mas xd', '2026-08-25 18:56:16', 0, 'tecnico'),
(58, 1, 1, 1, 'El presupuesto es: $1.111,00\nDetalle: deztrosado y mojado y roto y nose que mas xd', '2026-08-25 19:25:18', 0, 'tecnico'),
(59, 1, 1, 1, 'El presupuesto es: $1.011,00\nDetalle: deztrosado y mojado y roto y nose que mas xd', '2026-08-25 19:31:27', 0, 'tecnico'),
(60, 1, 1, 1, 'El cliente aprobó el presupuesto.', '2026-08-25 19:31:38', 0, 'cliente'),
(61, 1, 1, 1, 'El presupuesto es: $1.001,00\nDetalle: roto', '2026-08-26 07:49:05', 0, 'tecnico'),
(62, 1, 1, 1, 'El cliente aprobó el presupuesto.', '2026-08-26 07:58:41', 0, 'cliente'),
(63, 1, 1, 1, 'HOLA', '2026-08-26 13:48:27', 0, 'tecnico'),
(64, 1, 1, 1, 'hola', '2026-08-31 18:55:02', 0, 'cliente'),
(65, 1, 1, 1, 'hola', '2026-08-31 18:55:12', 0, 'tecnico'),
(66, 1, 1, 1, 'El presupuesto es: $2.000,00\nDetalle: roto y mojado', '2026-08-31 18:57:07', 0, 'tecnico'),
(67, 1, 1, 1, 'El cliente aprobó el presupuesto.', '2026-08-31 18:57:33', 0, 'cliente');

--
-- Triggers `mensaje`
--
DELIMITER $$
CREATE TRIGGER `trg_mensaje_bloquear_borrado_negociacion` BEFORE DELETE ON `mensaje` FOR EACH ROW BEGIN

    IF OLD.contenido LIKE '[NEGOCIACION%' THEN

        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se puede borrar un mensaje de negociación.';

    END IF;

END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `notificacion`
--

CREATE TABLE `notificacion` (
  `id_notificacion` int(11) NOT NULL,
  `id_cliente` int(11) NOT NULL,
  `id_reparacion` int(11) NOT NULL,
  `mensaje` varchar(255) NOT NULL,
  `fecha` datetime DEFAULT current_timestamp(),
  `leida` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notificacion`
--

INSERT INTO `notificacion` (`id_notificacion`, `id_cliente`, `id_reparacion`, `mensaje`, `fecha`, `leida`) VALUES
(1, 1, 1, 'Se registro correctamente su dispositivo para reparacion.', '2026-08-22 08:24:40', 0);

-- --------------------------------------------------------

--
-- Table structure for table `presupuesto`
--

CREATE TABLE `presupuesto` (
  `id_presupuesto` int(11) NOT NULL,
  `id_reparacion` int(11) NOT NULL,
  `monto` decimal(10,2) DEFAULT NULL,
  `detalle` varchar(255) DEFAULT NULL,
  `estado` varchar(20) NOT NULL,
  `fecha_creacion` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `presupuesto`
--

INSERT INTO `presupuesto` (`id_presupuesto`, `id_reparacion`, `monto`, `detalle`, `estado`, `fecha_creacion`) VALUES
(2, 1, 2000.00, 'roto y mojado', 'aprobado', '2026-08-22'),
(3, 1, 112.00, 'nose xds', 'rechazado', '2026-08-22'),
(4, 1, 115.00, 'nose xds', 'rechazado', '2026-08-22'),
(5, 1, 109.00, 'nose xds', 'rechazado', '2026-08-22'),
(6, 1, 109.00, 'nose xds', 'aprobado', '2026-08-22'),
(7, 1, 109.00, 'nose xds', 'aprobado', '2026-08-22');

--
-- Triggers `presupuesto`
--
DELIMITER $$
CREATE TRIGGER `trg_presupuesto_insert_actualiza_reparacion` AFTER INSERT ON `presupuesto` FOR EACH ROW BEGIN

    UPDATE Reparacion
    SET estado = 'presupuestado'
    WHERE id_reparacion = NEW.id_reparacion
    AND estado IN ('ingresado', 'en_diagnostico', 'presupuestado');

END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_presupuesto_update_actualiza_reparacion` AFTER UPDATE ON `presupuesto` FOR EACH ROW BEGIN

    IF NEW.estado = 'aprobado' AND OLD.estado <> 'aprobado' THEN

        UPDATE Reparacion
        SET estado = 'aprobado'
        WHERE id_reparacion = NEW.id_reparacion;

    ELSEIF NEW.estado = 'pendiente' AND OLD.estado <> 'pendiente' THEN

        UPDATE Reparacion
        SET estado = 'presupuestado'
        WHERE id_reparacion = NEW.id_reparacion
        AND estado IN ('ingresado', 'en_diagnostico', 'presupuestado');

    END IF;

END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `reparacion`
--

CREATE TABLE `reparacion` (
  `id_reparacion` int(11) NOT NULL,
  `id_dispositivo` int(11) NOT NULL,
  `id_tecnico` int(11) DEFAULT NULL,
  `diagnostico` varchar(255) DEFAULT NULL,
  `estado` varchar(30) NOT NULL,
  `fecha_ingreso` date DEFAULT NULL,
  `fecha_estimada_entrega` date DEFAULT NULL,
  `fecha_entrega_real` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reparacion`
--

INSERT INTO `reparacion` (`id_reparacion`, `id_dispositivo`, `id_tecnico`, `diagnostico`, `estado`, `fecha_ingreso`, `fecha_estimada_entrega`, `fecha_entrega_real`) VALUES
(1, 1, 1, 'mojado y no prende y con caca', 'aprobado', '2026-08-22', '2026-08-30', NULL);

--
-- Triggers `reparacion`
--
DELIMITER $$
CREATE TRIGGER `trg_reparacion_update_historial` AFTER UPDATE ON `reparacion` FOR EACH ROW BEGIN

    IF NEW.estado <> OLD.estado THEN

        INSERT INTO HistorialReparacion
            (id_reparacion, estado_anterior, estado_nuevo, fecha_cambio)
        VALUES
            (NEW.id_reparacion, OLD.estado, NEW.estado, NOW());

    END IF;

END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `tecnico`
--

CREATE TABLE `tecnico` (
  `id_tecnico` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `apellido` varchar(50) NOT NULL,
  `dni` varchar(20) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `fecha_ingreso` date DEFAULT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tecnico`
--

INSERT INTO `tecnico` (`id_tecnico`, `nombre`, `apellido`, `dni`, `telefono`, `email`, `fecha_ingreso`, `password`) VALUES
(1, 'Franco', 'Rojas', '31222333', '1133445566', 'franco@imya.com', '2026-08-22', '$2y$10$pUvr6WHnjW9XgN8u/7dkx.FQ5HnbIWs8V3HsS.TIRPp23M0tHej.6'),
(2, 'Manuel', 'Rojas', '31222335', '11 3040 5590', 'manuelrojas123@gmail.com', NULL, '$2y$10$oD8lEk2scvZ5Q3WuSTrJF.yBBXyY95mhxDmMNAaOLW59Nl3pf1/.S');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `administrador`
--
ALTER TABLE `administrador`
  ADD PRIMARY KEY (`id_administrador`),
  ADD UNIQUE KEY `dni` (`dni`);

--
-- Indexes for table `cliente`
--
ALTER TABLE `cliente`
  ADD PRIMARY KEY (`id_cliente`),
  ADD UNIQUE KEY `dni` (`dni`);

--
-- Indexes for table `dispositivo`
--
ALTER TABLE `dispositivo`
  ADD PRIMARY KEY (`id_dispositivo`),
  ADD KEY `id_cliente` (`id_cliente`);

--
-- Indexes for table `historialestadoreparacion`
--
ALTER TABLE `historialestadoreparacion`
  ADD PRIMARY KEY (`id_historial`),
  ADD KEY `fk_historial_reparacion` (`id_reparacion`);

--
-- Indexes for table `historialreparacion`
--
ALTER TABLE `historialreparacion`
  ADD PRIMARY KEY (`id_historial`),
  ADD KEY `fk_historialreparacion_reparacion` (`id_reparacion`);

--
-- Indexes for table `mensaje`
--
ALTER TABLE `mensaje`
  ADD PRIMARY KEY (`id_mensaje`),
  ADD KEY `id_reparacion` (`id_reparacion`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_tecnico` (`id_tecnico`);

--
-- Indexes for table `notificacion`
--
ALTER TABLE `notificacion`
  ADD PRIMARY KEY (`id_notificacion`),
  ADD KEY `id_cliente` (`id_cliente`),
  ADD KEY `id_reparacion` (`id_reparacion`);

--
-- Indexes for table `presupuesto`
--
ALTER TABLE `presupuesto`
  ADD PRIMARY KEY (`id_presupuesto`),
  ADD KEY `id_reparacion` (`id_reparacion`);

--
-- Indexes for table `reparacion`
--
ALTER TABLE `reparacion`
  ADD PRIMARY KEY (`id_reparacion`),
  ADD KEY `id_dispositivo` (`id_dispositivo`),
  ADD KEY `id_tecnico` (`id_tecnico`);

--
-- Indexes for table `tecnico`
--
ALTER TABLE `tecnico`
  ADD PRIMARY KEY (`id_tecnico`),
  ADD UNIQUE KEY `dni` (`dni`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `administrador`
--
ALTER TABLE `administrador`
  MODIFY `id_administrador` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `cliente`
--
ALTER TABLE `cliente`
  MODIFY `id_cliente` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `dispositivo`
--
ALTER TABLE `dispositivo`
  MODIFY `id_dispositivo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `historialestadoreparacion`
--
ALTER TABLE `historialestadoreparacion`
  MODIFY `id_historial` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `historialreparacion`
--
ALTER TABLE `historialreparacion`
  MODIFY `id_historial` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `mensaje`
--
ALTER TABLE `mensaje`
  MODIFY `id_mensaje` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `notificacion`
--
ALTER TABLE `notificacion`
  MODIFY `id_notificacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `presupuesto`
--
ALTER TABLE `presupuesto`
  MODIFY `id_presupuesto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `reparacion`
--
ALTER TABLE `reparacion`
  MODIFY `id_reparacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tecnico`
--
ALTER TABLE `tecnico`
  MODIFY `id_tecnico` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `dispositivo`
--
ALTER TABLE `dispositivo`
  ADD CONSTRAINT `dispositivo_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`);

--
-- Constraints for table `historialestadoreparacion`
--
ALTER TABLE `historialestadoreparacion`
  ADD CONSTRAINT `fk_historial_reparacion` FOREIGN KEY (`id_reparacion`) REFERENCES `reparacion` (`id_reparacion`) ON DELETE CASCADE;

--
-- Constraints for table `historialreparacion`
--
ALTER TABLE `historialreparacion`
  ADD CONSTRAINT `fk_historialreparacion_reparacion` FOREIGN KEY (`id_reparacion`) REFERENCES `reparacion` (`id_reparacion`) ON DELETE CASCADE;

--
-- Constraints for table `mensaje`
--
ALTER TABLE `mensaje`
  ADD CONSTRAINT `mensaje_ibfk_1` FOREIGN KEY (`id_reparacion`) REFERENCES `reparacion` (`id_reparacion`),
  ADD CONSTRAINT `mensaje_ibfk_2` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `mensaje_ibfk_3` FOREIGN KEY (`id_tecnico`) REFERENCES `tecnico` (`id_tecnico`);

--
-- Constraints for table `notificacion`
--
ALTER TABLE `notificacion`
  ADD CONSTRAINT `notificacion_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `cliente` (`id_cliente`),
  ADD CONSTRAINT `notificacion_ibfk_2` FOREIGN KEY (`id_reparacion`) REFERENCES `reparacion` (`id_reparacion`);

--
-- Constraints for table `presupuesto`
--
ALTER TABLE `presupuesto`
  ADD CONSTRAINT `presupuesto_ibfk_1` FOREIGN KEY (`id_reparacion`) REFERENCES `reparacion` (`id_reparacion`);

--
-- Constraints for table `reparacion`
--
ALTER TABLE `reparacion`
  ADD CONSTRAINT `reparacion_ibfk_1` FOREIGN KEY (`id_dispositivo`) REFERENCES `dispositivo` (`id_dispositivo`),
  ADD CONSTRAINT `reparacion_ibfk_2` FOREIGN KEY (`id_tecnico`) REFERENCES `tecnico` (`id_tecnico`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
