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
$statisticId = filter_var(
    $_POST["id"] ?? null,
    FILTER_VALIDATE_INT
);

$statName = trim($_POST["stat_name"] ?? "");

$statValue = trim($_POST["stat_value"] ?? "");

// BASIC VALIDATION
if (
    $statisticId === false ||
    $statisticId <= 0 ||
    $statName === "" ||
    $statValue === ""
) {

    sendError(
        "Invalid statistic data.",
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

// FIND EXISTING STATISTIC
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

$existingStatistic =
    $statisticCheck
        ->get_result()
        ->fetch_assoc();

$statisticCheck->close();

if (!$existingStatistic) {

    sendError(
        "Statistic does not exist.",
        404
    );
}

// PROTECT LEGACY PARENT STATISTICS
if (
    strcasecmp(
        trim($existingStatistic["stat_name"]),
        "Parent"
    ) === 0
) {

    sendError(
        "The Parent statistic cannot be edited manually.",
        403
    );
}

$bodyId = (int)
    $existingStatistic["body_id"];

// CHECK FOR DUPLICATE STATISTIC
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

$duplicateExists =
    $duplicateCheck->get_result()->num_rows > 0;

$duplicateCheck->close();

if ($duplicateExists) {

    sendError(
        "This celestial body already has another statistic named "
        . $statName . ".",
        409
    );
}

// UPDATE STATISTIC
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

$stmt->execute();

// CLOSE DATABASE CONNECTION
$stmt->close();

$conn->close();

// RETURN SUCCESS RESPONSE
sendSuccess(
    "Statistic updated successfully."
);