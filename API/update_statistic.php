<?php

header("Content-Type: application/json");

require "db.php";


$statisticId =
    (int)(
        $_POST["id"]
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
    $statisticId <= 0 ||
    $statName === "" ||
    $statValue === ""
) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Invalid statistic data."
    ]);

    exit;
}


$stmt =
    $conn->prepare("
        UPDATE body_statistics

        SET
            stat_name = ?,
            stat_value = ?

        WHERE id = ?
    ");


$stmt->bind_param(
    "ssi",
    $statName,
    $statValue,
    $statisticId
);


if ($stmt->execute()) {

    echo json_encode([
        "success" => true,
        "message" =>
            "Statistic updated successfully."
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