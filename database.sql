a -- Sistema de Recursos Humanos
-- Base de datos para gestión de solicitudes de empleados

CREATE DATABASE IF NOT EXISTS sistema_rh;
USE sistema_rh;

-- Tabla de empleados
CREATE TABLE empleados (
    num_ficha VARCHAR(20) PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    puesto VARCHAR(255) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    num_ficha VARCHAR(20) NOT NULL,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    tipo_usuario ENUM('admin', 'empleado', 'supervisor', 'revisor', 'rh', 'lean', 'seguridad') NOT NULL,
    email VARCHAR(255) NOT NULL,
    activo TINYINT(1) DEFAULT 1,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha)
);

-- Tabla de pases de entrada/salida
CREATE TABLE pases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    num_ficha VARCHAR(20) NOT NULL,
    nombre_empleado VARCHAR(255) NOT NULL,
    puesto VARCHAR(255) NOT NULL,
    tipo_pase ENUM('entrada', 'salida', 'entrada_salida') NOT NULL,
    es_propio TINYINT(1) DEFAULT 1,
    fecha_salida_programada DATETIME NULL,
    hora_salida_programada TIME NULL,
    fecha_entrada_programada DATETIME NULL,
    hora_entrada_programada TIME NULL,
    fecha_salida_real DATETIME NULL,
    fecha_entrada_real DATETIME NULL,
    motivo TEXT NOT NULL,
    estado ENUM('pendiente', 'activo', 'completado', 'rechazado') DEFAULT 'pendiente',
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha),
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de solicitudes de vacaciones
CREATE TABLE vacaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    num_ficha VARCHAR(20) NOT NULL,
    nombre_empleado VARCHAR(255) NOT NULL,
    puesto VARCHAR(255) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    comentarios TEXT,
    estado ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    motivo_rechazo TEXT NULL,
    aprobado_por VARCHAR(20) NULL,
    fecha_aprobacion TIMESTAMP NULL,
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha),
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de cambios de turno
CREATE TABLE cambios_turno (
    id INT AUTO_INCREMENT PRIMARY KEY,
    num_ficha VARCHAR(20) NOT NULL,
    nombre_empleado VARCHAR(255) NOT NULL,
    puesto VARCHAR(255) NOT NULL,
    turno_actual VARCHAR(100) NOT NULL,
    turno_nuevo VARCHAR(100) NOT NULL,
    fecha_cambio DATE NOT NULL,
    comentarios TEXT,
    estado ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    motivo_rechazo TEXT NULL,
    aprobado_por VARCHAR(20) NULL,
    fecha_aprobacion TIMESTAMP NULL,
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha),
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de préstamos
CREATE TABLE prestamos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    num_ficha VARCHAR(20) NOT NULL,
    nombre_empleado VARCHAR(255) NOT NULL,
    puesto VARCHAR(255) NOT NULL,
    cantidad_solicitada DECIMAL(10,2) NOT NULL,
    motivo TEXT NOT NULL,
    estado_rh ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    estado_gerencia ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    estado_final ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    motivo_rechazo_rh TEXT NULL,
    motivo_rechazo_gerencia TEXT NULL,
    aprobado_rh_por VARCHAR(20) NULL,
    fecha_aprobacion_rh TIMESTAMP NULL,
    aprobado_gerencia_por VARCHAR(20) NULL,
    fecha_aprobacion_gerencia TIMESTAMP NULL,
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha),
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de bajas
CREATE TABLE bajas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    num_ficha VARCHAR(20) NOT NULL,
    nombre_empleado VARCHAR(255) NOT NULL,
    puesto VARCHAR(255) NOT NULL,
    motivo_baja TEXT NOT NULL,
    fecha_efectiva DATE NOT NULL,
    evidencia VARCHAR(255) NULL,
    estado_gerencia ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    estado_rh ENUM('pendiente', 'informado') DEFAULT 'pendiente',
    motivo_rechazo TEXT NULL,
    aprobado_por VARCHAR(20) NULL,
    fecha_aprobacion TIMESTAMP NULL,
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha),
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de altas
CREATE TABLE altas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    puesto_requerido VARCHAR(255) NOT NULL,
    caracteristicas TEXT NOT NULL,
    cantidad_personas INT NOT NULL,
    estado_gerencia ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    estado_rh ENUM('pendiente', 'informado') DEFAULT 'pendiente',
    motivo_rechazo TEXT NULL,
    aprobado_por VARCHAR(20) NULL,
    fecha_aprobacion TIMESTAMP NULL,
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de tiempo extra
CREATE TABLE tiempo_extra (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dia_inicio DATE NOT NULL,
    archivo_excel VARCHAR(255) NULL,
    estado_gerencia ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    estado_rh ENUM('pendiente', 'revisado') DEFAULT 'pendiente',
    motivo_rechazo TEXT NULL,
    aprobado_por VARCHAR(20) NULL,
    fecha_aprobacion TIMESTAMP NULL,
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de partidas de tiempo extra
CREATE TABLE tiempo_extra_partidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tiempo_extra_id INT NOT NULL,
    num_ficha VARCHAR(20) NOT NULL,
    nombre_empleado VARCHAR(255) NOT NULL,
    orden_trabajo VARCHAR(100) NOT NULL,
    estacion VARCHAR(100) NOT NULL,
    horas DECIMAL(4,2) NOT NULL,
    FOREIGN KEY (tiempo_extra_id) REFERENCES tiempo_extra(id),
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha)
);

