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

// GET STATISTIC ID
$statisticId = filter_var(
    $_POST["id"] ?? null,
    FILTER_VALIDATE_INT
);

// VALIDATION
if (
    $statisticId === false ||
    $statisticId <= 0
) {

    sendError(
        "Invalid statistic ID.",
        400
    );
}

// CHECK THAT STATISTIC EXISTS
$statisticCheck = $conn->prepare("
    SELECT stat_name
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

// PROTECT AUTOMATIC STATISTICS
if (
    strcasecmp(
        trim($existingStatistic["stat_name"]),
        "Parent"
    ) === 0
) {

    sendError(
        "The Parent statistic cannot be deleted manually.",
        403
    );
}

// DELETE STATISTIC
$stmt = $conn->prepare("
    DELETE FROM body_statistics
    WHERE id = ?
");

$stmt->bind_param(
    "i",
    $statisticId
);

$stmt->execute();

$deleted =
    $stmt->affected_rows > 0;

// CLOSE DATABASE CONNECTION
$stmt->close();

$conn->close();

// RETURN RESPONSE
if (!$deleted) {

    sendError(
        "Statistic does not exist.",
        404
    );
}

sendSuccess(
    "Statistic deleted successfully."
);