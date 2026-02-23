-- Base de datos: bazar_andy
CREATE DATABASE IF NOT EXISTS bazar_andy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bazar_andy;

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de categorías
CREATE TABLE categorias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT,
    activo TINYINT(1) DEFAULT 1
);

-- Tabla de productos
CREATE TABLE productos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    categoria_id INT NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    tipo VARCHAR(50) NOT NULL, -- 'ram', 'ssd_sata', 'nvme_m2', 'hdd', 'dispositivo'
    capacidad VARCHAR(50), -- Para almacenamiento
    cantidad INT NOT NULL DEFAULT 0,
    precio DECIMAL(10,2) NOT NULL,
    estado ENUM('nuevo', 'usado') DEFAULT 'nuevo',
    vida_util INT DEFAULT 100, -- Para HDDs (0-100%)
    numero_serie VARCHAR(100),
    marca VARCHAR(100),
    modelo VARCHAR(100),
    procesador VARCHAR(100),
    ram VARCHAR(50),
    almacenamiento VARCHAR(100),
    notas TEXT,
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

-- Tabla de dispositivos (laptops y PCs)
CREATE TABLE dispositivos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(200) NOT NULL,
    tipo ENUM('laptop', 'pc_escritorio') NOT NULL,
    marca VARCHAR(100) NOT NULL,
    modelo VARCHAR(100) NOT NULL,
    procesador VARCHAR(200) NOT NULL,
    memoria_ram VARCHAR(100) NOT NULL,
    almacenamiento_tipo ENUM('m2', 'sata', 'hibrido') NOT NULL,
    almacenamiento_detalle TEXT,
    expansion_discos TINYINT(1) DEFAULT 0, -- Permite 2 discos
    tarjeta_grafica VARCHAR(200),
    precio_actual DECIMAL(10,2) NOT NULL,
    precio_remate DECIMAL(10,2),
    disponibilidad ENUM('disponible', 'vendido', 'reparacion', 'reservado') DEFAULT 'disponible',
    numero_serie VARCHAR(100),
    estado_general TEXT,
    defectos_esteticos TEXT,
    faltantes TEXT,
    especificaciones_adicionales TEXT,
    imagenes TEXT, -- URLs de imágenes separadas por comas
    notas TEXT,
    activo TINYINT(1) DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabla de clientes
CREATE TABLE clientes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(200) NOT NULL,
    telefono VARCHAR(20),
    email VARCHAR(100),
    direccion TEXT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de ventas
CREATE TABLE ventas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    folio VARCHAR(20) UNIQUE NOT NULL,
    cliente_id INT,
    cliente_nombre VARCHAR(200),
    cliente_telefono VARCHAR(20),
    subtotal DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    atendido_por VARCHAR(100) DEFAULT 'Andy',
    fecha_venta TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id)
);

-- Tabla de detalle de ventas
CREATE TABLE detalle_ventas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    venta_id INT NOT NULL,
    producto_id INT NOT NULL,
    producto_nombre VARCHAR(200) NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (venta_id) REFERENCES ventas(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- Tabla de reparaciones
CREATE TABLE reparaciones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    folio VARCHAR(20) UNIQUE NOT NULL,
    cliente_nombre VARCHAR(200) NOT NULL,
    cliente_telefono VARCHAR(20) NOT NULL,
    equipo VARCHAR(200) NOT NULL,
    problema_reportado TEXT NOT NULL,
    diagnostico TEXT,
    costo DECIMAL(10,2) DEFAULT 0,
    total_cobrado DECIMAL(10,2) DEFAULT 0,
    estado ENUM('pendiente', 'en_proceso', 'finalizado', 'entregado') DEFAULT 'pendiente',
    fecha_ingreso TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_finalizacion TIMESTAMP NULL,
    fecha_entrega TIMESTAMP NULL,
    notas TEXT,
    -- Campos adicionales detallados
    estado_general_equipo TEXT,
    como_se_recibio TEXT,
    mantenimiento_realizado TEXT,
    errores_fallas_detectadas TEXT,
    defectos_esteticos TEXT,
    faltantes TEXT,
    observaciones_tecnicas TEXT,
    tiempo_estimado_horas INT,
    prioridad ENUM('baja', 'media', 'alta', 'urgente') DEFAULT 'media'
);

