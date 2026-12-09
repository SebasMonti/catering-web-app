CREATE DATABASE IF NOT EXISTS catering_sc502
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE catering_sc502;

-- Roles
CREATE TABLE rol (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre_rol VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Usuarios
CREATE TABLE usuario (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    correo VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    id_rol INT NOT NULL,
    FOREIGN KEY (id_rol) REFERENCES rol(id_rol)
) ENGINE=InnoDB;

-- Categorias
CREATE TABLE categoria (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Unidades de medida
CREATE TABLE unidad (
    id_unidad INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE,
    abreviatura VARCHAR(20) NOT NULL
) ENGINE=InnoDB;

-- Insumos
CREATE TABLE insumo (
    id_insumo INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    id_categoria INT NOT NULL,
    id_unidad INT NOT NULL,
    precio_unitario DECIMAL(12,2) NOT NULL,
    stock_minimo DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria),
    FOREIGN KEY (id_unidad) REFERENCES unidad(id_unidad),
    CHECK (precio_unitario >= 0),
    CHECK (stock_minimo >= 0)
) ENGINE=InnoDB;

-- Recetas
CREATE TABLE receta (
    id_receta INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    tamano_porcion DECIMAL(12,2) NOT NULL,
    unidad_porcion VARCHAR(20) NOT NULL,
    rendimiento_porcentaje DECIMAL(6,2) NOT NULL,
    CHECK (tamano_porcion > 0),
    CHECK (rendimiento_porcentaje > 0 AND rendimiento_porcentaje <= 100)
) ENGINE=InnoDB;

-- Ingredientes de las recetas
CREATE TABLE receta_ingrediente (
    id_receta INT NOT NULL,
    id_insumo INT NOT NULL,
    cantidad_neta DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (id_receta, id_insumo),
    FOREIGN KEY (id_receta) REFERENCES receta(id_receta),
    FOREIGN KEY (id_insumo) REFERENCES insumo(id_insumo),
    CHECK (cantidad_neta > 0)
) ENGINE=InnoDB;

-- Menus
CREATE TABLE menu (
    id_menu INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    descripcion VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Recetas de cada menu
CREATE TABLE menu_receta (
    id_menu INT NOT NULL,
    id_receta INT NOT NULL,
    PRIMARY KEY (id_menu, id_receta),
    FOREIGN KEY (id_menu) REFERENCES menu(id_menu),
    FOREIGN KEY (id_receta) REFERENCES receta(id_receta)
) ENGINE=InnoDB;

-- Eventos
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
    estado VARCHAR(30) NOT NULL DEFAULT 'cotizado',
    FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario),
    FOREIGN KEY (id_menu) REFERENCES menu(id_menu),
    CHECK (invitados_confirmados > 0)
) ENGINE=InnoDB;

-- Lotes de inventario
CREATE TABLE lote (
    id_lote INT AUTO_INCREMENT PRIMARY KEY,
    id_insumo INT NOT NULL,
    cantidad_inicial DECIMAL(12,2) NOT NULL,
    cantidad_actual DECIMAL(12,2) NOT NULL,
    fecha_ingreso DATE NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    FOREIGN KEY (id_insumo) REFERENCES insumo(id_insumo),
    CHECK (cantidad_inicial > 0),
    CHECK (cantidad_actual >= 0),
    CHECK (cantidad_actual <= cantidad_inicial),
    CHECK (fecha_vencimiento >= fecha_ingreso)
) ENGINE=InnoDB;

-- Movimientos de inventario
CREATE TABLE movimiento_stock (
    id_movimiento INT AUTO_INCREMENT PRIMARY KEY,
    id_lote INT NOT NULL,
    id_evento INT,
    tipo_movimiento VARCHAR(20) NOT NULL,
    cantidad DECIMAL(12,2) NOT NULL,
    fecha_movimiento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_lote) REFERENCES lote(id_lote),
    FOREIGN KEY (id_evento) REFERENCES evento(id_evento),
    CHECK (cantidad > 0)
) ENGINE=InnoDB;

-- Calculo de porciones
CREATE TABLE calculo_porciones (
    id_calculo INT AUTO_INCREMENT PRIMARY KEY,
    id_evento INT NOT NULL,
    id_insumo INT NOT NULL,
    cantidad_bruta DECIMAL(12,2) NOT NULL,
    costo_estimado DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (id_evento) REFERENCES evento(id_evento),
    FOREIGN KEY (id_insumo) REFERENCES insumo(id_insumo),
    CHECK (cantidad_bruta > 0),
    CHECK (costo_estimado >= 0)
) ENGINE=InnoDB;

