<?php

header("Content-Type: application/json");

require "db.php";


$statisticId =
    (int)(
        $_POST["id"]
        ?? 0
    );


if ($statisticId <= 0) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Invalid statistic ID."
    ]);

    exit;
}


$stmt =
    $conn->prepare("
        DELETE FROM body_statistics
        WHERE id = ?
    ");


$stmt->bind_param(
    "i",
    $statisticId
);


if ($stmt->execute()) {

    echo json_encode([
        "success" => true,
        "message" =>
            "Statistic deleted successfully."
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