<?php
declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class PrestamosController extends BaseController
{
    public function index(Request $request, Response $response): Response
    {
        $params  = $request->getQueryParams();
        $estado  = $params['estado'] ?? '';
        $search  = $params['search'] ?? '';
        $page    = max(1, (int)($params['page'] ?? 1));
        $perPage = min(100, max(5, (int)($params['per_page'] ?? 20)));
        $offset  = ($page - 1) * $perPage;

        $where = ['1=1'];
        $bind  = [];
        if ($estado) { $where[] = 'p.estado = :estado'; $bind[':estado'] = $estado; }
        if ($search) {
            $where[] = "(l.titulo ILIKE :search OR e.nombre ILIKE :search OR e.apellido ILIKE :search OR e.codigo ILIKE :search)";
            $bind[':search'] = "%$search%";
        }
        $whereStr = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM prestamos p JOIN libros l ON p.id_libro = l.id JOIN estudiantes e ON p.id_estudiante = e.id WHERE $whereStr";
        $cStmt = $this->db->prepare($countSql);
        $cStmt->execute($bind);
        $total = (int)$cStmt->fetchColumn();

        $sql = "SELECT p.id, p.fecha_prestamo, p.fecha_devolucion_esperada, p.fecha_devolucion_real,
                       p.estado, p.observaciones,
                       l.id AS libro_id, l.titulo AS libro_titulo, l.isbn,
                       e.id AS estudiante_id, e.codigo AS estudiante_codigo,
                       e.nombre || ' ' || e.apellido AS estudiante_nombre, e.carrera,
                       u.nombre AS usuario_registro,
                       CASE WHEN p.fecha_devolucion_esperada < CURRENT_DATE AND p.estado = 'activo' THEN TRUE ELSE FALSE END AS esta_vencido
                FROM prestamos p
                JOIN libros l ON p.id_libro = l.id
                JOIN estudiantes e ON p.id_estudiante = e.id
                JOIN usuarios u ON p.id_usuario = u.id
                WHERE $whereStr
                ORDER BY p.fecha_prestamo DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($bind as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $this->paginate($response, $stmt->fetchAll(), $total, $page, $perPage);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $stmt = $this->db->prepare(
            "SELECT p.*, l.titulo AS libro_titulo, l.isbn,
                    e.codigo || ' - ' || e.nombre || ' ' || e.apellido AS estudiante_info,
                    u.nombre AS usuario_registro
             FROM prestamos p
             JOIN libros l ON p.id_libro = l.id
             JOIN estudiantes e ON p.id_estudiante = e.id
             JOIN usuarios u ON p.id_usuario = u.id
             WHERE p.id = :id"
        );
        $stmt->execute([':id' => (int)$args['id']]);
        $prestamo = $stmt->fetch();
        if (!$prestamo) return $this->error($response, 'Préstamo no encontrado', 404);
        return $this->success($response, $prestamo);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $user = $request->getAttribute('user');

        $required = ['id_libro', 'id_estudiante', 'fecha_devolucion_esperada'];
        foreach ($required as $f) {
            if (empty($data[$f])) return $this->error($response, "El campo '$f' es requerido", 422);
        }

        // Verificar disponibilidad del libro
        $libroStmt = $this->db->prepare('SELECT id, titulo, cantidad_disponible FROM libros WHERE id = :id AND activo = TRUE');
        $libroStmt->execute([':id' => (int)$data['id_libro']]);
        $libro = $libroStmt->fetch();

        if (!$libro) return $this->error($response, 'Libro no encontrado', 404);
        if ((int)$libro['cantidad_disponible'] <= 0) {
            return $this->error($response, "El libro '{$libro['titulo']}' no tiene ejemplares disponibles", 409);
        }

        // Verificar que el estudiante existe
        $estStmt = $this->db->prepare('SELECT id FROM estudiantes WHERE id = :id AND activo = TRUE');
        $estStmt->execute([':id' => (int)$data['id_estudiante']]);
        if (!$estStmt->fetch()) return $this->error($response, 'Estudiante no encontrado', 404);

        // Verificar que el estudiante no tenga préstamo activo del mismo libro
        $dupStmt = $this->db->prepare(
            "SELECT id FROM prestamos WHERE id_libro = :libro AND id_estudiante = :est AND estado = 'activo'"
        );
        $dupStmt->execute([':libro' => (int)$data['id_libro'], ':est' => (int)$data['id_estudiante']]);
        if ($dupStmt->fetch()) {
            return $this->error($response, 'El estudiante ya tiene un préstamo activo de este libro', 409);
        }

        $this->db->beginTransaction();
        try {
            // Crear préstamo
            $sql = "INSERT INTO prestamos (id_libro, id_estudiante, id_usuario, fecha_prestamo, fecha_devolucion_esperada, estado, observaciones)
                    VALUES (:libro, :est, :usuario, CURRENT_DATE, :fecha_dev, 'activo', :obs) RETURNING id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':libro'     => (int)$data['id_libro'],
                ':est'       => (int)$data['id_estudiante'],
                ':usuario'   => $user['id'] ?? 1,
                ':fecha_dev' => $data['fecha_devolucion_esperada'],
                ':obs'       => $data['observaciones'] ?? null,
            ]);
            $prestamoId = $stmt->fetchColumn();

            // Decrementar disponibilidad
            $this->db->prepare('UPDATE libros SET cantidad_disponible = cantidad_disponible - 1 WHERE id = :id')
                     ->execute([':id' => (int)$data['id_libro']]);

            $this->db->commit();

            $prestamo = $this->db->query(
                "SELECT p.*, l.titulo AS libro_titulo, e.nombre || ' ' || e.apellido AS estudiante_nombre
                 FROM prestamos p JOIN libros l ON p.id_libro = l.id JOIN estudiantes e ON p.id_estudiante = e.id
                 WHERE p.id = $prestamoId"
            )->fetch();

            return $this->success($response, $prestamo, 'Préstamo registrado exitosamente', 201);

        } catch (\Exception $e) {
            $this->db->rollBack();
            return $this->error($response, 'Error al registrar préstamo: ' . $e->getMessage(), 500);
        }
    }

    public function devolver(Request $request, Response $response, array $args): Response
    {
        $id   = (int) $args['id'];
        $data = (array) $request->getParsedBody();

        $pStmt = $this->db->prepare("SELECT * FROM prestamos WHERE id = :id AND estado = 'activo'");
        $pStmt->execute([':id' => $id]);
        $prestamo = $pStmt->fetch();

        if (!$prestamo) return $this->error($response, 'Préstamo activo no encontrado', 404);

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "UPDATE prestamos SET estado = 'devuelto', fecha_devolucion_real = CURRENT_DATE, observaciones = COALESCE(:obs, observaciones) WHERE id = :id"
            )->execute([':obs' => $data['observaciones'] ?? null, ':id' => $id]);

            $this->db->prepare('UPDATE libros SET cantidad_disponible = cantidad_disponible + 1 WHERE id = :id')
                     ->execute([':id' => $prestamo['id_libro']]);

            $this->db->commit();

            $updated = $this->db->query("SELECT * FROM prestamos WHERE id = $id")->fetch();
            return $this->success($response, $updated, 'Devolución registrada exitosamente');

        } catch (\Exception $e) {
            $this->db->rollBack();
            return $this->error($response, 'Error al registrar devolución: ' . $e->getMessage(), 500);
        }
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $id   = (int) $args['id'];
        $stmt = $this->db->prepare("SELECT * FROM prestamos WHERE id = :id AND estado = 'activo'");
        $stmt->execute([':id' => $id]);
        $prestamo = $stmt->fetch();
        if (!$prestamo) return $this->error($response, 'Préstamo activo no encontrado para cancelar', 404);

        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM prestamos WHERE id = :id")->execute([':id' => $id]);
            $this->db->prepare('UPDATE libros SET cantidad_disponible = cantidad_disponible + 1 WHERE id = :id')
                     ->execute([':id' => $prestamo['id_libro']]);
            $this->db->commit();
            return $this->success($response, null, 'Préstamo cancelado');
        } catch (\Exception $e) {
            $this->db->rollBack();
            return $this->error($response, 'Error: ' . $e->getMessage(), 500);
        }
    }
}
