-- ============================================================
-- Datos semilla para Sistema de Biblioteca Universitaria
-- Universidad Tecnológica del Pacífico
-- ============================================================

-- ============================================================
-- USUARIOS (password: Admin123! para todos en desarrollo)
-- Hash generado con password_hash('Admin123!', PASSWORD_BCRYPT)
-- ============================================================
INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES
('Administrador Sistema', 'admin@utpacífico.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('María González', 'mgonzalez@utpacifico.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bibliotecario'),
('Carlos Mendoza', 'cmendoza@utpacifico.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'bibliotecario');

-- ============================================================
-- CATEGORÍAS
-- ============================================================
INSERT INTO categorias (nombre, descripcion) VALUES
('Ingeniería de Software', 'Libros sobre desarrollo de software, programación y arquitecturas'),
('Redes y Comunicaciones', 'Libros sobre redes de computadoras y telecomunicaciones'),
('Bases de Datos', 'Libros sobre gestión y diseño de bases de datos'),
('Inteligencia Artificial', 'Libros sobre IA, machine learning y ciencia de datos'),
('Matemáticas', 'Libros de álgebra, cálculo, estadística y matemáticas discretas'),
('Física', 'Libros de física general y aplicada'),
('Administración', 'Libros de gestión empresarial y administración'),
('Ciencias Básicas', 'Libros de biología, química y ciencias naturales'),
('Idiomas', 'Libros y diccionarios de idiomas'),
('Literatura', 'Novelas, ensayos y obras literarias');

-- ============================================================
-- AUTORES
-- ============================================================
INSERT INTO autores (nombre, apellido, nacionalidad) VALUES
('Robert C.', 'Martin', 'Estadounidense'),
('Andrew S.', 'Tanenbaum', 'Estadounidense'),
('Thomas H.', 'Cormen', 'Estadounidense'),
('Martin', 'Fowler', 'Británico'),
('Eric', 'Evans', 'Estadounidense'),
('Donald E.', 'Knuth', 'Estadounidense'),
('Jeff', 'Forristal', 'Estadounidense'),
('Abraham', 'Silberschatz', 'Estadounidense'),
('Stuart J.', 'Russell', 'Británico'),
('Peter', 'Norvig', 'Estadounidense'),
('James', 'Gosling', 'Canadiense'),
('Bjarne', 'Stroustrup', 'Danés'),
('Dennis M.', 'Ritchie', 'Estadounidense'),
('Linus', 'Torvalds', 'Finlandés'),
('Grace', 'Hopper', 'Estadounidense');

-- ============================================================
-- LIBROS
-- ============================================================
INSERT INTO libros (isbn, titulo, id_autor, id_categoria, anio_publicacion, editorial, descripcion, cantidad_total, cantidad_disponible) VALUES
('978-0132350884', 'Clean Code: A Handbook of Agile Software Craftsmanship', 1, 1, 2008, 'Prentice Hall', 'Guía para escribir código limpio y mantenible', 3, 3),
('978-0134685991', 'Clean Architecture', 1, 1, 2017, 'Prentice Hall', 'Principios de arquitectura de software limpia', 2, 2),
('978-0132126953', 'Computer Networks', 2, 2, 2010, 'Pearson', 'Fundamentos de redes de computadoras', 4, 4),
('978-0262033848', 'Introduction to Algorithms', 3, 1, 2009, 'MIT Press', 'El libro de referencia en algoritmos y estructuras de datos', 2, 2),
('978-0321125217', 'Domain-Driven Design', 5, 1, 2003, 'Addison-Wesley', 'Diseño orientado al dominio para software complejo', 2, 2),
('978-0201633610', 'Design Patterns: Elements of Reusable OO Software', 4, 1, 1994, 'Addison-Wesley', 'Los 23 patrones de diseño clásicos (Gang of Four)', 3, 3),
('978-0073523323', 'Database System Concepts', 8, 3, 2010, 'McGraw-Hill', 'Conceptos fundamentales de sistemas de bases de datos', 5, 5),
('978-0136042594', 'Artificial Intelligence: A Modern Approach', 9, 4, 2009, 'Prentice Hall', 'El texto estándar en inteligencia artificial', 3, 3),
('978-0201896831', 'The Art of Computer Programming Vol. 1', 6, 1, 1997, 'Addison-Wesley', 'Obra maestra sobre algoritmos fundamentales', 1, 1),
('978-0471117094', 'Redes de Computadoras', 2, 2, 2003, 'Pearson', 'Introducción a las redes de computadoras en español', 3, 3),
('978-0596007126', 'Head First Design Patterns', 4, 1, 2004, 'O''Reilly Media', 'Aprendizaje de patrones de diseño de forma visual', 2, 2),
('978-0321200686', 'Refactoring: Improving the Design of Existing Code', 4, 1, 2018, 'Addison-Wesley', 'Técnicas de refactorización de código', 2, 2),
('978-0137081073', 'The Pragmatic Programmer', 1, 1, 2019, 'Addison-Wesley', 'De aprendiz a maestro en programación', 3, 3),
('978-0201485677', 'The Mythical Man-Month', 3, 1, 1995, 'Addison-Wesley', 'Ensayos sobre ingeniería de software', 2, 2),
('978-0132678209', 'Operating Systems: Modern Approach', 2, 2, 2014, 'Pearson', 'Sistemas operativos modernos', 4, 4);

-- ============================================================
-- ESTUDIANTES
-- ============================================================
INSERT INTO estudiantes (codigo, nombre, apellido, carrera, email, telefono) VALUES
('2024-IS-001', 'Ana', 'Rodríguez López', 'Ingeniería de Sistemas', 'arodriguez@est.utpacifico.edu', '987654321'),
('2024-IS-002', 'Juan', 'Pérez García', 'Ingeniería de Sistemas', 'jperez@est.utpacifico.edu', '987654322'),
('2024-IC-001', 'Sofía', 'Martínez Cruz', 'Ingeniería Civil', 'smartinez@est.utpacifico.edu', '987654323'),
('2023-AD-005', 'Luis', 'Torres Vega', 'Administración de Empresas', 'ltorres@est.utpacifico.edu', '987654324'),
('2023-IS-010', 'Carmen', 'Flores Rios', 'Ingeniería de Sistemas', 'cflores@est.utpacifico.edu', '987654325'),
('2022-IE-003', 'Roberto', 'Sánchez Mora', 'Ingeniería Electrónica', 'rsanchez@est.utpacifico.edu', '987654326'),
('2024-AD-002', 'Patricia', 'Díaz Vargas', 'Administración de Empresas', 'pdiaz@est.utpacifico.edu', '987654327'),
('2022-IS-015', 'Miguel', 'Castro Lima', 'Ingeniería de Sistemas', 'mcastro@est.utpacifico.edu', '987654328'),
('2023-IC-008', 'Elena', 'Ramos Chávez', 'Ingeniería Civil', 'eramos@est.utpacifico.edu', '987654329'),
('2024-IS-003', 'Diego', 'Vásquez Reyes', 'Ingeniería de Sistemas', 'dvasquez@est.utpacifico.edu', '987654330');

-- ============================================================
-- PRÉSTAMOS DE EJEMPLO
-- ============================================================
INSERT INTO prestamos (id_libro, id_estudiante, id_usuario, fecha_prestamo, fecha_devolucion_esperada, estado) VALUES
(1, 1, 2, CURRENT_DATE - 5, CURRENT_DATE + 9, 'activo'),
(4, 2, 2, CURRENT_DATE - 10, CURRENT_DATE + 4, 'activo'),
(7, 3, 2, CURRENT_DATE - 20, CURRENT_DATE - 6, 'vencido'),
(3, 4, 3, CURRENT_DATE - 3, CURRENT_DATE + 11, 'activo'),
(8, 5, 3, CURRENT_DATE - 15, CURRENT_DATE - 1, 'activo'),
(2, 6, 2, CURRENT_DATE - 30, CURRENT_DATE - 16, 'devuelto'),
(5, 7, 2, CURRENT_DATE - 25, CURRENT_DATE - 11, 'devuelto'),
(6, 8, 3, CURRENT_DATE - 2, CURRENT_DATE + 12, 'activo'),
(9, 9, 3, CURRENT_DATE - 7, CURRENT_DATE + 7, 'activo'),
(10, 10, 2, CURRENT_DATE - 40, CURRENT_DATE - 26, 'devuelto');

-- Actualizar devueltos con fecha real
UPDATE prestamos SET fecha_devolucion_real = CURRENT_DATE - 20 WHERE id = 6;
UPDATE prestamos SET fecha_devolucion_real = CURRENT_DATE - 15 WHERE id = 7;
UPDATE prestamos SET fecha_devolucion_real = CURRENT_DATE - 30 WHERE id = 10;

-- Actualizar cantidades disponibles según préstamos activos/vencidos
UPDATE libros SET cantidad_disponible = cantidad_disponible - 1 WHERE id IN (1, 4, 7, 3, 8, 6, 9, 10);

SELECT 'Datos semilla insertados exitosamente' AS resultado;
