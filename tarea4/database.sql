-- =====================================================
-- SISTEMA POS PAPELERÍA CARPIO - BASE DE DATOS COMPLETA
-- =====================================================

-- INSTRUCCIONES DE INSTALACIÓN:
-- 1. Abrir phpMyAdmin: http://localhost/phpmyadmin
-- 2. Crear base de datos 'papeleria_carpio' 
-- 3. Seleccionar la base de datos
-- 4. Importar este archivo SQL completo
-- 5. Acceder al sistema: http://localhost/tarea4/login.php
-- 6. Usuario: admin | Password: admin123

CREATE DATABASE IF NOT EXISTS papeleria_carpio;
USE papeleria_carpio;

-- Tabla de roles
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE,
    descripcion TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar roles por defecto
INSERT INTO roles (nombre, descripcion) VALUES 
('administrador', 'Administrador del sistema con acceso completo'),
('cajero', 'Cajero con acceso a POS y gestión de clientes');

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    telefono VARCHAR(20),
    rol_id INT NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (rol_id) REFERENCES roles(id)
);

-- Crear usuario administrador por defecto (password: admin123)
INSERT INTO usuarios (username, password, nombre, apellido, email, rol_id) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador', 'Sistema', 'admin@papeleriacarpio.com', 1);

-- Tabla de productos
CREATE TABLE productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(200) NOT NULL,
    descripcion TEXT,
    precio_compra DECIMAL(10,2) DEFAULT 0.00,
    precio_venta DECIMAL(10,2) NOT NULL,
    stock_actual INT DEFAULT 0,
    stock_minimo INT DEFAULT 0,
    categoria VARCHAR(100),
    activo BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Productos de ejemplo
INSERT INTO productos (sku, nombre, precio_venta, stock_actual, categoria) VALUES 
('PAPEL-A4-500', 'Papel Bond A4 - Resma 500 hojas', 8.50, 100, 'Papelería'),
('LAPIZ-HB-12', 'Lápices HB - Caja 12 unidades', 3.75, 50, 'Escritura'),
('BOLIGRAFO-AZUL', 'Bolígrafo azul Bic', 0.85, 200, 'Escritura'),
('CUADERNO-100H', 'Cuaderno universitario 100 hojas', 2.25, 75, 'Cuadernos'),
('GRAPADORA-STD', 'Grapadora estándar', 12.00, 25, 'Oficina');

-- Tabla de clientes
CREATE TABLE clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_identificacion ENUM('cedula', 'ruc') NOT NULL,
    identificacion VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(200) NOT NULL,
    email VARCHAR(100),
    telefono VARCHAR(20),
    direccion TEXT,
    activo BOOLEAN DEFAULT TRUE,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Clientes de ejemplo
INSERT INTO clientes (tipo_identificacion, identificacion, nombre, email) VALUES 
('cedula', '1234567890', 'Juan Pérez', 'juan.perez@email.com'),
('ruc', '1234567890001', 'Empresa ABC S.A.', 'facturacion@empresaabc.com');

-- Tabla de ventas
CREATE TABLE ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero_factura VARCHAR(20) NOT NULL UNIQUE,
    cliente_id INT NOT NULL,
    usuario_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    iva DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    descuento DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL,
    metodo_pago ENUM('efectivo', 'tarjeta_credito', 'tarjeta_debito', 'transferencia') NOT NULL,
    monto_pagado DECIMAL(10,2) NOT NULL,
    cambio DECIMAL(10,2) DEFAULT 0.00,
    estado ENUM('pendiente', 'completada', 'cancelada') DEFAULT 'completada',
    email_enviado BOOLEAN DEFAULT FALSE,
    fecha_venta TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Tabla de detalle de ventas
CREATE TABLE detalle_ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- Tabla para log de movimientos de stock
CREATE TABLE movimientos_stock (
    id INT AUTO_INCREMENT PRIMARY KEY,
    producto_id INT NOT NULL,
    tipo_movimiento ENUM('entrada', 'salida', 'ajuste') NOT NULL,
    cantidad INT NOT NULL,
    stock_anterior INT NOT NULL,
    stock_nuevo INT NOT NULL,
    motivo VARCHAR(200),
    usuario_id INT,
    venta_id INT NULL,
    fecha_movimiento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (producto_id) REFERENCES productos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
    FOREIGN KEY (venta_id) REFERENCES ventas(id)
);

-- Tabla de configuración del sistema
CREATE TABLE configuracion (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(100) NOT NULL UNIQUE,
    valor TEXT NOT NULL,
    descripcion TEXT,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Configuraciones por defecto
INSERT INTO configuracion (clave, valor, descripcion) VALUES 
('empresa_nombre', 'Papelería Carpio', 'Nombre de la empresa'),
('empresa_ruc', '1234567890001', 'RUC de la empresa'),
('empresa_direccion', 'Av. Principal 123, Ciudad', 'Dirección de la empresa'),
('empresa_telefono', '02-234-5678', 'Teléfono de la empresa'),
('empresa_email', 'info@papeleriacarpio.com', 'Email de la empresa'),
('iva_porcentaje', '12', 'Porcentaje de IVA'),
('smtp_host', '', 'Servidor SMTP para envío de emails'),
('smtp_port', '587', 'Puerto SMTP'),
('smtp_user', '', 'Usuario SMTP'),
('smtp_password', '', 'Contraseña SMTP'),
('prefijo_factura', 'FC-', 'Prefijo para números de factura');

-- Índices para optimizar consultas
CREATE INDEX idx_productos_sku ON productos(sku);
CREATE INDEX idx_productos_nombre ON productos(nombre);
CREATE INDEX idx_clientes_identificacion ON clientes(identificacion);
CREATE INDEX idx_ventas_fecha ON ventas(fecha_venta);
CREATE INDEX idx_ventas_usuario ON ventas(usuario_id);
CREATE INDEX idx_detalle_venta ON detalle_ventas(venta_id);