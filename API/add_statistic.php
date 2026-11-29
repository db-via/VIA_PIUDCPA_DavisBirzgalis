<?php

header("Content-Type: application/json");

require "db.php";


// =========================================
// GET VALUES
// =========================================

$bodyId = (int)(
    $_POST["body_id"] ?? 0
);

$statName = trim(
    $_POST["stat_name"] ?? ""
);

$statValue = trim(
    $_POST["stat_value"] ?? ""
);


// =========================================
// VALIDATION
// =========================================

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

// =========================================
// PROTECT AUTOMATIC STATISTICS
// =========================================

if (strcasecmp($statName, "Parent") === 0) {

    echo json_encode([
        "success" => false,
        "message" =>
            "The Parent statistic is generated automatically."
    ]);

    exit;
}

// =========================================
// CHECK FOR DUPLICATE STATISTIC
// =========================================

$duplicateCheck = $conn->prepare("
    SELECT id
    FROM body_statistics
    WHERE body_id = ?
    AND stat_name = ?
");

$duplicateCheck->bind_param(
    "is",
    $bodyId,
    $statName
);

$duplicateCheck->execute();

$duplicateResult =
    $duplicateCheck->get_result();

$duplicateExists =
    $duplicateResult->num_rows > 0;

$duplicateCheck->close();


if ($duplicateExists) {

    echo json_encode([
        "success" => false,
        "message" =>
            "This celestial body already has a statistic named "
            . $statName . "."
    ]);

    exit;
}


// =========================================
// INSERT STATISTIC
// =========================================

$stmt = $conn->prepare("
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