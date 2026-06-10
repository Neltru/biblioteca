<?php
declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class LibrosController extends BaseController
{
    public function index(Request $request, Response $response): Response
    {
        $params = $request->getQueryParams();
        $search    = $params['search'] ?? '';
        $categoria = $params['categoria'] ?? '';
        $disponible = $params['disponible'] ?? '';
        $page    = max(1, (int)($params['page'] ?? 1));
        $perPage = min(100, max(5, (int)($params['per_page'] ?? 20)));
        $offset  = ($page - 1) * $perPage;

        $where = ['l.activo = TRUE'];
        $bind  = [];

        if ($search) {
            $where[] = "(l.titulo ILIKE :search OR l.isbn ILIKE :search OR a.nombre ILIKE :search OR a.apellido ILIKE :search)";
            $bind[':search'] = "%$search%";
        }
        if ($categoria) {
            $where[] = 'l.id_categoria = :categoria';
            $bind[':categoria'] = (int)$categoria;
        }
        if ($disponible === 'true') {
            $where[] = 'l.cantidad_disponible > 0';
        }

        $whereStr = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) FROM libros l JOIN autores a ON l.id_autor = a.id WHERE $whereStr";
        $stmt = $this->db->prepare($countSql);
        $stmt->execute($bind);
        $total = (int)$stmt->fetchColumn();

        $sql = "SELECT l.id, l.isbn, l.titulo, l.anio_publicacion, l.editorial,
                       l.cantidad_total, l.cantidad_disponible, l.descripcion,
                       a.id AS autor_id, a.nombre || ' ' || a.apellido AS autor_nombre,
                       c.id AS categoria_id, c.nombre AS categoria_nombre,
                       l.created_at
                FROM libros l
                JOIN autores a ON l.id_autor = a.id
                JOIN categorias c ON l.id_categoria = c.id
                WHERE $whereStr
                ORDER BY l.titulo ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($bind as $k => $v) { $stmt->bindValue($k, $v); }
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $libros = $stmt->fetchAll();

        return $this->paginate($response, $libros, $total, $page, $perPage);
    }

    public function show(Request $request, Response $response, array $args): Response
    {
        $id   = (int) $args['id'];
        $stmt = $this->db->prepare(
            "SELECT l.*, a.nombre || ' ' || a.apellido AS autor_nombre, c.nombre AS categoria_nombre
             FROM libros l
             JOIN autores a ON l.id_autor = a.id
             JOIN categorias c ON l.id_categoria = c.id
             WHERE l.id = :id AND l.activo = TRUE"
        );
        $stmt->execute([':id' => $id]);
        $libro = $stmt->fetch();

        if (!$libro) {
            return $this->error($response, 'Libro no encontrado', 404);
        }
        return $this->success($response, $libro);
    }

    public function store(Request $request, Response $response): Response
    {
        $data = (array) $request->getParsedBody();

        $required = ['titulo', 'id_autor', 'id_categoria'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return $this->error($response, "El campo '$field' es requerido", 422);
            }
        }

        $sql = "INSERT INTO libros (isbn, titulo, id_autor, id_categoria, anio_publicacion, editorial, descripcion, cantidad_total, cantidad_disponible)
                VALUES (:isbn, :titulo, :id_autor, :id_categoria, :anio, :editorial, :descripcion, :total, :disponible)
                RETURNING id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':isbn'        => $data['isbn'] ?? null,
            ':titulo'      => $data['titulo'],
            ':id_autor'    => (int)$data['id_autor'],
            ':id_categoria'=> (int)$data['id_categoria'],
            ':anio'        => $data['anio_publicacion'] ? (int)$data['anio_publicacion'] : null,
            ':editorial'   => $data['editorial'] ?? null,
            ':descripcion' => $data['descripcion'] ?? null,
            ':total'       => (int)($data['cantidad_total'] ?? 1),
            ':disponible'  => (int)($data['cantidad_total'] ?? 1),
        ]);

        $id    = $stmt->fetchColumn();
        $libro = $this->db->query("SELECT * FROM libros WHERE id = $id")->fetch();

        return $this->success($response, $libro, 'Libro registrado exitosamente', 201);
    }

    public function update(Request $request, Response $response, array $args): Response
    {
        $id   = (int) $args['id'];
        $data = (array) $request->getParsedBody();

        $check = $this->db->prepare('SELECT id FROM libros WHERE id = :id AND activo = TRUE');
        $check->execute([':id' => $id]);
        if (!$check->fetch()) {
            return $this->error($response, 'Libro no encontrado', 404);
        }

        $sql = "UPDATE libros SET
                    isbn = COALESCE(:isbn, isbn),
                    titulo = COALESCE(:titulo, titulo),
                    id_autor = COALESCE(:id_autor, id_autor),
                    id_categoria = COALESCE(:id_categoria, id_categoria),
                    anio_publicacion = COALESCE(:anio, anio_publicacion),
                    editorial = COALESCE(:editorial, editorial),
                    descripcion = COALESCE(:descripcion, descripcion),
                    cantidad_total = COALESCE(:total, cantidad_total)
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':isbn'        => $data['isbn'] ?? null,
            ':titulo'      => $data['titulo'] ?? null,
            ':id_autor'    => isset($data['id_autor']) ? (int)$data['id_autor'] : null,
            ':id_categoria'=> isset($data['id_categoria']) ? (int)$data['id_categoria'] : null,
            ':anio'        => isset($data['anio_publicacion']) ? (int)$data['anio_publicacion'] : null,
            ':editorial'   => $data['editorial'] ?? null,
            ':descripcion' => $data['descripcion'] ?? null,
            ':total'       => isset($data['cantidad_total']) ? (int)$data['cantidad_total'] : null,
            ':id'          => $id,
        ]);

        $libro = $this->db->query("SELECT * FROM libros WHERE id = $id")->fetch();
        return $this->success($response, $libro, 'Libro actualizado exitosamente');
    }

    public function destroy(Request $request, Response $response, array $args): Response
    {
        $id   = (int) $args['id'];
        $stmt = $this->db->prepare('UPDATE libros SET activo = FALSE WHERE id = :id AND activo = TRUE');
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) {
            return $this->error($response, 'Libro no encontrado', 404);
        }
        return $this->success($response, null, 'Libro eliminado exitosamente');
    }
}
