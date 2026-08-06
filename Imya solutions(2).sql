CREATE database IMYA_SOLUTIONS;

use IMYA_SOLUTIONS;

CREATE table Cliente(
    id_cliente int AUTO_INCREMENT PRIMARY KEY,
    nombre varchar(50),
    apellido varchar(30),
    dni varchar(30),
    telefono varchar(20),
    email varchar(30),
    direccion varchar(100),
    fecha_ingreso date
);

CREATE table Tecnico(
    id_tecnico int AUTO_INCREMENT PRIMARY KEY,
    nombre varchar(50),
    apellido varchar(30),
    dni varchar(30),
    telefono varchar(20),
    email varchar(30),
    fecha_ingreso date
);

CREATE table Administrador(
    id_administrador int AUTO_INCREMENT PRIMARY KEY,
    nombre varchar(50),
    apellido varchar(30),
    dni varchar(30),
    telefono varchar(20),
    email varchar(30),
    fecha_ingreso date
);


CREATE table Dispositivo(
    id_dispositivo int AUTO_INCREMENT PRIMARY KEY,
    id_cliente int,
    tipo_dispositivo varchar(30),
    marca varchar(30),
    modelo varchar(30),
    nro_serie varchar(50),
    problema_reportado varchar(255),
    fecha_registro date,
    FOREIGN KEY (id_cliente) REFERENCES Cliente(id_cliente)
);

CREATE table Reparacion(
    id_reparacion int AUTO_INCREMENT PRIMARY KEY,
    id_dispositivo int,
    id_tecnico int,
    diagnostico varchar(255),
    estado varchar(30),
    fecha_ingreso date,
    fecha_estimada_entrega date,
    fecha_entrega_real date,
    FOREIGN KEY (id_dispositivo) REFERENCES Dispositivo(id_dispositivo),
    FOREIGN KEY (id_tecnico) REFERENCES Tecnico(id_tecnico)
);

CREATE table Presupuesto(
    id_presupuesto int AUTO_INCREMENT PRIMARY KEY,
    id_reparacion int,
    monto decimal(10,2),
    detalle varchar(255),
    estado varchar(20),
    fecha_creacion date,
    FOREIGN KEY (id_reparacion) REFERENCES Reparacion(id_reparacion)
);


CREATE table Mensaje(
    id_mensaje int AUTO_INCREMENT PRIMARY KEY,
    id_reparacion int,
    id_cliente int,
    id_tecnico int,
    contenido varchar(255),
    fecha_hora date,
    FOREIGN KEY (id_reparacion) REFERENCES Reparacion(id_reparacion),
    FOREIGN KEY (id_cliente) REFERENCES Cliente(id_cliente),
    FOREIGN KEY (id_tecnico) REFERENCES Tecnico(id_tecnico)
);


CREATE table Notificacion(
    id_notificacion int AUTO_INCREMENT PRIMARY KEY,
    id_cliente int,
    id_reparacion int,
    mensaje varchar(255),
    fecha date,
    FOREIGN KEY (id_cliente) REFERENCES Cliente(id_cliente),
    FOREIGN KEY (id_reparacion) REFERENCES Reparacion(id_reparacion)
);

CREATE TABLE Pago(
    id_pago INT PRIMARY KEY,
    fecha_pago DATE,
    metodo_pago VARCHAR(30),
    monto DECIMAL(10,2),
    estado VARCHAR(30),
    id_presupuesto INT,
    FOREIGN KEY(id_presupuesto) REFERENCES Presupuesto(id_presupuesto)
);