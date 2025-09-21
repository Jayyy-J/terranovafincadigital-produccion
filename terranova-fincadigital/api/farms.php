<?php
// Habilitar CORS y establecer cabeceras JSON
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Incluir dependencias
include_once './config/database.php';
include_once './utils/helpers.php';

// El middleware de autenticación se encarga de validar el token y proporcionar $auth_user_id.
// Si el token no es válido, el script se detendrá allí.
// NOTA: La carga del .env ya la hace database.php, por lo que JWT_SECRET_KEY está disponible.
include_once './middleware/auth.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handle_get_farms($db, $auth_user_id);
        break;
    case 'POST':
        handle_post_farm($db, $auth_user_id);
        break;
    default:
        http_response_code(405); // Método no permitido
        echo json_encode(["message" => "Método no permitido."]);
        break;
}

function handle_get_farms($db, $user_id) {
    $query = "SELECT farm_id, farm_name, created_at FROM farms WHERE user_id = :user_id ORDER BY created_at DESC";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);

    try {
        $stmt->execute();
        $farms = $stmt->fetchAll(PDO::FETCH_ASSOC);

        http_response_code(200);
        echo json_encode($farms);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["message" => "Error al obtener las fincas.", "error" => $e->getMessage()]);
    }
}

function handle_post_farm($db, $user_id) {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->farm_name) || empty(trim($data->farm_name))) {
        http_response_code(400);
        echo json_encode(["message" => "El nombre de la finca es requerido."]);
        return;
    }

    $farm_name = htmlspecialchars(strip_tags($data->farm_name));
    $farm_id = generate_uuid();

    $query = "INSERT INTO farms (farm_id, user_id, farm_name) VALUES (:farm_id, :user_id, :farm_name)";

    $stmt = $db->prepare($query);

    $stmt->bindParam(':farm_id', $farm_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':farm_name', $farm_name);

    try {
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode([
                "message" => "Finca creada exitosamente.",
                "farm_id" => $farm_id
            ]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "No se pudo crear la finca."]);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        // Comprobar si es un error de clave única duplicada (farm_name)
        // El código de error '23000' es estándar para violaciones de integridad.
        if ($e->getCode() == 23000) {
             http_response_code(409); // Conflicto
             echo json_encode(["message" => "Ya existe una finca con este nombre."]);
        } else {
             echo json_encode(["message" => "Error en la base de datos al crear la finca.", "error" => $e->getMessage()]);
        }
    }
}

?>
