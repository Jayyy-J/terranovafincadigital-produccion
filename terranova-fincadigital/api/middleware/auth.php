<?php
// Middleware de autenticación para proteger rutas privadas.
// Este script se incluirá al principio de cada endpoint que requiera autenticación.

// Asumimos que Composer ha sido ejecutado
require_once __DIR__ . '/../vendor/autoload.php';
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\SignatureInvalidException;
use Firebase\JWT\BeforeValidException;

// Función para enviar una respuesta de error y terminar el script.
function send_auth_error($message, $code = 401) {
    http_response_code($code);
    echo json_encode(["message" => $message]);
    exit();
}

// 1. Obtener la clave secreta del entorno
$jwt_secret_key = getenv('JWT_SECRET_KEY');
if (!$jwt_secret_key) {
    // Este es un error de configuración del servidor, no un error del cliente.
    send_auth_error("Error de configuración del servidor: la clave de autenticación no está disponible.", 500);
}

// 2. Obtener el token del encabezado de autorización
$auth_header = $_SERVER['HTTP_AUTHORIZATION'] ?? null;

if (!$auth_header) {
    send_auth_error("Acceso denegado. No se proporcionó token de autenticación.");
}

// El token normalmente viene en el formato "Bearer <token>"
$token_parts = explode(" ", $auth_header);
if (count($token_parts) < 2 || $token_parts[0] !== 'Bearer') {
    send_auth_error("Formato de token inválido.");
}
$jwt = $token_parts[1];

if (!$jwt) {
    send_auth_error("Acceso denegado. Token no encontrado.");
}

// 3. Decodificar y validar el JWT
try {
    $decoded = JWT::decode($jwt, new Key($jwt_secret_key, 'HS256'));

    // Si la decodificación es exitosa, el token es válido.
    // Hacemos que los datos del usuario estén disponibles para el script que incluye este middleware.
    $auth_user_id = $decoded->data->user_id;
    $auth_user_email = $decoded->data->email;

} catch (ExpiredException $e) {
    send_auth_error("Acceso denegado. El token ha expirado.");
} catch (SignatureInvalidException $e) {
    send_auth_error("Acceso denegado. La firma del token es inválida.");
} catch (BeforeValidException $e) {
    send_auth_error("Acceso denegado. El token aún no es válido.");
} catch (Exception $e) {
    // Captura otras excepciones genéricas de la librería JWT o del sistema.
    send_auth_error("Acceso denegado. Error al validar el token: " . $e->getMessage());
}

// Si el script llega hasta aquí, el usuario está autenticado.
// Las variables $auth_user_id y $auth_user_email están ahora disponibles.
?>
