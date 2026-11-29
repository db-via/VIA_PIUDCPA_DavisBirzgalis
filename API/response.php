<?php

require_once __DIR__ . "/logger.php";

header("Content-Type: application/json; charset=utf-8");

$requestStart = $_SERVER["REQUEST_TIME_FLOAT"] ?? microtime(true);

// SUCCESS RESPONSE
function sendSuccess($message, $data = [], $statusCode = 200) {

    global $requestStart;

    $duration = (microtime(true) - $requestStart) * 1000;

    logRequest($statusCode, $message, $duration);

    http_response_code($statusCode);

    echo json_encode(
        array_merge($data, [
            "success" => true,
            "message" => $message
        ]),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// ERROR RESPONSE
function sendError($message, $statusCode = 400) {

    global $requestStart;

    $duration = (microtime(true) - $requestStart) * 1000;

    logRequest($statusCode, $message, $duration);

    http_response_code($statusCode);

    echo json_encode([
        "success" => false,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// UNEXPECTED ERROR HANDLING
set_exception_handler(function (Throwable $error) {

    error_log($error->getMessage());

    sendError("An internal server error occurred.", 500);
});