<?php

function check($condition, $message) {

    if (!$condition) {
        echo "[FAIL] $message\n";
        exit(1);
    }

    echo "[PASS] $message\n";
}

$url = "http://localhost:8000/API/get_bodies.php";

// Retrieve the API response.
$response = @file_get_contents($url);

check(
    $response !== false,
    "API request successful."
);

// Decode JSON response.
$data = json_decode($response, true);

check(
    json_last_error() === JSON_ERROR_NONE,
    "API returned valid JSON."
);

check(
    ($data["success"] ?? false) === true,
    "API reported success."
);

check(
    isset($data["kerbol"]),
    "API returned Kerbol."
);

check(
    isset($data["planets"]) &&
    is_array($data["planets"]),
    "API returned a planet array."
);

check(
    ($data["kerbol"]["type"] ?? "") === "Star",
    "Kerbol has the correct celestial body type."
);

echo "\nAPI tests completed successfully.\n";