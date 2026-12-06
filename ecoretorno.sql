-- EcoRetorno CR - Script de la base de datos (MySQL / MariaDB de XAMPP)
-- Como usarlo: phpMyAdmin > pestaña "Importar" > elegir este archivo > Continuar.

DROP DATABASE IF EXISTS ecoretorno_cr;
CREATE DATABASE ecoretorno_cr CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE ecoretorno_cr;

-- 1. Municipalidades (quien administra cada maquina)
CREATE TABLE municipalidades (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nombre    VARCHAR(60) NOT NULL,
    provincia VARCHAR(30) NOT NULL
);

-- 2. Maquinas de reciclaje
CREATE TABLE maquinas (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    municipalidad_id  INT NOT NULL,
    ubicacion         VARCHAR(100) NOT NULL,
    estado            VARCHAR(20) NOT NULL DEFAULT 'Activa',
    FOREIGN KEY (municipalidad_id) REFERENCES municipalidades(id)
);

-- 3. Materiales que se reciclan y lo que paga cada uno
CREATE TABLE materiales (
    id      INT AUTO_INCREMENT PRIMARY KEY,
    nombre  VARCHAR(50) NOT NULL UNIQUE,
    valor   INT NOT NULL
);

-- 4. Usuarios (ciudadanos y administradores, se distinguen por el rol)
CREATE TABLE usuarios (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(80)  NOT NULL,
    correo      VARCHAR(100) NOT NULL UNIQUE,
    telefono    VARCHAR(20)  NOT NULL,
    contrasena  VARCHAR(255) NOT NULL,
    codigo_qr   VARCHAR(20)  NOT NULL UNIQUE,
    saldo       INT NOT NULL DEFAULT 0,
    rol         VARCHAR(20)  NOT NULL DEFAULT 'ciudadano',
    creado_en   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 5. Depositos (cada vez que alguien recicla en una maquina)
CREATE TABLE depositos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    maquina_id  INT NULL,
    material_id INT NOT NULL,
    cantidad    INT NOT NULL,
    recompensa  INT NOT NULL,
    fecha       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id)  REFERENCES usuarios(id),
    FOREIGN KEY (maquina_id)  REFERENCES maquinas(id),
    FOREIGN KEY (material_id) REFERENCES materiales(id)
);

-- 6. Solicitudes de retiro del dinero acumulado
CREATE TABLE solicitudes_retiro (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT NOT NULL,
    metodo      VARCHAR(30)  NOT NULL,
    destino     VARCHAR(100) NOT NULL,
    monto       INT NOT NULL,
    estado      VARCHAR(20) NOT NULL DEFAULT 'Pendiente',
    fecha       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
);

-- ---------- Datos iniciales ----------
INSERT INTO municipalidades (nombre, provincia) VALUES
 ('Municipalidad de Cartago', 'Cartago'),
 ('Municipalidad de Paraíso', 'Cartago'),
 ('Municipalidad de San José', 'San José'),
 ('Municipalidad de Heredia', 'Heredia'),
 ('Municipalidad de Liberia', 'Guanacaste');

INSERT INTO maquinas (municipalidad_id, ubicacion, estado) VALUES
 (1, 'Parque Central de Cartago', 'Activa'),
 (2, 'Parque de Paraíso', 'Activa'),
 (3, 'Parque La Sabana, Sabana Sur', 'Activa'),
 (4, 'Mercado Municipal de Heredia', 'Próximamente'),
 (5, 'Parque Central de Liberia', 'Inactiva');

INSERT INTO materiales (nombre, valor) VALUES
 ('Botella plastica PET', 25),
 ('Lata de aluminio', 30),
 ('Botella de vidrio', 20);

-- Administrador de prueba. Correo: carlos.prueba@example.com  Contrasena: Admin12345
INSERT INTO usuarios (nombre, correo, telefono, contrasena, codigo_qr, saldo, rol) VALUES
 ('Administrador Ecoretorno', 'carlos.prueba@example.com', '22222222', '$2y$10$UakrEJMzmrbZwY7JFJlmo.AH1jJwCM4w2kcnSrZ9el.pq85ZGUpHC', 'ECR-ADMIN001', 0, 'admin');
