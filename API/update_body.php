<?php

header("Content-Type: application/json");

require "db.php";


// =========================================
// GET VALUES
// =========================================

$bodyId =
    (int)(
        $_POST["id"]
        ?? 0
    );


$name =
    trim(
        $_POST["name"]
        ?? ""
    );


$type =
    trim(
        $_POST["type"]
        ?? ""
    );


$size =
    (int)(
        $_POST["size"]
        ?? 0
    );


$image =
    trim(
        $_POST["image"]
        ?? ""
    );


$audio =
    trim(
        $_POST["audio"]
        ?? ""
    );


$description =
    trim(
        $_POST["description"]
        ?? ""
    );


$parentId =
    (
        isset($_POST["parent_id"]) &&
        $_POST["parent_id"] !== ""
    )
        ? (int)$_POST["parent_id"]
        : null;


$xPosition =
    (
        isset($_POST["x_position"]) &&
        $_POST["x_position"] !== ""
    )
        ? (float)$_POST["x_position"]
        : null;


// =========================================
// VALIDATION
// =========================================

if ($bodyId <= 0) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Invalid celestial body ID."
    ]);

    exit;
}


if ($name === "") {

    echo json_encode([
        "success" => false,
        "message" =>
            "Celestial body name is required."
    ]);

    exit;
}


if ($size <= 0) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Display size must be greater than 0."
    ]);

    exit;
}


// Allowed database types.

$allowedTypes = [
    "Star",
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
        "message" =>
            "Invalid celestial body type."
    ]);

    exit;
}


// =========================================
// CHECK THAT BODY EXISTS
// =========================================

$bodyCheck =
    $conn->prepare("
        SELECT id
        FROM celestial_bodies
        WHERE id = ?
    ");


$bodyCheck->bind_param(
    "i",
    $bodyId
);


$bodyCheck->execute();


$bodyResult =
    $bodyCheck->get_result();


if (
    $bodyResult->num_rows === 0
) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Celestial body does not exist."
    ]);

    $bodyCheck->close();

    exit;
}


$bodyCheck->close();


// =========================================
// CHECK FOR DUPLICATE NAME
// =========================================

$nameCheck =
    $conn->prepare("
        SELECT id
        FROM celestial_bodies
        WHERE name = ?
        AND id != ?
    ");


$nameCheck->bind_param(
    "si",
    $name,
    $bodyId
);


$nameCheck->execute();


$nameResult =
    $nameCheck->get_result();


if (
    $nameResult->num_rows > 0
) {

    echo json_encode([
        "success" => false,
        "message" =>
            "Another celestial body already uses that name."
    ]);

    $nameCheck->close();

    exit;
}


$nameCheck->close();


// =========================================
// TYPE-SPECIFIC VALUES
// =========================================

if ($type === "Moon") {

    if (
        $parentId === null ||
        $parentId <= 0
    ) {

        echo json_encode([
            "success" => false,
            "message" =>
                "A moon must have a parent planet."
        ]);

        exit;
    }


    if ($parentId === $bodyId) {

        echo json_encode([
            "success" => false,
            "message" =>
                "A celestial body cannot be its own parent."
        ]);

        exit;
    }


    // Check that the chosen parent
    // is really a planet or dwarf planet.

    $parentCheck =
        $conn->prepare("
            SELECT id
            FROM celestial_bodies

            WHERE id = ?

            AND type IN (
                'Planet',
                'Dwarf Planet'
            )
        ");


    $parentCheck->bind_param(
        "i",
        $parentId
    );


    $parentCheck->execute();


    if (
        $parentCheck
            ->get_result()
            ->num_rows === 0
    ) {

        echo json_encode([
            "success" => false,
            "message" =>
                "Invalid parent planet."
        ]);

        $parentCheck->close();

        exit;
    }


    $parentCheck->close();


    // Moons do not use x_position.

    $xPosition =
        null;
}


else if (
    $type === "Planet" ||
    $type === "Dwarf Planet"
) {

    if (
        $xPosition === null ||
        $xPosition < 0
    ) {

        echo json_encode([
            "success" => false,
            "message" =>
                "A planet must have a valid orbital position."
        ]);

        exit;
    }


    // Planets and dwarf planets
    // don't use parent_id.

    $parentId =
        null;
}


else if ($type === "Star") {

    // Stars use neither of these
    // in the current database model.

    $parentId =
        null;


    $xPosition =
        null;
}


// =========================================
// UPDATE BODY
// =========================================

$stmt =
    $conn->prepare("
        UPDATE celestial_bodies

        SET
            name = ?,
            type = ?,
            parent_id = ?,
            x_position = ?,
            display_size = ?,
            image_path = ?,
            description = ?,
            audio_path = ?

        WHERE id = ?
    ");


$stmt->bind_param(
    "ssidisssi",
    $name,
    $type,
    $parentId,
    $xPosition,
    $size,
    $image,
    $description,
    $audio,
    $bodyId
);


// =========================================
// RESPONSE
// =========================================

if (
    $stmt->execute()
) {

    echo json_encode([
        "success" => true,
        "message" =>
            "Celestial body updated successfully.",
        "id" =>
            $bodyId,
        "name" =>
            $name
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