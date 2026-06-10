<?php
declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class ReportesController extends BaseController
{
    public function disponibles(Request $request, Response $response): Response
    {
        $params    = $request->getQueryParams();
        $categoria = $params['categoria'] ?? '';
        $where     = ['l.activo = TRUE', 'l.cantidad_disponible > 0'];
        $bind      = [];

        if ($categoria) {
            $where[] = 'l.id_categoria = :categoria';
            $bind[':categoria'] = (int)$categoria;
        }
        $whereStr = implode(' AND ', $where);

        $stmt = $this->db->prepare(
            "SELECT l.id, l.isbn, l.titulo, l.cantidad_total, l.cantidad_disponible,
                    a.nombre || ' ' || a.apellido AS autor,
                    c.nombre AS categoria, l.anio_publicacion, l.editorial
             FROM libros l
             JOIN autores a ON l.id_autor = a.id
             JOIN categorias c ON l.id_categoria = c.id
             WHERE $whereStr
             ORDER BY l.titulo"
        );
        $stmt->execute($bind);
        return $this->success($response, $stmt->fetchAll());
    }

    public function historial(Request $request, Response $response): Response
    {
        $params  = $request->getQueryParams();
        $desde   = $params['desde'] ?? date('Y-m-d', strtotime('-3 months'));
        $hasta   = $params['hasta'] ?? date('Y-m-d');
        $estado  = $params['estado'] ?? '';

        $where = ['p.fecha_prestamo BETWEEN :desde AND :hasta'];
        $bind  = [':desde' => $desde, ':hasta' => $hasta];
        if ($estado) { $where[] = 'p.estado = :estado'; $bind[':estado'] = $estado; }

        $whereStr = implode(' AND ', $where);
        $stmt = $this->db->prepare(
            "SELECT p.id, p.fecha_prestamo, p.fecha_devolucion_esperada, p.fecha_devolucion_real,
                    p.estado, p.observaciones,
                    l.titulo AS libro, l.isbn,
                    e.codigo AS cod_estudiante,
                    e.nombre || ' ' || e.apellido AS estudiante,
                    e.carrera, u.nombre AS registrado_por,
                    CASE WHEN p.fecha_devolucion_real IS NOT NULL
                         THEN p.fecha_devolucion_real - p.fecha_prestamo
                         ELSE CURRENT_DATE - p.fecha_prestamo END AS dias_prestamo
             FROM prestamos p
             JOIN libros l ON p.id_libro = l.id
             JOIN estudiantes e ON p.id_estudiante = e.id
             JOIN usuarios u ON p.id_usuario = u.id
             WHERE $whereStr
             ORDER BY p.fecha_prestamo DESC"
        );
        $stmt->execute($bind);
        return $this->success($response, $stmt->fetchAll());
    }

    public function estadisticas(Request $request, Response $response): Response
    {
        // Totales generales
        $totales = $this->db->query("
            SELECT
                (SELECT COUNT(*) FROM libros WHERE activo = TRUE) AS total_libros,
                (SELECT SUM(cantidad_disponible) FROM libros WHERE activo = TRUE) AS libros_disponibles,
                (SELECT COUNT(*) FROM estudiantes WHERE activo = TRUE) AS total_estudiantes,
                (SELECT COUNT(*) FROM prestamos WHERE estado = 'activo') AS prestamos_activos,
                (SELECT COUNT(*) FROM prestamos WHERE estado = 'vencido' OR (estado = 'activo' AND fecha_devolucion_esperada < CURRENT_DATE)) AS prestamos_vencidos,
                (SELECT COUNT(*) FROM prestamos WHERE estado = 'devuelto') AS total_devueltos,
                (SELECT COUNT(*) FROM autores WHERE activo = TRUE) AS total_autores,
                (SELECT COUNT(*) FROM categorias WHERE activo = TRUE) AS total_categorias
        ")->fetch();

        // Préstamos por mes (últimos 6 meses)
        $porMes = $this->db->query("
            SELECT TO_CHAR(fecha_prestamo, 'YYYY-MM') AS mes,
                   COUNT(*) AS total
            FROM prestamos
            WHERE fecha_prestamo >= CURRENT_DATE - INTERVAL '6 months'
            GROUP BY mes ORDER BY mes
        ")->fetchAll();

        // Top 5 libros más prestados
        $topLibros = $this->db->query("
            SELECT l.titulo, COUNT(p.id) AS total_prestamos
            FROM prestamos p JOIN libros l ON p.id_libro = l.id
            GROUP BY l.id, l.titulo ORDER BY total_prestamos DESC LIMIT 5
        ")->fetchAll();

        // Préstamos por carrera
        $porCarrera = $this->db->query("
            SELECT e.carrera, COUNT(p.id) AS total_prestamos
            FROM prestamos p JOIN estudiantes e ON p.id_estudiante = e.id
            GROUP BY e.carrera ORDER BY total_prestamos DESC LIMIT 8
        ")->fetchAll();

        // Distribución por categoría
        $porCategoria = $this->db->query("
            SELECT c.nombre AS categoria, COUNT(p.id) AS total_prestamos
            FROM prestamos p
            JOIN libros l ON p.id_libro = l.id
            JOIN categorias c ON l.id_categoria = c.id
            GROUP BY c.nombre ORDER BY total_prestamos DESC
        ")->fetchAll();

        return $this->success($response, [
            'totales'      => $totales,
            'por_mes'      => $porMes,
            'top_libros'   => $topLibros,
            'por_carrera'  => $porCarrera,
            'por_categoria'=> $porCategoria,
        ]);
    }

    public function vencidos(Request $request, Response $response): Response
    {
        $stmt = $this->db->query("
            SELECT p.id, p.fecha_prestamo, p.fecha_devolucion_esperada,
                   CURRENT_DATE - p.fecha_devolucion_esperada AS dias_vencido,
                   l.titulo AS libro, l.isbn,
                   e.codigo, e.nombre || ' ' || e.apellido AS estudiante,
                   e.email, e.telefono, e.carrera
            FROM prestamos p
            JOIN libros l ON p.id_libro = l.id
            JOIN estudiantes e ON p.id_estudiante = e.id
            WHERE p.estado = 'activo' AND p.fecha_devolucion_esperada < CURRENT_DATE
            ORDER BY dias_vencido DESC
        ");
        return $this->success($response, $stmt->fetchAll());
    }
}
