<?php
declare(strict_types=1);

use App\Middleware\CorsMiddleware;
use App\Middleware\JwtMiddleware;
use App\Controllers\AuthController;
use App\Controllers\LibrosController;
use App\Controllers\AutoresController;
use App\Controllers\CategoriasController;
use App\Controllers\EstudiantesController;
use App\Controllers\PrestamosController;
use App\Controllers\ReportesController;
use App\Controllers\UsuariosController;
use Slim\Factory\AppFactory;
use Slim\Routing\RouteCollectorProxy;

require __DIR__ . '/../vendor/autoload.php';

// ── Inicializar app Slim ────────────────────────────────────
$app = AppFactory::create();
$app->addRoutingMiddleware();

// Middleware de errores (solo en desarrollo)
$errorMiddleware = $app->addErrorMiddleware(true, true, true);

// ── CORS global ─────────────────────────────────────────────
$app->add(new CorsMiddleware());
$app->addBodyParsingMiddleware();

// Ruta OPTIONS para preflight CORS
$app->options('/{routes:.+}', function ($request, $response) {
    return $response;
});

// ── Ruta de salud ────────────────────────────────────────────
$app->get('/api/health', function ($request, $response) {
    $data = ['status' => 'ok', 'app' => 'Biblioteca UTP API', 'version' => '1.0.0'];
    $response->getBody()->write(json_encode($data));
    return $response->withHeader('Content-Type', 'application/json');
});

// ── Auth (sin JWT requerido) ─────────────────────────────────
$app->post('/api/auth/login', [AuthController::class, 'login']);

// ── Rutas protegidas con JWT ─────────────────────────────────
$app->group('/api', function (RouteCollectorProxy $group) {

    // ── Libros ─────────────────────────────────────────
    $group->get('/libros', [LibrosController::class, 'index']);
    $group->get('/libros/{id}', [LibrosController::class, 'show']);
    $group->post('/libros', [LibrosController::class, 'store']);
    $group->put('/libros/{id}', [LibrosController::class, 'update']);
    $group->delete('/libros/{id}', [LibrosController::class, 'destroy']);

    // ── Autores ────────────────────────────────────────
    $group->get('/autores', [AutoresController::class, 'index']);
    $group->get('/autores/{id}', [AutoresController::class, 'show']);
    $group->post('/autores', [AutoresController::class, 'store']);
    $group->put('/autores/{id}', [AutoresController::class, 'update']);
    $group->delete('/autores/{id}', [AutoresController::class, 'destroy']);

    // ── Categorías ─────────────────────────────────────
    $group->get('/categorias', [CategoriasController::class, 'index']);
    $group->get('/categorias/{id}', [CategoriasController::class, 'show']);
    $group->post('/categorias', [CategoriasController::class, 'store']);
    $group->put('/categorias/{id}', [CategoriasController::class, 'update']);
    $group->delete('/categorias/{id}', [CategoriasController::class, 'destroy']);

    // ── Estudiantes ────────────────────────────────────
    $group->get('/estudiantes', [EstudiantesController::class, 'index']);
    $group->get('/estudiantes/{id}', [EstudiantesController::class, 'show']);
    $group->post('/estudiantes', [EstudiantesController::class, 'store']);
    $group->put('/estudiantes/{id}', [EstudiantesController::class, 'update']);
    $group->delete('/estudiantes/{id}', [EstudiantesController::class, 'destroy']);

    // ── Préstamos ──────────────────────────────────────
    $group->get('/prestamos', [PrestamosController::class, 'index']);
    $group->get('/prestamos/{id}', [PrestamosController::class, 'show']);
    $group->post('/prestamos', [PrestamosController::class, 'store']);
    $group->put('/prestamos/{id}/devolver', [PrestamosController::class, 'devolver']);
    $group->delete('/prestamos/{id}', [PrestamosController::class, 'destroy']);

    // ── Reportes ───────────────────────────────────────
    $group->get('/reportes/disponibles', [ReportesController::class, 'disponibles']);
    $group->get('/reportes/historial', [ReportesController::class, 'historial']);
    $group->get('/reportes/estadisticas', [ReportesController::class, 'estadisticas']);
    $group->get('/reportes/vencidos', [ReportesController::class, 'vencidos']);

    // ── Usuarios ───────────────────────────────────────
    $group->get('/usuarios', [UsuariosController::class, 'index']);
    $group->get('/usuarios/{id}', [UsuariosController::class, 'show']);
    $group->post('/usuarios', [UsuariosController::class, 'store']);
    $group->put('/usuarios/{id}', [UsuariosController::class, 'update']);
    $group->delete('/usuarios/{id}', [UsuariosController::class, 'destroy']);

})->add(new JwtMiddleware());

$app->run();
