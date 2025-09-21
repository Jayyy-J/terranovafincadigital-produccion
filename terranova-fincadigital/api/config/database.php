<?php

// Permitir solicitudes desde cualquier origen (CORS)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

class Database {
    private $conn;

    // Método para obtener la conexión a la base de datos
    public function getConnection() {
        $this->conn = null;

        // Cargar variables de entorno desde el archivo .env
        $dotenv_path = __DIR__ . '/../.env';
        if (file_exists($dotenv_path)) {
            $lines = file($dotenv_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0) continue;
                list($name, $value) = explode('=', $line, 2);
                $name = trim($name);
                $value = trim($value);
                putenv(sprintf('%s=%s', $name, $value));
            }
        }

        $host = getenv('DB_HOST');
        $db_name = getenv('DB_NAME');
        $username = getenv('DB_USER');
        $password = getenv('DB_PASS');
        $port = getenv('DB_PORT');

        if (!$host || !$db_name || !$username) {
            // Esto es un error crítico, la aplicación no puede funcionar.
            http_response_code(500);
            echo json_encode(["message" => "Error de configuración del servidor: las variables de la base de datos no están configuradas."]);
            exit();
        }

        try {
            $this->conn = new PDO("mysql:host=" . $host . ";port=" . $port . ";dbname=" . $db_name, $username, $password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $exception) {
            // En un entorno de producción, no deberías mostrar detalles del error.
            http_response_code(500);
            echo json_encode([
                "message" => "Error de conexión a la base de datos.",
                "error" => $exception->getMessage() // Opcional: remover en producción
            ]);
            exit();
        }

        return $this->conn;
    }
}
?>
