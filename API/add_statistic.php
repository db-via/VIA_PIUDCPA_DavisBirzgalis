<?php

header("Content-Type: application/json");

require "db.php";

$bodyId =
    (int)(
        $_POST["body_id"]
        ?? 0
    );

$statName =
    trim(
        $_POST["stat_name"]
        ?? ""
    );

$statValue =
    trim(
        $_POST["stat_value"]
        ?? ""
    );


if (
    $bodyId <= 0 ||
    $statName === "" ||
    $statValue === ""
) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Body, statistic name and value are required."
    ]);

    exit;
}


$stmt =
    $conn->prepare("
        INSERT INTO body_statistics
        (
            body_id,
            stat_name,
            stat_value
        )
        VALUES (?, ?, ?)
    ");


$stmt->bind_param(
    "iss",
    $bodyId,
    $statName,
    $statValue
);


if ($stmt->execute()) {

    echo json_encode([
        "success" => true,
        "message" =>
            "Statistic added successfully."
    ]);

} else {

    echo json_encode([
        "success" => false,
        "message" =>
            "Database error: " .
            $stmt->error
    ]);
}


$stmt->close();

$conn->close();