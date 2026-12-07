
<?php


$configFile = __DIR__ . "/config.local.php";

if (!file_exists($configFile)) {

    http_response_code(500);
    header("Content-Type: application/json");

    echo json_encode([
        "success" => false,
        "data" => null,
        "message" => "Server setup missing. Copy config.example.php to config.local.php."
    ]);

    exit;
}

$config = require $configFile;


$required = ["server", "database", "username", "password"];

foreach ($required as $key) {

    if (!array_key_exists($key, $config)) {

        http_response_code(500);
        header("Content-Type: application/json");

        echo json_encode([
            "success" => false,
            "data" => null,
            "message" => "Invalid database configuration."
        ]);

        exit;
    }
}

// Connect to SQL Server
$conn = sqlsrv_connect($config["server"], [
    "Database" => $config["database"],
    "Uid" => $config["username"],
    "PWD" => $config["password"],
    "CharacterSet" => "UTF-8"
]);

if ($conn === false) {

    
    error_log(print_r(sqlsrv_errors(), true));

    http_response_code(500);
    header("Content-Type: application/json");

    echo json_encode([
        "success" => false,
        "data" => null,
        "message" => "Database connection failed."
    ]);

    exit;
}

?>
