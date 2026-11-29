<?php

header("Content-Type: application/json; charset=utf-8");

// SUCCESS RESPONSE
function sendSuccess(
    $message,
    $data = [],
    $statusCode = 200
) {

    http_response_code($statusCode);

    echo json_encode(
        array_merge(
            $data,
            [
                "success" => true,
                "message" => $message
            ]
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// ERROR RESPONSE
function sendError(
    $message,
    $statusCode = 400
) {

    http_response_code($statusCode);

    echo json_encode(
        [
            "success" => false,
            "message" => $message
        ],
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// UNEXPECTED EXCEPTION HANDLING
set_exception_handler(
    function (Throwable $error) {

        error_log($error->getMessage());

        sendError(
            "An internal server error occurred.",
            500
        );
    }
);