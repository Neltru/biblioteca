<?php
declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class UsuariosController extends BaseController
{
    public function index(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('user');
        if ($user['rol'] !== 'admin') {
            return $this->error($response, 'Acceso denegado. Solo administradores.', 403);
        }
        $stmt = $this->db->query('SELECT id, nombre, email, rol, activo, created_at FROM usuarios ORDER BY nombre');
        return $this->success($response, $stmt->fetchAll());
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $stmt = $this->db->prepare('SELECT id, nombre, email, rol, activo, created_at FROM usuarios WHERE id = :id');
        $stmt->execute([':id' => (int)$args['id']]);
        $u = $stmt->fetch();
        if (!$u) return $this->error($response, 'Usuario no encontrado', 404);
        return $this->success($response, $u);
    }

    public function store(Request $request, Response $response): Response
    {
        $user = $request->getAttribute('user');
        if ($user['rol'] !== 'admin') {
            return $this->error($response, 'Acceso denegado. Solo administradores.', 403);
        }
        $data = (array) $request->getParsedBody();
        $required = ['nombre', 'email', 'password', 'rol'];
        foreach ($required as $f) {
            if (empty($data[$f])) return $this->error($response, "El campo '$f' es requerido", 422);
        }
        if (!in_array($data['rol'], ['admin', 'bibliotecario'])) {
            return $this->error($response, 'Rol inválido. Use: admin o bibliotecario', 422);
        }

        $check = $this->db->prepare('SELECT id FROM usuarios WHERE email = :email');
        $check->execute([':email' => $data['email']]);
        if ($check->fetch()) return $this->error($response, 'El email ya está registrado', 409);

        $hash = password_hash($data['password'], PASSWORD_BCRYPT);
        $stmt = $this->db->prepare('INSERT INTO usuarios (nombre, email, password_hash, rol) VALUES (:nombre, :email, :hash, :rol) RETURNING id');
        $stmt->execute([':nombre' => $data['nombre'], ':email' => $data['email'], ':hash' => $hash, ':rol' => $data['rol']]);
        $id = $stmt->fetchColumn();
        $u  = $this->db->query("SELECT id, nombre, email, rol, activo, created_at FROM usuarios WHERE id = $id")->fetch();
        return $this->success($response, $u, 'Usuario creado exitosamente', 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $user = $request->getAttribute('user');
        if ($user['rol'] !== 'admin') {
            return $this->error($response, 'Acceso denegado. Solo administradores.', 403);
        }
        $id   = (int) $args['id'];
        $data = (array) $request->getParsedBody();

        $fields = [];
        $bind   = [':id' => $id];
        if (!empty($data['nombre']))   { $fields[] = 'nombre = :nombre'; $bind[':nombre'] = $data['nombre']; }
        if (!empty($data['email']))    { $fields[] = 'email = :email';   $bind[':email']  = $data['email'];  }
        if (!empty($data['rol']))      { $fields[] = 'rol = :rol';       $bind[':rol']    = $data['rol'];    }
        if (isset($data['activo']))    { $fields[] = 'activo = :activo'; $bind[':activo'] = (bool)$data['activo']; }
        if (!empty($data['password'])) {
            $fields[] = 'password_hash = :hash';
            $bind[':hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }

        if (empty($fields)) return $this->error($response, 'No hay datos para actualizar', 422);

        $sql = 'UPDATE usuarios SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($bind);
        if ($stmt->rowCount() === 0) return $this->error($response, 'Usuario no encontrado', 404);

        $u = $this->db->query("SELECT id, nombre, email, rol, activo, created_at FROM usuarios WHERE id = $id")->fetch();
        return $this->success($response, $u, 'Usuario actualizado');
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $user = $request->getAttribute('user');
        if ($user['rol'] !== 'admin') return $this->error($response, 'Acceso denegado', 403);
        $id   = (int) $args['id'];
        if ($id === (int)$user['id']) return $this->error($response, 'No puedes eliminar tu propia cuenta', 400);
        $stmt = $this->db->prepare('UPDATE usuarios SET activo = FALSE WHERE id = :id');
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() === 0) return $this->error($response, 'Usuario no encontrado', 404);
        return $this->success($response, null, 'Usuario desactivado');
    }
}
