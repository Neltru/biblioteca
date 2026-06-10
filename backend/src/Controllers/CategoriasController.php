<?php
declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class CategoriasController extends BaseController
{
    public function index(Request $request, Response $response): Response
    {
        $stmt = $this->db->query('SELECT c.*, COUNT(l.id) AS total_libros FROM categorias c LEFT JOIN libros l ON c.id = l.id_categoria AND l.activo = TRUE WHERE c.activo = TRUE GROUP BY c.id ORDER BY c.nombre');
        return $this->success($response, $stmt->fetchAll());
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $stmt = $this->db->prepare('SELECT * FROM categorias WHERE id = :id AND activo = TRUE');
        $stmt->execute([':id' => (int)$args['id']]);
        $cat = $stmt->fetch();
        if (!$cat) return $this->error($response, 'Categoría no encontrada', 404);
        return $this->success($response, $cat);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();
        if (empty($data['nombre'])) return $this->error($response, 'Nombre es requerido', 422);
        $stmt = $this->db->prepare('INSERT INTO categorias (nombre, descripcion) VALUES (:nombre, :desc) RETURNING id');
        $stmt->execute([':nombre' => $data['nombre'], ':desc' => $data['descripcion'] ?? null]);
        $id  = $stmt->fetchColumn();
        $cat = $this->db->query("SELECT * FROM categorias WHERE id = $id")->fetch();
        return $this->success($response, $cat, 'Categoría creada', 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id   = (int) $args['id'];
        $data = (array) $request->getParsedBody();
        $stmt = $this->db->prepare('UPDATE categorias SET nombre = COALESCE(:nombre, nombre), descripcion = COALESCE(:desc, descripcion) WHERE id = :id AND activo = TRUE');
        $stmt->execute([':nombre' => $data['nombre'] ?? null, ':desc' => $data['descripcion'] ?? null, ':id' => $id]);
        if ($stmt->rowCount() === 0) return $this->error($response, 'Categoría no encontrada', 404);
        $cat = $this->db->query("SELECT * FROM categorias WHERE id = $id")->fetch();
        return $this->success($response, $cat, 'Categoría actualizada');
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $stmt = $this->db->prepare('UPDATE categorias SET activo = FALSE WHERE id = :id');
        $stmt->execute([':id' => (int)$args['id']]);
        if ($stmt->rowCount() === 0) return $this->error($response, 'Categoría no encontrada', 404);
        return $this->success($response, null, 'Categoría eliminada');
    }
}
