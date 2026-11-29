<?php

header("Content-Type: application/json");

require "db.php";


$bodyId =
    (int)(
        $_GET["body_id"]
        ?? 0
    );


if ($bodyId <= 0) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Invalid celestial body."
    ]);

    exit;
}


$stmt =
    $conn->prepare("
        SELECT
            id,
            stat_name,
            stat_value

        FROM body_statistics

        WHERE body_id = ?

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


while (
    $row =
        $result->fetch_assoc()
) {

    $statistics[] = [
        "id" =>
            (int)$row["id"],

        "name" =>
            $row["stat_name"],

        "value" =>
            $row["stat_value"]
    ];
}


echo json_encode([
    "success" => true,
    "statistics" => $statistics
]);


$stmt->close();

$conn->close();