-- Lista de compras
CREATE TABLE lista_compras (
    id_compra INT AUTO_INCREMENT PRIMARY KEY,
    id_evento INT NOT NULL,
    id_insumo INT NOT NULL,
    cantidad_faltante DECIMAL(12,2) NOT NULL,
    costo_total DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (id_evento) REFERENCES evento(id_evento),
    FOREIGN KEY (id_insumo) REFERENCES insumo(id_insumo),
    CHECK (cantidad_faltante > 0),
    CHECK (costo_total >= 0)
) ENGINE=InnoDB;

-- Sobrantes
CREATE TABLE sobrante (
    id_sobrante INT AUTO_INCREMENT PRIMARY KEY,
    id_evento INT NOT NULL,
    id_insumo INT NOT NULL,
    cantidad_preparada DECIMAL(12,2) NOT NULL,
    cantidad_sobrante DECIMAL(12,2) NOT NULL,
    destino VARCHAR(60) NOT NULL,
    FOREIGN KEY (id_evento) REFERENCES evento(id_evento),
    FOREIGN KEY (id_insumo) REFERENCES insumo(id_insumo),
    CHECK (cantidad_preparada > 0),
    CHECK (cantidad_sobrante >= 0),
    CHECK (cantidad_sobrante <= cantidad_preparada)
) ENGINE=InnoDB;

-- Roles iniciales
INSERT INTO rol (nombre_rol) VALUES
('Administrador'),
('Operativo');

-- Usuario administrador
INSERT INTO usuario (nombre, correo, password_hash, id_rol)
VALUES (
    'Admin General',
    'admin@catering.local',
    '$2y$12$lYw8yVHgf0skKUsjKHuQ2OMaidOlXiM5W4Mv1UgV4haRYIEav/Ta.',
    1
);

-- Categorias iniciales
INSERT INTO categoria (nombre) VALUES
('Proteínas'),
('Vegetales'),
('Granos'),
('Lácteos');

-- Unidades iniciales
INSERT INTO unidad (nombre, abreviatura) VALUES
('Gramo', 'g'),
('Unidad', 'und'),
('Mililitro', 'ml');

-- Insumos iniciales
INSERT INTO insumo
(nombre, id_categoria, id_unidad, precio_unitario, stock_minimo)
VALUES
('Arroz', 3, 1, 1.40, 2000),
('Pollo', 1, 1, 4.20, 1500),
('Zanahoria', 2, 1, 1.10, 700),
('Papa', 2, 1, 0.90, 1000),
('Leche', 4, 3, 1.20, 1000);

-- Lotes de demostracion
INSERT INTO lote
(id_insumo, cantidad_inicial, cantidad_actual, fecha_ingreso, fecha_vencimiento)
VALUES
(1, 8000, 8000, '2026-11-01', '2026-12-15'),
(2, 5000, 5000, '2026-11-01', '2026-12-12'),
(3, 3000, 3000, '2026-11-01', '2026-12-20'),
(4, 4500, 4500, '2026-11-01', '2026-12-25');

-- Recetas iniciales
INSERT INTO receta
(nombre, tamano_porcion, unidad_porcion, rendimiento_porcentaje)
VALUES
('Arroz con pollo', 250, 'g', 90),
('Papas y zanahorias', 180, 'g', 85),
('Puré de papa', 200, 'g', 90);

-- Ingredientes
INSERT INTO receta_ingrediente
(id_receta, id_insumo, cantidad_neta)
VALUES
(1, 1, 120),
(1, 2, 130),
(2, 3, 80),
(2, 4, 100),
(3, 4, 160),
(3, 5, 40);

-- Menus iniciales
INSERT INTO menu (nombre, descripcion)
VALUES
('Menú clásico', 'Arroz con pollo y guarnición'),
('Menú ejecutivo', 'Arroz con pollo acompañado de puré de papa');

-- Recetas de los menus
INSERT INTO menu_receta (id_menu, id_receta)
VALUES
(1, 1),
(1, 2),
(2, 1),
(2, 3);

-- Evento de demostracion
INSERT INTO evento
(id_usuario, nombre_cliente, correo_cliente, telefono_cliente,
fecha_evento, hora_evento, lugar, tipo_evento,
invitados_confirmados, id_menu, estado)
VALUES
(1, 'Cliente de ejemplo', 'cliente@ejemplo.test', '8888-8888',
'2026-12-18', '12:00', 'San José', 'Corporativo',
30, 1, 'cotizado');

COMMIT;

SHOW TABLES;