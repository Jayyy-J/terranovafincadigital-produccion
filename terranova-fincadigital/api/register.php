<?php
// Habilitar CORS y establecer cabeceras JSON
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Incluir la configuración de la base de datos y helpers
include_once './config/database.php';
include_once './utils/helpers.php';

// Validar que el método de la solicitud sea POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Método no permitido
    echo json_encode(["message" => "Método no permitido."]);
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Obtener los datos enviados en el cuerpo de la solicitud
$data = json_decode(file_get_contents("php://input"));

// Validar que los datos no estén vacíos
if (
    !isset($data->email) || empty($data->email) ||
    !isset($data->password) || empty($data->password)
) {
    http_response_code(400); // Solicitud incorrecta
    echo json_encode(["message" => "Datos incompletos. Se requiere email y contraseña."]);
    exit();
}

// Validar el formato del email
if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["message" => "Formato de email inválido."]);
    exit();
}

// Validar la longitud de la contraseña
if (strlen($data->password) < 8) {
    http_response_code(400);
    echo json_encode(["message" => "La contraseña debe tener al menos 8 caracteres."]);
    exit();
}

// Limpiar los datos para evitar XSS (aunque con JSON es menos probable, es buena práctica)
$email = htmlspecialchars(strip_tags($data->email));
$password = htmlspecialchars(strip_tags($data->password));

// 1. Verificar si el email ya existe
$query_check_user = "SELECT user_id FROM users WHERE email = :email LIMIT 1";
$stmt_check_user = $db->prepare($query_check_user);
$stmt_check_user->bindParam(':email', $email);
$stmt_check_user->execute();

if ($stmt_check_user->rowCount() > 0) {
    http_response_code(409); // Conflicto
    echo json_encode(["message" => "El email ya está registrado."]);
    exit();
}

// 2. Si no existe, proceder con el registro
$user_id = generate_uuid();
$password_hash = password_hash($password, PASSWORD_BCRYPT);

$query_insert_user = "INSERT INTO users (user_id, email, password_hash) VALUES (:user_id, :email, :password_hash)";
$stmt_insert_user = $db->prepare($query_insert_user);

// Vincular parámetros
$stmt_insert_user->bindParam(':user_id', $user_id);
$stmt_insert_user->bindParam(':email', $email);
$stmt_insert_user->bindParam(':password_hash', $password_hash);

if ($stmt_insert_user->execute()) {
    http_response_code(201); // Creado
    echo json_encode(["message" => "Usuario registrado exitosamente."]);
} else {
    http_response_code(503); // Servicio no disponible
    // En un caso real, aquí se registraría el error detallado en un log.
    echo json_encode(["message" => "No se pudo registrar el usuario."]);
}
?>
