<?php
declare(strict_types=1);

namespace App\Controllers;

use Firebase\JWT\JWT;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController extends BaseController
{
    private string $jwtSecret;
    private int $jwtExpiry = 86400; // 24 horas

    public function __construct()
    {
        parent::__construct();
        $this->jwtSecret = $_ENV['JWT_SECRET'] ?? 'biblioteca_utp_secret_key_2024_muy_segura';
    }

    public function login(Request $request, Response $response): Response
    {
        $body = (array) $request->getParsedBody();
        $email    = trim($body['email'] ?? '');
        $password = trim($body['password'] ?? '');

        if (empty($email) || empty($password)) {
            return $this->error($response, 'Email y contraseña son requeridos', 400);
        }

        $stmt = $this->db->prepare(
            'SELECT id, nombre, email, password_hash, rol FROM usuarios WHERE email = :email AND activo = TRUE'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return $this->error($response, 'Credenciales inválidas', 401);
        }

        $now     = time();
        $payload = [
            'iat'    => $now,
            'exp'    => $now + $this->jwtExpiry,
            'id'     => $user['id'],
            'nombre' => $user['nombre'],
            'email'  => $user['email'],
            'rol'    => $user['rol'],
        ];

        $token = JWT::encode($payload, $this->jwtSecret, 'HS256');

        return $this->json($response, [
            'success' => true,
            'token'   => $token,
            'user'    => [
                'id'     => $user['id'],
                'nombre' => $user['nombre'],
                'email'  => $user['email'],
                'rol'    => $user['rol'],
            ],
            'expires_in' => $this->jwtExpiry,
        ]);
    }
}
