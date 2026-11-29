<?php

header("Content-Type: application/json");

require "db.php";


// =========================================
// GET BODY ID
// =========================================

$bodyId = (int)(
    $_GET["body_id"] ?? 0
);


if ($bodyId <= 0) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Invalid celestial body."
    ]);

    exit;
}


// =========================================
// GET CELESTIAL BODY AND ITS PARENT
// =========================================

$bodyQuery = $conn->prepare("
    SELECT
        body.type,
        parent.name AS parent_name

    FROM celestial_bodies AS body

    LEFT JOIN celestial_bodies AS parent
        ON body.parent_id = parent.id
        AND parent.type IN (
            'Planet',
            'Dwarf Planet'
        )

    WHERE body.id = ?
");


$bodyQuery->bind_param(
    "i",
    $bodyId
);

$bodyQuery->execute();

$bodyResult =
    $bodyQuery->get_result();

$body =
    $bodyResult->fetch_assoc();

$bodyQuery->close();


if (!$body) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Celestial body does not exist."
    ]);

    exit;
}


// =========================================
// GET MANUALLY STORED STATISTICS
// =========================================

$stmt = $conn->prepare("
    SELECT
        id,
        stat_name,
        stat_value

    FROM body_statistics

    WHERE body_id = ?

    AND LOWER(TRIM(stat_name)) != 'parent'

    ORDER BY id
");


$stmt->bind_param(
    "i",
    $bodyId
);

$stmt->execute();

$result =
    $stmt->get_result();


$statistics = [];


while ($row = $result->fetch_assoc()) {

    $statistics[] = [

        "id" =>
            (int)$row["id"],

        "name" =>
            $row["stat_name"],

        "value" =>
            $row["stat_value"],

        "readonly" =>
            false
    ];
}


// =========================================
// GENERATE PARENT STATISTIC
// =========================================

if ($body["type"] === "Moon") {

    $statistics[] = [

        "id" =>
            null,

        "name" =>
            "Parent",

        "value" =>
            $body["parent_name"] ?? "Unknown",

        "readonly" =>
            true
    ];
}


// =========================================
// RETURN JSON RESPONSE
// =========================================

echo json_encode([
    "success" => true,
    "statistics" => $statistics
]);


$stmt->close();

$conn->close();