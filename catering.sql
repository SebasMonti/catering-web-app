CREATE DATABASE catering_sc502;

USE catering_sc502;

CREATE TABLE rol (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(60) NOT NULL
);

CREATE TABLE usuario (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    id_rol INT NOT NULL
);

CREATE TABLE categoria (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL
);

CREATE TABLE unidad (
    id_unidad INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL,
    abreviatura VARCHAR(20) NOT NULL
);

CREATE TABLE insumo (
    id_insumo INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    id_categoria INT NOT NULL,
    id_unidad INT NOT NULL,
    precio_unitario DECIMAL(12,2) NOT NULL,
    stock_minimo DECIMAL(12,2) NOT NULL
);

CREATE TABLE receta (
    id_receta INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    tamano_porcion DECIMAL(12,2) NOT NULL,
    unidad_porcion VARCHAR(20) NOT NULL,
    rendimiento_porcentaje DECIMAL(6,2) NOT NULL
);

CREATE TABLE receta_ingrediente (
    id_receta INT NOT NULL,
    id_insumo INT NOT NULL,
    cantidad_neta DECIMAL(12,2) NOT NULL
);

CREATE TABLE menu (
    id_menu INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    descripcion VARCHAR(255) NOT NULL
);

CREATE TABLE menu_receta (
    id_menu INT NOT NULL,
    id_receta INT NOT NULL
);

CREATE TABLE evento (
    id_evento INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    nombre_cliente VARCHAR(120) NOT NULL,
    correo_cliente VARCHAR(120) NOT NULL,
    telefono_cliente VARCHAR(40) NOT NULL,
    fecha_evento DATE NOT NULL,
    hora_evento VARCHAR(20) NOT NULL,
    lugar VARCHAR(150) NOT NULL,
    tipo_evento VARCHAR(80) NOT NULL,
    invitados_confirmados INT NOT NULL,
    id_menu INT NOT NULL,
    estado VARCHAR(30) NOT NULL
);

CREATE TABLE lote (
    id_lote INT AUTO_INCREMENT PRIMARY KEY,
    id_insumo INT NOT NULL,
    cantidad_inicial DECIMAL(12,2) NOT NULL,
    cantidad_actual DECIMAL(12,2) NOT NULL,
    fecha_ingreso DATE NOT NULL,
    fecha_vencimiento DATE NOT NULL
);

CREATE TABLE movimiento_stock (
    id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
    id_lote INT NOT NULL,
    id_evento INT,
    tipo_movimiento VARCHAR(20) NOT NULL,
    cantidad DECIMAL(12,2) NOT NULL,
    fecha_movimiento VARCHAR(40) NOT NULL
);

CREATE TABLE calculo_porciones (
    id_calculo INT AUTO_INCREMENT PRIMARY KEY,
    id_evento INT NOT NULL,
    id_insumo INT NOT NULL,
    cantidad_bruta DECIMAL(12,2) NOT NULL,
    costo_estimado DECIMAL(12,2) NOT NULL
);

CREATE TABLE lista_compras (
    id_compra INT AUTO_INCREMENT PRIMARY KEY,
    id_evento INT NOT NULL,
    id_insumo INT NOT NULL,
    cantidad_faltante DECIMAL(12,2) NOT NULL,
    costo_total DECIMAL(12,2) NOT NULL
);

CREATE TABLE sobrante (
    id_sobrante INT AUTO_INCREMENT PRIMARY KEY,
    id_evento INT NOT NULL,
    id_insumo INT NOT NULL,
    cantidad_preparada DECIMAL(12,2) NOT NULL,
    cantidad_sobrante DECIMAL(12,2) NOT NULL,
    destino VARCHAR(60) NOT NULL
);

INSERT INTO rol (nombre_rol) VALUES ('Administrador');
INSERT INTO usuario (nombre, correo, password_hash, id_rol) VALUES ('Admin General', 'admin@catering.local', '1234', 1);

SELECT * FROM rol;
SELECT * FROM usuario;
SELECT * FROM categoria;
SELECT * FROM unidad;
SELECT * FROM insumo;
SELECT * FROM receta;
SELECT * FROM receta_ingrediente;
SELECT * FROM menu;
SELECT * FROM menu_receta;
SELECT * FROM evento;
SELECT * FROM lote;
SELECT * FROM movimiento_stock;
SELECT * FROM calculo_porciones;
SELECT * FROM lista_compras;
SELECT * FROM sobrante;