<?php

header("Content-Type: application/json");

require "db.php";


// =========================================
// GET BODY ID
// =========================================

$bodyId =
    (int)(
        $_POST["id"]
        ?? 0
    );


if ($bodyId <= 0) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Invalid celestial body ID."
    ]);

    exit;
}


// =========================================
// CHECK THAT BODY EXISTS
// =========================================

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

    echo json_encode([
        "success" => false,
        "message" =>
            "Celestial body does not exist."
    ]);

    $check->close();

    exit;
}


$body =
    $result->fetch_assoc();


$bodyName =
    $body["name"];


$bodyType =
    $body["type"];


$check->close();

// =========================================
// PROTECT THE CENTRAL STAR
// =========================================

if ($bodyType === "Star") {

    echo json_encode([
        "success" => false,
        "message" =>
            "The central star cannot be deleted."
    ]);

    exit;
}


// =========================================
// PREVENT DELETING PLANETS WITH MOONS
// =========================================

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

        echo json_encode([
            "success" => false,
            "message" =>
                $bodyName .
                " cannot be deleted because it still has " .
                $moonCount .
                " moon(s). Reassign or delete the moons first."
        ]);

        exit;
    }
}


// =========================================
// DELETE BODY
// =========================================

$stmt =
    $conn->prepare("
        DELETE FROM celestial_bodies
        WHERE id = ?
    ");


$stmt->bind_param(
    "i",
    $bodyId
);


if (
    $stmt->execute()
) {

    if (
        $stmt->affected_rows > 0
    ) {

        echo json_encode([
            "success" => true,
            "message" =>
                $bodyName .
                " was deleted successfully."
        ]);

    } else {

        echo json_encode([
            "success" => false,
            "message" =>
                "Celestial body could not be deleted."
        ]);
    }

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