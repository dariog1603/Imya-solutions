-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 15, 2026 at 06:38 AM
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
(1, 'Carlos', 'Gomez', '30111222', '1144556677', 'carlos@imya.com', '2026-08-22', '$2y$10$MExBR4mLknQmrbDAEF7KS.UFk1W1KvfLZPaTQ.DEA1eAEWEfp2PXe');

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
  `password` varchar(255) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cliente`
--

INSERT INTO `cliente` (`id_cliente`, `nombre`, `apellido`, `dni`, `telefono`, `email`, `direccion`, `fecha_ingreso`, `password`, `activo`) VALUES
(1, 'Lucia', 'Fernandez', '35444555', '1155667788', 'lucia@imya.com', 'Mitre 100', '2026-08-22', '$2y$10$MExBR4mLknQmrbDAEF7KS.UFk1W1KvfLZPaTQ.DEA1eAEWEfp2PXe', 1),
(2, 'jairo', 'burga', '35444556', '11 3040 5590', 'jairo.burga@gmail.com', NULL, NULL, '$2y$10$zu3YlOKFZhfNVr3c5/VB1umGZDuTRGzmDY28Ccv5pQhGG7Jdo8lVy', 1);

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
(1, 1, 'Notebook', 'Lenovo', 'IdeaPad 3', 'SN-98765', 'Sin golpes', 'No enciende', '2026-08-22'),
(2, 2, 'Celular', 'samsung', 'A02s galaxy', NULL, NULL, NULL, NULL);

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
(11, 1, 'ingresado', 'presupuestado', '2026-09-13 13:00:42'),
(12, 1, 'presupuestado', 'aprobado', '2026-09-15 00:37:21'),
(13, 1, 'aprobado', 'en_reparacion', '2026-09-15 00:43:45'),
(14, 1, 'en_reparacion', 'finalizado', '2026-09-15 00:45:16'),
(15, 1, 'finalizado', 'entregado', '2026-09-15 00:45:38');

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
(69, 1, 1, 1, 'El presupuesto es: $1.000,00\nDetalle: pantalla rota', '2026-09-13 13:00:42', 0, 'tecnico'),
(70, 1, 1, 1, 'El cliente aprobó el presupuesto.', '2026-09-15 00:37:21', 0, 'cliente');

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
(12, 1, 1000.00, 'pantalla rota', 'aprobado', '2026-09-13');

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
(1, 1, 1, 'pantalla arreglada', 'entregado', '2026-08-22', '2026-09-15', NULL),
(2, 2, 2, '', 'ingresado', '2026-09-13', NULL, NULL);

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
  `password` varchar(255) NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tecnico`
--

INSERT INTO `tecnico` (`id_tecnico`, `nombre`, `apellido`, `dni`, `telefono`, `email`, `fecha_ingreso`, `password`, `activo`) VALUES
(1, 'Franco', 'Rojas', '31222333', '1133445566', 'franco@imya.com', '2026-08-22', '$2y$10$MExBR4mLknQmrbDAEF7KS.UFk1W1KvfLZPaTQ.DEA1eAEWEfp2PXe', 1),
(2, 'Manuel', 'Rojas', '31222335', '11 3040 5590', 'manuelrojas123@gmail.com', NULL, '$2y$10$oD8lEk2scvZ5Q3WuSTrJF.yBBXyY95mhxDmMNAaOLW59Nl3pf1/.S', 1);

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
  MODIFY `id_dispositivo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `historialestadoreparacion`
--
ALTER TABLE `historialestadoreparacion`
  MODIFY `id_historial` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `historialreparacion`
--
ALTER TABLE `historialreparacion`
  MODIFY `id_historial` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `mensaje`
--
ALTER TABLE `mensaje`
  MODIFY `id_mensaje` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `notificacion`
--
ALTER TABLE `notificacion`
  MODIFY `id_notificacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `presupuesto`
--
ALTER TABLE `presupuesto`
  MODIFY `id_presupuesto` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `reparacion`
--
ALTER TABLE `reparacion`
  MODIFY `id_reparacion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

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
