<?php

require_once __DIR__ . "/response.php";

// CHECK REQUEST METHOD
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    sendError("Request method not allowed.", 405);
}

require_once __DIR__ . "/db.php";

$bodyId = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
if ($bodyId === false || $bodyId <= 0) {
    sendError("Invalid celestial body ID.", 400);
}

// CHECK THAT BODY EXISTS
$check =
    $conn->prepare("
        SELECT
            id,
            name,
            type
        FROM celestial_bodies
        WHERE id = ?
    ");

$check->bind_param(
    "i",
    $bodyId
);

$check->execute();

$result =
    $check->get_result();

if (
    $result->num_rows === 0
) {

    $check->close();

sendError("Celestial body does not exist.", 404);
}

$body =
    $result->fetch_assoc();

$bodyName =
    $body["name"];

$bodyType =
    $body["type"];

$check->close();

// PROTECT THE CENTRAL STAR
if ($bodyType === "Star") {

    sendError("The central star cannot be deleted.", 403);
}

// PREVENT DELETING PLANETS WITH MOONS
if (
    $bodyType === "Planet" ||
    $bodyType === "Dwarf Planet"
) {

    $moonCheck =
        $conn->prepare("
            SELECT COUNT(*) AS moon_count
            FROM celestial_bodies
            WHERE parent_id = ?
        ");

    $moonCheck->bind_param(
        "i",
        $bodyId
    );

    $moonCheck->execute();

    $moonResult =
        $moonCheck
            ->get_result()
            ->fetch_assoc();

    $moonCount =
        (int)$moonResult["moon_count"];

    $moonCheck->close();

    if ($moonCount > 0) {

        sendError($bodyName .
                " cannot be deleted because it still has " .
                $moonCount .
                " moon(s). Reassign or delete the moons first.", 409);
    }
}

// DELETE BODY
$stmt =
    $conn->prepare("
        DELETE FROM celestial_bodies
        WHERE id = ?
    ");

$stmt->bind_param(
    "i",
    $bodyId
);

$stmt->execute();
$deleted = $stmt->affected_rows > 0;
$stmt->close();
$conn->close();
if (!$deleted) {
    sendError("Celestial body does not exist.", 404);
}
sendSuccess($bodyName . " was deleted successfully.");