-- Tabla de cambios de categoría
CREATE TABLE cambios_categoria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    num_ficha VARCHAR(20) NOT NULL,
    nombre_empleado VARCHAR(255) NOT NULL,
    puesto VARCHAR(255) NOT NULL,
    categoria_actual VARCHAR(255) NOT NULL,
    categoria_nueva VARCHAR(255) NOT NULL,
    motivo_cambio TEXT NOT NULL,
    estado_lean ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    estado_rh ENUM('pendiente', 'revisado') DEFAULT 'pendiente',
    motivo_rechazo TEXT NULL,
    aprobado_por VARCHAR(20) NULL,
    fecha_aprobacion TIMESTAMP NULL,
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha),
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de permisos de ausentismo
CREATE TABLE permisos_ausentismo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    num_ficha VARCHAR(20) NOT NULL,
    nombre_empleado VARCHAR(255) NOT NULL,
    puesto VARCHAR(255) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    motivo TEXT NOT NULL,
    evidencia VARCHAR(255) NOT NULL,
    con_goce_sueldo TINYINT(1) DEFAULT 1,
    estado ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    motivo_rechazo TEXT NULL,
    aprobado_por VARCHAR(20) NULL,
    fecha_aprobacion TIMESTAMP NULL,
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha),
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de tiempo por tiempo
CREATE TABLE tiempo_por_tiempo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    evidencia VARCHAR(255) NULL,
    estado ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    motivo_rechazo TEXT NULL,
    aprobado_por VARCHAR(20) NULL,
    fecha_aprobacion TIMESTAMP NULL,
    generado_por VARCHAR(20) NOT NULL,
    fecha_solicitud TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generado_por) REFERENCES empleados(num_ficha)
);

-- Tabla de partidas de tiempo por tiempo
CREATE TABLE tiempo_por_tiempo_partidas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tiempo_por_tiempo_id INT NOT NULL,
    num_ficha VARCHAR(20) NOT NULL,
    nombre_empleado VARCHAR(255) NOT NULL,
    estacion VARCHAR(100) NOT NULL,
    orden_trabajo VARCHAR(100) NOT NULL,
    estado ENUM('pendiente', 'aprobado', 'rechazado') DEFAULT 'pendiente',
    motivo_rechazo TEXT NULL,
    FOREIGN KEY (tiempo_por_tiempo_id) REFERENCES tiempo_por_tiempo(id),
    FOREIGN KEY (num_ficha) REFERENCES empleados(num_ficha)
);

-- Insertar datos de prueba
INSERT INTO empleados (num_ficha, nombre, puesto) VALUES
('001', 'Juan Pérez García', 'Supervisor de Producción'),
('002', 'María González López', 'Operador de Máquina'),
('003', 'Carlos Rodríguez Martín', 'Técnico de Mantenimiento'),
('004', 'Ana Fernández Ruiz', 'Analista de RH'),
('005', 'Luis Torres Sánchez', 'Gerente de Operaciones'),
('006', 'Elena Morales Castro', 'Guardia de Seguridad');

INSERT INTO usuarios (num_ficha, username, password, tipo_usuario, email) VALUES
('001', 'jperez', 'admin123', 'supervisor', 'jperez@empresa.com'),
('004', 'agonzalez', 'rh123', 'rh', 'agonzalez@empresa.com'),
('005', 'ltorres', 'gerente123', 'revisor', 'ltorres@empresa.com'),
('006', 'emorales', 'seguridad123', 'seguridad', 'emorales@empresa.com');