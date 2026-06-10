<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
use PDOException;

abstract class BaseController
{
    protected PDO $db;

    public function __construct()
    {
        $config = require __DIR__ . '/../../config/database.php';
        $dsn = "pgsql:host={$config['host']};port={$config['port']};dbname={$config['dbname']}";
        try {
            $this->db = new PDO($dsn, $config['user'], $config['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error de conexión a base de datos: ' . $e->getMessage()]);
            exit;
        }
    }

    protected function json($response, $data, int $status = 200)
    {
        $response->getBody()->write(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }

    protected function success($response, $data, string $message = 'OK', int $status = 200)
    {
        return $this->json($response, ['success' => true, 'message' => $message, 'data' => $data], $status);
    }

    protected function error($response, string $message, int $status = 400)
    {
        return $this->json($response, ['success' => false, 'error' => $message], $status);
    }

    protected function paginate($response, array $data, int $total, int $page, int $perPage)
    {
        return $this->json($response, [
            'success'    => true,
            'data'       => $data,
            'pagination' => [
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => (int) ceil($total / $perPage),
            ],
        ]);
    }
}
