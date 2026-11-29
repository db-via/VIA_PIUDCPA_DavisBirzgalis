<?php

header("Content-Type: application/json");

require "db.php";


// =========================================
// GET VALUES
// =========================================

$statisticId = (int)(
    $_POST["id"] ?? 0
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


// =========================================
// FIND EXISTING STATISTIC
// =========================================

$statisticCheck = $conn->prepare("
    SELECT body_id, stat_name
    FROM body_statistics
    WHERE id = ?
");

$statisticCheck->bind_param(
    "i",
    $statisticId
);

$statisticCheck->execute();

$statisticResult =
    $statisticCheck->get_result();

$existingStatistic =
    $statisticResult->fetch_assoc();

$statisticCheck->close();


if (!$existingStatistic) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Statistic does not exist."
    ]);

    exit;
}

if (
    strcasecmp(
        trim($existingStatistic["stat_name"]),
        "Parent"
    ) === 0
) {

    echo json_encode([
        "success" => false,
        "message" =>
            "The Parent statistic cannot be edited manually."
    ]);

    exit;
}

$bodyId = (int)
    $existingStatistic["body_id"];


// =========================================
// CHECK FOR DUPLICATE STATISTIC
// =========================================

$duplicateCheck = $conn->prepare("
    SELECT id
    FROM body_statistics
    WHERE body_id = ?
    AND stat_name = ?
    AND id != ?
");

$duplicateCheck->bind_param(
    "isi",
    $bodyId,
    $statName,
    $statisticId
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
            "This celestial body already has another statistic named "
            . $statName . "."
    ]);

    exit;
}


// =========================================
// UPDATE STATISTIC
// =========================================

$stmt = $conn->prepare("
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