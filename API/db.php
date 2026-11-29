<?php

require_once __DIR__ . "/response.php";

// MYSQL ERROR REPORTING
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// DATABASE CONNECTION
try {
    $config = require __DIR__ . "/config.php";

    $conn = new mysqli(
        $config["host"],
        $config["user"],
        $config["password"],
        $config["database"]
    );

    $conn->set_charset("utf8mb4");

} catch (Throwable $error) {
    error_log("Database connection error: " .$error->getMessage());
    sendError("Could not connect to the database.", 500);
}