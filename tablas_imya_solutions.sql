-- ==========================================================
-- IMYA SOLUTIONS — Estructura de tablas
-- ==========================================================
-- Reconstruido a partir del uso real en el código PHP del
-- proyecto (login, registro, paneles de cliente/técnico/admin,
-- chat, presupuestos y reparaciones).
--
-- Orden de creación: primero las tablas sin dependencias
-- (Cliente, Tecnico, Administrador), después las que dependen
-- de ellas (Dispositivo, Reparacion), y por último las que
-- dependen de Reparacion (Presupuesto, Mensaje, Historial).
-- ==========================================================


CREATE DATABASE IF NOT EXISTS imya_solutions
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE imya_solutions;


-- ==========================================================
-- CLIENTE
-- ==========================================================

CREATE TABLE IF NOT EXISTS Cliente (
    id_cliente      INT AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(60)  NOT NULL,
    apellido        VARCHAR(60)  NOT NULL,
    dni             VARCHAR(15)  NOT NULL,
    email           VARCHAR(120) NULL,
    telefono        VARCHAR(30)  NULL,
    password        VARCHAR(255) NOT NULL,

    UNIQUE KEY uk_cliente_dni (dni)
);


-- ==========================================================
-- TECNICO
-- ==========================================================

CREATE TABLE IF NOT EXISTS Tecnico (
    id_tecnico      INT AUTO_INCREMENT PRIMARY KEY,
    nombre          VARCHAR(60)  NOT NULL,
    apellido        VARCHAR(60)  NOT NULL,
    dni             VARCHAR(15)  NOT NULL,
    email           VARCHAR(120) NULL,
    telefono        VARCHAR(30)  NULL,
    password        VARCHAR(255) NOT NULL,

    UNIQUE KEY uk_tecnico_dni (dni)
);


-- ==========================================================
-- ADMINISTRADOR
-- ==========================================================

CREATE TABLE IF NOT EXISTS Administrador (
    id_administrador INT AUTO_INCREMENT PRIMARY KEY,
    nombre           VARCHAR(60)  NOT NULL,
    apellido         VARCHAR(60)  NOT NULL,
    dni              VARCHAR(15)  NOT NULL,
    email            VARCHAR(120) NULL,
    telefono         VARCHAR(30)  NULL,
    password         VARCHAR(255) NOT NULL,

    UNIQUE KEY uk_administrador_dni (dni)
);


-- ==========================================================
-- DISPOSITIVO
-- ==========================================================

CREATE TABLE IF NOT EXISTS Dispositivo (
    id_dispositivo   INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente       INT NOT NULL,
    tipo_dispositivo VARCHAR(60) NOT NULL,
    marca            VARCHAR(60) NOT NULL,
    modelo           VARCHAR(60) NOT NULL,

    CONSTRAINT fk_dispositivo_cliente
        FOREIGN KEY (id_cliente)
        REFERENCES Cliente(id_cliente)
        ON DELETE CASCADE
);


-- ==========================================================
-- REPARACION
-- ==========================================================
-- estado sigue el flujo:
-- ingresado -> en_diagnostico -> presupuestado -> aprobado
--           -> en_reparacion -> finalizado -> entregado

CREATE TABLE IF NOT EXISTS Reparacion (
    id_reparacion            INT AUTO_INCREMENT PRIMARY KEY,
    id_dispositivo           INT NOT NULL,
    id_tecnico               INT NULL,
    diagnostico              TEXT NULL,
    estado                   ENUM(
                                'ingresado',
                                'en_diagnostico',
                                'presupuestado',
                                'aprobado',
                                'en_reparacion',
                                'finalizado',
                                'entregado'
                             ) NOT NULL DEFAULT 'ingresado',
    fecha_ingreso            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_estimada_entrega   DATE NULL,

    CONSTRAINT fk_reparacion_dispositivo
        FOREIGN KEY (id_dispositivo)
        REFERENCES Dispositivo(id_dispositivo)
        ON DELETE CASCADE,

    CONSTRAINT fk_reparacion_tecnico
        FOREIGN KEY (id_tecnico)
        REFERENCES Tecnico(id_tecnico)
        ON DELETE SET NULL
);


-- ==========================================================
-- PRESUPUESTO
-- ==========================================================

CREATE TABLE IF NOT EXISTS Presupuesto (
    id_presupuesto   INT AUTO_INCREMENT PRIMARY KEY,
    id_reparacion    INT NOT NULL,
    monto            DECIMAL(10,2) NOT NULL,
    detalle          TEXT NOT NULL,
    estado           ENUM('pendiente', 'aprobado', 'rechazado')
                     NOT NULL DEFAULT 'pendiente',
    fecha_creacion   DATE NOT NULL DEFAULT (CURRENT_DATE),

    CONSTRAINT fk_presupuesto_reparacion
        FOREIGN KEY (id_reparacion)
        REFERENCES Reparacion(id_reparacion)
        ON DELETE CASCADE
);


-- ==========================================================
-- MENSAJE (chat cliente <-> técnico por reparación)
-- ==========================================================

CREATE TABLE IF NOT EXISTS Mensaje (
    id_mensaje       INT AUTO_INCREMENT PRIMARY KEY,
    id_reparacion    INT NOT NULL,
    id_cliente       INT NOT NULL,
    id_tecnico       INT NOT NULL,
    contenido        TEXT NOT NULL,
    fecha_hora       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    emisor           ENUM('cliente', 'tecnico') NOT NULL,

    CONSTRAINT fk_mensaje_reparacion
        FOREIGN KEY (id_reparacion)
        REFERENCES Reparacion(id_reparacion)
        ON DELETE CASCADE,

    CONSTRAINT fk_mensaje_cliente
        FOREIGN KEY (id_cliente)
        REFERENCES Cliente(id_cliente)
        ON DELETE CASCADE,

    CONSTRAINT fk_mensaje_tecnico
        FOREIGN KEY (id_tecnico)
        REFERENCES Tecnico(id_tecnico)
        ON DELETE CASCADE
);


-- ==========================================================
-- HISTORIAL DE REPARACION (para trazabilidad de estados)
-- ==========================================================

CREATE TABLE IF NOT EXISTS HistorialReparacion (
    id_historial     INT AUTO_INCREMENT PRIMARY KEY,
    id_reparacion    INT NOT NULL,
    estado_anterior  VARCHAR(30) NULL,
    estado_nuevo     VARCHAR(30) NOT NULL,
    fecha_cambio     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_historialreparacion_reparacion
        FOREIGN KEY (id_reparacion)
        REFERENCES Reparacion(id_reparacion)
        ON DELETE CASCADE
);
