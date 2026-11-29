<?php

function logRequest($statusCode, $message, $duration) {

    $log = [
        "timestamp" => date("c"),
        "method" => $_SERVER["REQUEST_METHOD"] ?? "UNKNOWN",
        "endpoint" => basename($_SERVER["SCRIPT_NAME"] ?? ""),
        "status" => $statusCode,
        "message" => $message,
        "duration_ms" => round($duration, 2)
    ];

    error_log(json_encode($log, JSON_UNESCAPED_UNICODE));
}