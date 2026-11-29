<?php

require_once __DIR__ . "/response.php";

require_once __DIR__ . "/assets.php";

// CHECK REQUEST METHOD
if ($_SERVER["REQUEST_METHOD"] !== "GET") {

    header("Allow: GET");

    sendError(
        "Request method not allowed.",
        405
    );
}

// GET AVAILABLE ASSETS
$images = getAssets("image");

$audio = getAssets("audio");


// RETURN RESPONSE
sendSuccess(
    "Assets retrieved successfully.",
    [
        "images" => $images,
        "audio" => $audio
    ],
    200
);