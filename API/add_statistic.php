<?php

require_once __DIR__ . "/db.php";

// CHECK REQUEST METHOD
if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    header("Allow: POST");

    sendError(
        "Request method not allowed.",
        405
    );
}

// GET VALUES
$bodyId = filter_var(
    $_POST["body_id"] ?? null,
    FILTER_VALIDATE_INT
);

$statName = trim($_POST["stat_name"] ?? "");

$statValue = trim($_POST["stat_value"] ?? "");

// BASIC VALIDATION
if (
    $bodyId === false ||
    $bodyId <= 0 ||
    $statName === "" ||
    $statValue === ""
) {

    sendError(
        "Body, statistic name and value are required.",
        400
    );
}

// LENGTH VALIDATION
if (mb_strlen($statName, "UTF-8") > 100) {

    sendError(
        "Statistic name cannot exceed 100 characters.",
        400
    );
}


if (mb_strlen($statValue, "UTF-8") > 255) {

    sendError(
        "Statistic value cannot exceed 255 characters.",
        400
    );
}

// PROTECT AUTOMATIC STATISTICS
if (strcasecmp($statName, "Parent") === 0) {

    sendError(
        "The Parent statistic is generated automatically.",
        403
    );
}

// CHECK THAT BODY EXISTS
$bodyCheck = $conn->prepare("
    SELECT id
    FROM celestial_bodies
    WHERE id = ?
");

$bodyCheck->bind_param("i", $bodyId);

$bodyCheck->execute();

$bodyExists =
    $bodyCheck->get_result()->num_rows > 0;

$bodyCheck->close();


if (!$bodyExists) {

    sendError(
        "Celestial body does not exist.",
        404
    );
}

// CHECK FOR DUPLICATE STATISTIC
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

$duplicateExists =
    $duplicateCheck->get_result()->num_rows > 0;

$duplicateCheck->close();

if ($duplicateExists) {

    sendError(
        "This celestial body already has a statistic named "
        . $statName . ".",
        409
    );
}

// INSERT STATISTIC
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

$stmt->execute();

$insertedId = $stmt->insert_id;

// CLOSE DATABASE CONNECTION
$stmt->close();

$conn->close();

// RETURN SUCCESS RESPONSE
sendSuccess(
    "Statistic added successfully.",
    [
        "id" => $insertedId
    ],
    201
);