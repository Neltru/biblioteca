<?php
declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class EstudiantesController extends BaseController
{
    public function index(Request $request, Response $response): Response
    {
        $params  = $request->getQueryParams();
        $search  = $params['search'] ?? '';
        $carrera = $params['carrera'] ?? '';
        $page    = max(1, (int)($params['page'] ?? 1));
        $perPage = min(100, max(5, (int)($params['per_page'] ?? 20)));
        $offset  = ($page - 1) * $perPage;

        $where = ['activo = TRUE'];
        $bind  = [];

        if ($search) {
            $where[]         = "(nombre ILIKE :search OR apellido ILIKE :search OR codigo ILIKE :search OR email ILIKE :search)";
            $bind[':search'] = "%$search%";
        }
        if ($carrera) {
            $where[]          = "carrera ILIKE :carrera";
            $bind[':carrera'] = "%$carrera%";
        }
        $whereStr = implode(' AND ', $where);

        $total = (int)$this->db->prepare("SELECT COUNT(*) FROM estudiantes WHERE $whereStr")->execute($bind) ? $this->db->prepare("SELECT COUNT(*) FROM estudiantes WHERE $whereStr")->execute($bind) : 0;

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM estudiantes WHERE $whereStr");
        $countStmt->execute($bind);
        $total = (int)$countStmt->fetchColumn();

        $stmt = $this->db->prepare("SELECT * FROM estudiantes WHERE $whereStr ORDER BY apellido, nombre LIMIT :limit OFFSET :offset");
        foreach ($bind as $k => $v) $stmt->bindValue($k, $v);
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $this->paginate($response, $stmt->fetchAll(), $total, $page, $perPage);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $stmt = $this->db->prepare('SELECT * FROM estudiantes WHERE id = :id AND activo = TRUE');
        $stmt->execute([':id' => (int)$args['id']]);
        $est = $stmt->fetch();
        if (!$est) return $this->error($response, 'Estudiante no encontrado', 404);
        return $this->success($response, $est);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        $required = ['codigo', 'nombre', 'apellido', 'carrera', 'email'];
        foreach ($required as $f) {
            if (empty($data[$f])) return $this->error($response, "El campo '$f' es requerido", 422);
        }
        // Verificar código único
        $check = $this->db->prepare('SELECT id FROM estudiantes WHERE codigo = :codigo');
        $check->execute([':codigo' => $data['codigo']]);
        if ($check->fetch()) return $this->error($response, 'El código de estudiante ya existe', 409);

        $stmt = $this->db->prepare('INSERT INTO estudiantes (codigo, nombre, apellido, carrera, email, telefono) VALUES (:codigo, :nombre, :apellido, :carrera, :email, :tel) RETURNING id');
        $stmt->execute([':codigo' => $data['codigo'], ':nombre' => $data['nombre'], ':apellido' => $data['apellido'], ':carrera' => $data['carrera'], ':email' => $data['email'], ':tel' => $data['telefono'] ?? null]);
        $id  = $stmt->fetchColumn();
        $est = $this->db->query("SELECT * FROM estudiantes WHERE id = $id")->fetch();
        return $this->success($response, $est, 'Estudiante registrado exitosamente', 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id   = (int) $args['id'];
        $data = (array) $request->getParsedBody();
        $stmt = $this->db->prepare(
            'UPDATE estudiantes SET nombre = COALESCE(:nombre, nombre), apellido = COALESCE(:apellido, apellido),
             carrera = COALESCE(:carrera, carrera), email = COALESCE(:email, email),
             telefono = COALESCE(:tel, telefono) WHERE id = :id AND activo = TRUE'
        );
        $stmt->execute([':nombre' => $data['nombre'] ?? null, ':apellido' => $data['apellido'] ?? null, ':carrera' => $data['carrera'] ?? null, ':email' => $data['email'] ?? null, ':tel' => $data['telefono'] ?? null, ':id' => $id]);
        if ($stmt->rowCount() === 0) return $this->error($response, 'Estudiante no encontrado', 404);
        $est = $this->db->query("SELECT * FROM estudiantes WHERE id = $id")->fetch();
        return $this->success($response, $est, 'Estudiante actualizado exitosamente');
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $stmt = $this->db->prepare('UPDATE estudiantes SET activo = FALSE WHERE id = :id');
        $stmt->execute([':id' => (int)$args['id']]);
        if ($stmt->rowCount() === 0) return $this->error($response, 'Estudiante no encontrado', 404);
        return $this->success($response, null, 'Estudiante eliminado');
    }
}
