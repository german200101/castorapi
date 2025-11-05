<?php
require_once 'database.php';

$database = new Database();
$db = $database->getConnection();

$request_method = $_SERVER['REQUEST_METHOD'];
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path = str_replace('/castorapi/api.php/', '', $path);
$segments = explode('/', trim($path, '/'));

$resource = $segments[0] ?? '';
$id = $segments[1] ?? null;

function sendResponse($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

function getJsonInput() {
    return json_decode(file_get_contents('php://input'), true);
}

// Rutas de la API
switch($resource) {
    case 'ciudades':
        require_once 'endpoints/ciudades.php';
        break;
    
    case 'categorias':
        require_once 'endpoints/categorias.php';
        break;
    
    case 'usuarios':
        require_once 'endpoints/usuarios.php';
        break;
    
    case 'trabajos':
        require_once 'endpoints/trabajos.php';
        break;
    
    case 'postulaciones':
        require_once 'endpoints/postulaciones.php';
        break;
    
    case 'chat':
        require_once 'endpoints/chat.php';
        break;
    
    case 'notificaciones':
        require_once 'endpoints/notificaciones.php';
        break;
    
    default:
        sendResponse([
            'success' => false,
            'message' => 'Endpoint no encontrado',
            'endpoints_disponibles' => [
                'GET /ciudades',
                'GET /categorias',
                'POST /usuarios/login',
                'POST /usuarios/registro',
                'GET /usuarios/{id}',
                'GET /trabajos',
                'GET /trabajos/{id}',
                'POST /trabajos',
                'GET /postulaciones/trabajo/{id}',
                'POST /postulaciones',
                'GET /chat/{id_usuario}',
                'POST /chat',
                'GET /notificaciones/{id_usuario}',
                'PUT /notificaciones/{id}'
            ]
        ], 404);
}
?>