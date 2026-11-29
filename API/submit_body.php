<?php

header("Content-Type: application/json");

require "db.php";


// ---------------------------------
// Read submitted form data
// ---------------------------------

$name =
    trim($_POST["name"] ?? "");

$type =
    trim($_POST["type"] ?? "");

$size =
    (int)($_POST["size"] ?? 0);

$image =
    trim($_POST["image"] ?? "");

$audio =
    trim($_POST["audio"] ?? "");

$description =
    trim($_POST["description"] ?? "");


// ---------------------------------
// Basic validation
// ---------------------------------

if ($name === "") {

    echo json_encode([
        "success" => false,
        "message" => "Name is required."
    ]);

    exit;
}


if ($size <= 0) {

    echo json_encode([
        "success" => false,
        "message" => "Size must be greater than zero."
    ]);

    exit;
}


$allowedTypes = [
    "Planet",
    "Moon",
    "Dwarf Planet"
];


if (
    !in_array(
        $type,
        $allowedTypes,
        true
    )
) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid celestial body type."
    ]);

    exit;
}


// ---------------------------------
// Check for duplicate name
// ---------------------------------

$nameCheck =
    $conn->prepare("
        SELECT id
        FROM celestial_bodies
        WHERE name = ?
    ");


$nameCheck->bind_param(
    "s",
    $name
);


$nameCheck->execute();


$nameResult =
    $nameCheck->get_result();


if ($nameResult->num_rows > 0) {

    echo json_encode([
        "success" => false,
        "message" =>
            "A celestial body with that name already exists."
    ]);

    exit;
}


// ---------------------------------
// Values depend on whether
// this is a moon or planet.
// ---------------------------------

$parentId = null;
$xPosition = null;


// ---------------------------------
// MOON
// ---------------------------------

if ($type === "Moon") {

    $parentId =
        (int)(
            $_POST["parent_id"]
            ?? 0
        );


    if ($parentId <= 0) {

        echo json_encode([
            "success" => false,
            "message" =>
                "Please select a parent planet."
        ]);

        exit;
    }


    // Make sure the chosen parent exists.
    $parentQuery =
        $conn->prepare("
            SELECT id
            FROM celestial_bodies
            WHERE id = ?
            AND type IN (
                'Planet',
                'Dwarf Planet'
            )
        ");


    $parentQuery->bind_param(
        "i",
        $parentId
    );


    $parentQuery->execute();


    $parentResult =
        $parentQuery->get_result();


    if (
        $parentResult->num_rows === 0
    ) {

        echo json_encode([
            "success" => false,
            "message" =>
                "Parent planet was not found."
        ]);

        exit;
    }
}


// ---------------------------------
// PLANET / DWARF PLANET
// ---------------------------------

else {

    $placeAfterId =
        (int)(
            $_POST["place_after"]
            ?? 0
        );


    $gap =
        (float)(
            $_POST["gap"]
            ?? 0
        );


    if (
        $placeAfterId <= 0 ||
        $gap <= 0
    ) {

        echo json_encode([
            "success" => false,
            "message" =>
                "Please choose a previous planet and gap."
        ]);

        exit;
    }


    // ---------------------------------
    // Find selected planet position
    // ---------------------------------

    $positionQuery =
        $conn->prepare("
            SELECT x_position
            FROM celestial_bodies
            WHERE id = ?
            AND type IN (
                'Planet',
                'Dwarf Planet'
            )
        ");


    $positionQuery->bind_param(
        "i",
        $placeAfterId
    );


    $positionQuery->execute();


    $positionResult =
        $positionQuery->get_result();


    $previousPlanet =
        $positionResult->fetch_assoc();


    if (!$previousPlanet) {

        echo json_encode([
            "success" => false,
            "message" =>
                "Previous planet was not found."
        ]);

        exit;
    }


    $previousPosition =
        (float)$previousPlanet[
            "x_position"
        ];


    // ---------------------------------
    // Calculate new planet position
    // ---------------------------------

    $xPosition =
        $previousPosition + $gap;


    // ---------------------------------
    // Shift every planet on the right
    // ---------------------------------

    $shiftQuery =
        $conn->prepare("
            UPDATE celestial_bodies

            SET
                x_position =
                x_position + ?

            WHERE
                x_position > ?

            AND type IN (
                'Planet',
                'Dwarf Planet'
            )
        ");


    $shiftQuery->bind_param(
        "dd",
        $gap,
        $previousPosition
    );


    if (!$shiftQuery->execute()) {

        echo json_encode([
            "success" => false,
            "message" =>
                "Could not move the existing planets."
        ]);

        exit;
    }
}


// ---------------------------------
// Insert new celestial body
// ---------------------------------

$stmt =
    $conn->prepare("
        INSERT INTO celestial_bodies
        (
            name,
            type,
            parent_id,
            x_position,
            display_size,
            image_path,
            wiki_url,
            description,
            audio_path
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            NULL,
            ?,
            ?
        )
    ");


$stmt->bind_param(
    "ssidisss",
    $name,
    $type,
    $parentId,
    $xPosition,
    $size,
    $image,
    $description,
    $audio
);


// ---------------------------------
// Run INSERT
// ---------------------------------

if ($stmt->execute()) {

    echo json_encode([
        "success" => true,
        "name" => $name,
        "id" => $stmt->insert_id,
        "x_position" => $xPosition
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