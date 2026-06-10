<?php
declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AutoresController extends BaseController
{
    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $search = $params['search'] ?? '';

        $where = ['activo = TRUE'];
        $bind  = [];
        if ($search) {
            $where[] = "(nombre ILIKE :search OR apellido ILIKE :search OR nacionalidad ILIKE :search)";
            $bind[':search'] = "%$search%";
        }
        $whereStr = implode(' AND ', $where);

        $stmt = $this->db->prepare("SELECT * FROM autores WHERE $whereStr ORDER BY apellido, nombre");
        $stmt->execute($bind);
        $autores = $stmt->fetchAll();

        return $this->success($response, $autores);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $stmt = $this->db->prepare('SELECT * FROM autores WHERE id = :id AND activo = TRUE');
        $stmt->execute([':id' => (int)$args['id']]);
        $autor = $stmt->fetch();
        if (!$autor) return $this->error($response, 'Autor no encontrado', 404);
        return $this->success($response, $autor);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        if (empty($data['nombre']) || empty($data['apellido'])) {
            return $this->error($response, 'Nombre y apellido son requeridos', 422);
        }
        $stmt = $this->db->prepare(
            'INSERT INTO autores (nombre, apellido, nacionalidad, biografia) VALUES (:nombre, :apellido, :nacionalidad, :bio) RETURNING id'
        );
        $stmt->execute([
            ':nombre'       => $data['nombre'],
            ':apellido'     => $data['apellido'],
            ':nacionalidad' => $data['nacionalidad'] ?? null,
            ':bio'          => $data['biografia'] ?? null,
        ]);
        $id    = $stmt->fetchColumn();
        $autor = $this->db->query("SELECT * FROM autores WHERE id = $id")->fetch();
        return $this->success($response, $autor, 'Autor registrado exitosamente', 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id   = (int) $args['id'];
        $data = (array) $request->getParsedBody();
        $stmt = $this->db->prepare(
            'UPDATE autores SET nombre = COALESCE(:nombre, nombre), apellido = COALESCE(:apellido, apellido),
             nacionalidad = COALESCE(:nacionalidad, nacionalidad), biografia = COALESCE(:bio, biografia)
             WHERE id = :id AND activo = TRUE'
        );
        $stmt->execute([':nombre' => $data['nombre'] ?? null, ':apellido' => $data['apellido'] ?? null, ':nacionalidad' => $data['nacionalidad'] ?? null, ':bio' => $data['biografia'] ?? null, ':id' => $id]);
        if ($stmt->rowCount() === 0) return $this->error($response, 'Autor no encontrado', 404);
        $autor = $this->db->query("SELECT * FROM autores WHERE id = $id")->fetch();
        return $this->success($response, $autor, 'Autor actualizado exitosamente');
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $stmt = $this->db->prepare('UPDATE autores SET activo = FALSE WHERE id = :id');
        $stmt->execute([':id' => (int)$args['id']]);
        if ($stmt->rowCount() === 0) return $this->error($response, 'Autor no encontrado', 404);
        return $this->success($response, null, 'Autor eliminado');
    }
}
