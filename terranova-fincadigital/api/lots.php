<?php
// Headers
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Max-Age: 3600");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Includes
include_once './config/database.php';
include_once './utils/helpers.php';
include_once './middleware/auth.php'; // Protege el endpoint y nos da $auth_user_id

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

// Función de ayuda para verificar la propiedad de la finca
function verify_farm_ownership($db, $farm_id, $user_id) {
    $query = "SELECT farm_id FROM farms WHERE farm_id = :farm_id AND user_id = :user_id LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':farm_id', $farm_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    return $stmt->rowCount() > 0;
}

switch ($method) {
    case 'GET':
        handle_get_lots($db, $auth_user_id);
        break;
    case 'POST':
        handle_post_lot($db, $auth_user_id);
        break;
    default:
        http_response_code(405);
        echo json_encode(["message" => "Método no permitido."]);
        break;
}

function handle_get_lots($db, $user_id) {
    if (!isset($_GET['farm_id']) || empty($_GET['farm_id'])) {
        http_response_code(400);
        echo json_encode(["message" => "Se requiere el parámetro 'farm_id'."]);
        return;
    }
    $farm_id = htmlspecialchars(strip_tags($_GET['farm_id']));

    if (!verify_farm_ownership($db, $farm_id, $user_id)) {
        http_response_code(403); // Prohibido
        echo json_encode(["message" => "Acceso denegado. No eres propietario de esta finca."]);
        return;
    }

    $query = "SELECT lot_id, lot_name, area_hectares, crop_type, created_at FROM lots WHERE farm_id = :farm_id ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':farm_id', $farm_id);

    try {
        $stmt->execute();
        $lots = $stmt->fetchAll(PDO::FETCH_ASSOC);
        http_response_code(200);
        echo json_encode($lots);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["message" => "Error al obtener los lotes.", "error" => $e->getMessage()]);
    }
}

function handle_post_lot($db, $user_id) {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->farm_id) || !isset($data->lot_name) || empty(trim($data->lot_name))) {
        http_response_code(400);
        echo json_encode(["message" => "Los campos 'farm_id' y 'lot_name' son requeridos."]);
        return;
    }

    $farm_id = htmlspecialchars(strip_tags($data->farm_id));
    if (!verify_farm_ownership($db, $farm_id, $user_id)) {
        http_response_code(403);
        echo json_encode(["message" => "No se puede añadir un lote a una finca que no te pertenece."]);
        return;
    }

    $lot_id = generate_uuid();
    $lot_name = htmlspecialchars(strip_tags($data->lot_name));
    $area_hectares = isset($data->area_hectares) && is_numeric($data->area_hectares) ? $data->area_hectares : null;
    $crop_type = isset($data->crop_type) ? htmlspecialchars(strip_tags($data->crop_type)) : null;

    $query = "INSERT INTO lots (lot_id, farm_id, lot_name, area_hectares, crop_type) VALUES (:lot_id, :farm_id, :lot_name, :area_hectares, :crop_type)";
    $stmt = $db->prepare($query);

    $stmt->bindParam(':lot_id', $lot_id);
    $stmt->bindParam(':farm_id', $farm_id);
    $stmt->bindParam(':lot_name', $lot_name);
    $stmt->bindParam(':area_hectares', $area_hectares);
    $stmt->bindParam(':crop_type', $crop_type);

    try {
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Lote creado exitosamente.", "lot_id" => $lot_id]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "No se pudo crear el lote."]);
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            http_response_code(409);
            echo json_encode(["message" => "Ya existe un lote con este nombre en esta finca."]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error en la base de datos al crear el lote.", "error" => $e->getMessage()]);
        }
    }
}
?>
