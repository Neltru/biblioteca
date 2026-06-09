-- ============================================================
-- Sistema de Gestión de Biblioteca Universitaria
-- Universidad Tecnológica del Pacífico
-- Schema: biblioteca_db
-- ============================================================

-- Crear base de datos (ejecutar como superuser)
-- CREATE DATABASE biblioteca_db ENCODING 'UTF8' LC_COLLATE 'es_PE.UTF-8' LC_CTYPE 'es_PE.UTF-8';

-- Conectar a la base de datos antes de ejecutar el resto
-- \c biblioteca_db

-- Eliminar tablas si existen (para re-ejecución limpia)
DROP TABLE IF EXISTS prestamos CASCADE;
DROP TABLE IF EXISTS libros CASCADE;
DROP TABLE IF EXISTS estudiantes CASCADE;
DROP TABLE IF EXISTS autores CASCADE;
DROP TABLE IF EXISTS categorias CASCADE;
DROP TABLE IF EXISTS usuarios CASCADE;

-- ============================================================
-- TABLA: usuarios
-- ============================================================
CREATE TABLE usuarios (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol VARCHAR(20) NOT NULL DEFAULT 'bibliotecario' CHECK (rol IN ('admin', 'bibliotecario')),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLA: categorias
-- ============================================================
CREATE TABLE categorias (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLA: autores
-- ============================================================
CREATE TABLE autores (
    id SERIAL PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    nacionalidad VARCHAR(100),
    biografia TEXT,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLA: libros
-- ============================================================
CREATE TABLE libros (
    id SERIAL PRIMARY KEY,
    isbn VARCHAR(20) UNIQUE,
    titulo VARCHAR(255) NOT NULL,
    id_autor INTEGER NOT NULL REFERENCES autores(id) ON DELETE RESTRICT,
    id_categoria INTEGER NOT NULL REFERENCES categorias(id) ON DELETE RESTRICT,
    anio_publicacion INTEGER,
    editorial VARCHAR(150),
    descripcion TEXT,
    cantidad_total INTEGER NOT NULL DEFAULT 1 CHECK (cantidad_total >= 0),
    cantidad_disponible INTEGER NOT NULL DEFAULT 1 CHECK (cantidad_disponible >= 0),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLA: estudiantes
-- ============================================================
CREATE TABLE estudiantes (
    id SERIAL PRIMARY KEY,
    codigo VARCHAR(20) UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    carrera VARCHAR(150) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    telefono VARCHAR(20),
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- TABLA: prestamos
-- ============================================================
CREATE TABLE prestamos (
    id SERIAL PRIMARY KEY,
    id_libro INTEGER NOT NULL REFERENCES libros(id) ON DELETE RESTRICT,
    id_estudiante INTEGER NOT NULL REFERENCES estudiantes(id) ON DELETE RESTRICT,
    id_usuario INTEGER NOT NULL REFERENCES usuarios(id) ON DELETE RESTRICT,
    fecha_prestamo DATE NOT NULL DEFAULT CURRENT_DATE,
    fecha_devolucion_esperada DATE NOT NULL,
    fecha_devolucion_real DATE,
    estado VARCHAR(20) NOT NULL DEFAULT 'activo' CHECK (estado IN ('activo', 'devuelto', 'vencido')),
    observaciones TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================
-- ÍNDICES para mejorar rendimiento
-- ============================================================
CREATE INDEX idx_libros_autor ON libros(id_autor);
CREATE INDEX idx_libros_categoria ON libros(id_categoria);
CREATE INDEX idx_libros_disponible ON libros(cantidad_disponible);
CREATE INDEX idx_prestamos_libro ON prestamos(id_libro);
CREATE INDEX idx_prestamos_estudiante ON prestamos(id_estudiante);
CREATE INDEX idx_prestamos_estado ON prestamos(estado);
CREATE INDEX idx_prestamos_fecha ON prestamos(fecha_prestamo);

-- ============================================================
-- FUNCIÓN: actualizar updated_at automáticamente
-- ============================================================
CREATE OR REPLACE FUNCTION actualizar_timestamp()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trigger_libros_updated_at
    BEFORE UPDATE ON libros
    FOR EACH ROW EXECUTE FUNCTION actualizar_timestamp();

CREATE TRIGGER trigger_usuarios_updated_at
    BEFORE UPDATE ON usuarios
    FOR EACH ROW EXECUTE FUNCTION actualizar_timestamp();

-- ============================================================
-- VISTA: préstamos activos con información completa
-- ============================================================
CREATE VIEW vista_prestamos_activos AS
SELECT
    p.id,
    p.fecha_prestamo,
    p.fecha_devolucion_esperada,
    p.estado,
    l.titulo AS libro_titulo,
    l.isbn,
    e.codigo AS estudiante_codigo,
    e.nombre || ' ' || e.apellido AS estudiante_nombre,
    e.carrera,
    u.nombre AS usuario_registro,
    CASE
        WHEN p.fecha_devolucion_esperada < CURRENT_DATE AND p.estado = 'activo'
        THEN TRUE ELSE FALSE
    END AS vencido
FROM prestamos p
JOIN libros l ON p.id_libro = l.id
JOIN estudiantes e ON p.id_estudiante = e.id
JOIN usuarios u ON p.id_usuario = u.id
WHERE p.estado = 'activo';

-- ============================================================
-- VISTA: libros disponibles con info completa
-- ============================================================
CREATE VIEW vista_libros_disponibles AS
SELECT
    l.id,
    l.isbn,
    l.titulo,
    a.nombre || ' ' || a.apellido AS autor,
    c.nombre AS categoria,
    l.anio_publicacion,
    l.editorial,
    l.cantidad_total,
    l.cantidad_disponible
FROM libros l
JOIN autores a ON l.id_autor = a.id
JOIN categorias c ON l.id_categoria = c.id
WHERE l.activo = TRUE AND l.cantidad_disponible > 0;

COMMENT ON TABLE usuarios IS 'Usuarios del sistema (admin/bibliotecarios)';
COMMENT ON TABLE libros IS 'Catálogo de libros de la biblioteca';
COMMENT ON TABLE estudiantes IS 'Estudiantes registrados para préstamos';
COMMENT ON TABLE prestamos IS 'Registro de préstamos y devoluciones';
