<?php
// Habilitar CORS y establecer cabeceras JSON
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Incluir dependencias
include_once './config/database.php';
// Asumimos que Composer ha sido ejecutado y el autoload está disponible
require __DIR__ . '/vendor/autoload.php';
use Firebase\JWT\JWT;

// Validar que el método de la solicitud sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Método no permitido
    echo json_encode(["message" => "Método no permitido."]);
    exit();
}

// Inicializar la base de datos
$database = new Database();
$db = $database->getConnection();

// Obtener los datos enviados
$data = json_decode(file_get_contents("php://input"));

// Validar que los datos no estén vacíos
if (!isset($data->email) || !isset($data->password) || empty($data->email) || empty($data->password)) {
    http_response_code(400); // Solicitud incorrecta
    echo json_encode(["message" => "Datos incompletos. Se requiere email y contraseña."]);
    exit();
}

// Limpiar los datos
$email = htmlspecialchars(strip_tags($data->email));
$password = $data->password;

// 1. Buscar al usuario por email
$query = "SELECT user_id, email, password_hash FROM users WHERE email = :email LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':email', $email);
$stmt->execute();

$num = $stmt->rowCount();

if ($num > 0) {
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_id = $row['user_id'];
    $password_hash = $row['password_hash'];

    // 2. Verificar la contraseña
    if (password_verify($password, $password_hash)) {
        // Cargar la clave secreta desde las variables de entorno
        $secret_key = getenv('JWT_SECRET_KEY');
        if (!$secret_key) {
            http_response_code(500);
            echo json_encode(["message" => "Error de configuración del servidor: la clave JWT no está configurada."]);
            exit();
        }

        $issuer_claim = "terranova-fincadigital.com"; // Emisor del token
        $audience_claim = "terranova-fincadigital.com"; // Audiencia del token
        $issuedat_claim = time(); // Hora de emisión
        $notbefore_claim = $issuedat_claim; // Token no válido antes de esta hora
        $expire_claim = $issuedat_claim + 3600; // El token expira en 1 hora

        $payload = [
            "iss" => $issuer_claim,
            "aud" => $audience_claim,
            "iat" => $issuedat_claim,
            "nbf" => $notbefore_claim,
            "exp" => $expire_claim,
            "data" => [
                "user_id" => $user_id,
                "email" => $email
            ]
        ];

        // 3. Generar el JWT
        try {
            $jwt = JWT::encode($payload, $secret_key, 'HS256');
            http_response_code(200);
            echo json_encode([
                "message" => "Inicio de sesión exitoso.",
                "token" => $jwt,
                "expires" => $expire_claim
            ]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode([
                "message" => "No se pudo generar el token de acceso.",
                "error" => $e->getMessage()
            ]);
        }
    } else {
        // Contraseña incorrecta
        http_response_code(401); // No autorizado
        echo json_encode(["message" => "La contraseña es incorrecta."]);
    }
} else {
    // Usuario no encontrado
    http_response_code(401); // No autorizado
    echo json_encode(["message" => "El usuario no existe."]);
}
?>
