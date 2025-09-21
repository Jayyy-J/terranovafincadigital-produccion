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
        handle_get_animals($db, $auth_user_id);
        break;
    case 'POST':
        handle_post_animal($db, $auth_user_id);
        break;
    default:
        http_response_code(405);
        echo json_encode(["message" => "Método no permitido."]);
        break;
}

function handle_get_animals($db, $user_id) {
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

    $query = "SELECT animal_id, animal_code, breed, birth_date, weight_kg, created_at FROM animals WHERE farm_id = :farm_id ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':farm_id', $farm_id);

    try {
        $stmt->execute();
        $animals = $stmt->fetchAll(PDO::FETCH_ASSOC);
        http_response_code(200);
        echo json_encode($animals);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["message" => "Error al obtener los animales.", "error" => $e->getMessage()]);
    }
}

function handle_post_animal($db, $user_id) {
    $data = json_decode(file_get_contents("php://input"));

    if (!isset($data->farm_id) || !isset($data->animal_code) || empty($data->animal_code)) {
        http_response_code(400);
        echo json_encode(["message" => "Los campos 'farm_id' y 'animal_code' son requeridos."]);
        return;
    }

    $farm_id = htmlspecialchars(strip_tags($data->farm_id));
    if (!verify_farm_ownership($db, $farm_id, $user_id)) {
        http_response_code(403);
        echo json_encode(["message" => "No se puede añadir un animal a una finca que no te pertenece."]);
        return;
    }

    $animal_id = generate_uuid();
    $animal_code = htmlspecialchars(strip_tags($data->animal_code));
    $breed = isset($data->breed) ? htmlspecialchars(strip_tags($data->breed)) : null;
    $birth_date = isset($data->birth_date) && !empty($data->birth_date) ? htmlspecialchars(strip_tags($data->birth_date)) : null;
    $weight_kg = isset($data->weight_kg) && is_numeric($data->weight_kg) ? $data->weight_kg : null;

    $query = "INSERT INTO animals (animal_id, farm_id, animal_code, breed, birth_date, weight_kg) VALUES (:animal_id, :farm_id, :animal_code, :breed, :birth_date, :weight_kg)";
    $stmt = $db->prepare($query);

    $stmt->bindParam(':animal_id', $animal_id);
    $stmt->bindParam(':farm_id', $farm_id);
    $stmt->bindParam(':animal_code', $animal_code);
    $stmt->bindParam(':breed', $breed);
    $stmt->bindParam(':birth_date', $birth_date);
    $stmt->bindParam(':weight_kg', $weight_kg);

    try {
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode(["message" => "Animal creado exitosamente.", "animal_id" => $animal_id]);
        } else {
            http_response_code(503);
            echo json_encode(["message" => "No se pudo crear el animal."]);
        }
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            http_response_code(409);
            echo json_encode(["message" => "Ya existe un animal con este código en esta finca."]);
        } else {
            http_response_code(500);
            echo json_encode(["message" => "Error en la base de datos al crear el animal.", "error" => $e->getMessage()]);
        }
    }
}
?>