-- Tabla de componentes utilizados en reparaciones
CREATE TABLE reparacion_componentes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    reparacion_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (reparacion_id) REFERENCES reparaciones(id) ON DELETE CASCADE,
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);

-- Tabla de movimientos de inventario
CREATE TABLE movimientos_inventario (
    id INT PRIMARY KEY AUTO_INCREMENT,
    producto_id INT NOT NULL,
    tipo ENUM('entrada', 'salida', 'ajuste') NOT NULL,
    cantidad INT NOT NULL,
    cantidad_anterior INT NOT NULL,
    cantidad_nueva INT NOT NULL,
    motivo VARCHAR(200) NOT NULL,
    referencia_id INT, -- ID de venta o reparación
    referencia_tipo ENUM('venta', 'reparacion', 'ajuste'),
    usuario_id INT NOT NULL,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (producto_id) REFERENCES productos(id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- Insertar datos iniciales
INSERT INTO usuarios (nombre, usuario, password) VALUES 
('Andy', 'andy', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); -- password: password

INSERT INTO categorias (nombre, descripcion) VALUES 
('Memorias RAM', 'Memorias DDR3 y DDR4'),
('Almacenamiento SSD SATA', 'Discos SSD con interfaz SATA'),
('Almacenamiento NVMe M.2', 'Discos NVMe con interfaz M.2'),
('Discos Duros HDD', 'Discos duros mecánicos'),
('Laptops', 'Laptops completas'),
('PCs de Escritorio', 'Computadoras de escritorio completas');

-- Insertar productos de ejemplo
INSERT INTO productos (categoria_id, nombre, tipo, capacidad, cantidad, precio, estado, vida_util, notas) VALUES 
(1, 'Memoria RAM DDR4 16GB', 'ram', '16GB', 10, 1200.00, 'nuevo', NULL, 'Memoria DDR4 2400MHz'),
(1, 'Memoria RAM DDR4 4GB', 'ram', '4GB', 15, 400.00, 'nuevo', NULL, 'Memoria DDR4 2400MHz'),
(1, 'Memoria RAM DDR3 8GB', 'ram', '8GB', 8, 600.00, 'usado', NULL, 'Memoria DDR3 1600MHz'),
(2, 'SSD SATA 240GB', 'ssd_sata', '240GB', 12, 800.00, 'nuevo', NULL, 'SSD SATA III 6Gb/s'),
(2, 'SSD SATA 480GB', 'ssd_sata', '480GB', 6, 1200.00, 'nuevo', NULL, 'SSD SATA III 6Gb/s'),
(3, 'NVMe M.2 512GB', 'nvme_m2', '512GB', 5, 1500.00, 'nuevo', NULL, 'NVMe PCIe 3.0'),
(4, 'HDD 1TB', 'hdd', '1TB', 8, 900.00, 'usado', 85, 'Disco duro mecánico 7200 RPM');

-- Insertar dispositivos de ejemplo
INSERT INTO dispositivos (nombre, tipo, marca, modelo, procesador, memoria_ram, almacenamiento_tipo, almacenamiento_detalle, expansion_discos, tarjeta_grafica, precio_actual, precio_remate, disponibilidad, estado_general, defectos_esteticos, faltantes, especificaciones_adicionales) VALUES 
('Laptop HP Pavilion 15', 'laptop', 'HP', 'Pavilion 15-eh1001la', 'AMD Ryzen 5 5500U 2.1GHz', '8GB DDR4 (1x8GB)', 'm2', 'SSD NVMe 256GB M.2 + Slot SATA libre', 1, 'AMD Radeon Graphics integrada', 12500.00, 11000.00, 'disponible', 'Excelente estado general, funciona perfectamente', 'Rayones menores en la tapa', 'Ninguno', 'Pantalla 15.6" Full HD, Teclado retroiluminado, WiFi 6, Bluetooth 5.0'),

('Laptop Lenovo ThinkPad E14', 'laptop', 'Lenovo', 'ThinkPad E14 Gen 2', 'Intel Core i5-1135G7 2.4GHz', '16GB DDR4 (2x8GB)', 'hibrido', 'SSD NVMe 512GB M.2 + HDD 1TB SATA', 1, 'Intel Iris Xe Graphics', 18500.00, 16500.00, 'disponible', 'Muy buen estado, uso empresarial', 'Desgaste normal en teclas', 'Cargador original', 'Pantalla 14" Full HD IPS, Teclado con TrackPoint, Lector de huellas'),

('Laptop ASUS ROG Strix G15', 'laptop', 'ASUS', 'ROG Strix G15 G513', 'AMD Ryzen 7 5800H 3.2GHz', '32GB DDR4 (2x16GB)', 'm2', 'SSD NVMe 1TB M.2 (slot adicional libre)', 1, 'NVIDIA GeForce RTX 3060 6GB', 28500.00, 25000.00, 'disponible', 'Excelente estado, ideal para gaming', 'Ninguno visible', 'Ninguno', 'Pantalla 15.6" 144Hz Full HD, Teclado RGB, WiFi 6, Sistema de refrigeración ROG'),

('Laptop Dell Inspiron 3505', 'laptop', 'Dell', 'Inspiron 3505', 'AMD Ryzen 3 3250U 2.6GHz', '4GB DDR4 (1x4GB)', 'sata', 'HDD 1TB SATA (slot M.2 disponible)', 1, 'AMD Radeon Graphics integrada', 8500.00, 7200.00, 'disponible', 'Buen estado general, ideal para oficina', 'Rayones leves en la base', 'Tornillo de la tapa inferior', 'Pantalla 15.6" HD, WiFi, Bluetooth, Webcam HD'),

('Laptop MacBook Air M1', 'laptop', 'Apple', 'MacBook Air M1 2020', 'Apple M1 8-core CPU', '8GB RAM unificada', 'm2', 'SSD 256GB (no expandible)', 0, 'Apple M1 GPU 7-core', 22000.00, 19500.00, 'reparacion', 'Buen estado general, problema con carga', 'Rayones en la tapa', 'Cargador MagSafe', 'Pantalla 13.3" Retina, Teclado Magic Keyboard, Touch ID');

-- Insertar reparaciones de ejemplo
INSERT INTO reparaciones (folio, cliente_nombre, cliente_telefono, equipo, problema_reportado, estado, estado_general_equipo, como_se_recibio, errores_fallas_detectadas, defectos_esteticos, faltantes, prioridad) VALUES 
('R-20241201-0001', 'María González', '555-0123', 'Laptop HP Pavilion 15', 'No enciende, se escucha el ventilador pero pantalla negra', 'en_proceso', 'Estado físico bueno, sin golpes evidentes', 'Cliente reporta que dejó de funcionar después de una actualización de Windows', 'Posible falla en RAM o problema de video. Ventilador funciona correctamente', 'Rayones menores en la tapa, desgaste normal en teclas', 'Cargador original (cliente lo conserva)', 'media'),

('R-20241201-0002', 'Carlos Rodríguez', '555-0456', 'Laptop Lenovo ThinkPad T480', 'Sobrecalentamiento y apagado automático', 'pendiente', 'Equipo con signos de uso intensivo', 'Cliente menciona que se calienta mucho durante trabajo pesado', 'Ventiladores hacen ruido excesivo, posible acumulación de polvo', 'Desgaste en el touchpad, teclas brillosas por uso', 'Ninguno', 'alta'),

('R-20241201-0003', 'Ana Martínez', '555-0789', 'Laptop ASUS VivoBook 15', 'Pantalla con líneas verticales', 'finalizado', 'Estado general bueno', 'Pantalla presenta líneas de colores intermitentes', 'Cable flex de pantalla dañado, reemplazado exitosamente', 'Esquina superior derecha con pequeño golpe', 'Tornillos de la bisagra (2 piezas)', 'baja');

-- Crear índices para mejor rendimiento
CREATE INDEX idx_productos_categoria ON productos(categoria_id);
CREATE INDEX idx_productos_tipo ON productos(tipo);
CREATE INDEX idx_ventas_fecha ON ventas(fecha_venta);
CREATE INDEX idx_reparaciones_estado ON reparaciones(estado);
CREATE INDEX idx_movimientos_producto ON movimientos_inventario(producto_id);
CREATE INDEX idx_movimientos_fecha ON movimientos_inventario(fecha);