<?php

header("Content-Type: application/json");

// Make MySQL errors throw exceptions.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require "db.php";


// ---------------------------------
// Read submitted form data
// ---------------------------------

$name = trim($_POST["name"] ?? "");

$type = trim($_POST["type"] ?? "");

$size = (int)($_POST["size"] ?? 0);

$image = trim($_POST["image"] ?? "");

$audio = trim($_POST["audio"] ?? "");

$description = trim($_POST["description"] ?? "");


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


if (!in_array($type, $allowedTypes, true)) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid celestial body type."
    ]);

    exit;
}


// ---------------------------------
// Begin database transaction
// ---------------------------------

$transactionStarted = false;

try {

    $conn->begin_transaction();

    $transactionStarted = true;


    // ---------------------------------
    // Check for duplicate name
    // ---------------------------------

    $nameCheck = $conn->prepare("
        SELECT id
        FROM celestial_bodies
        WHERE name = ?
    ");

    $nameCheck->bind_param("s", $name);

    $nameCheck->execute();

    $nameResult = $nameCheck->get_result();

    $nameExists = $nameResult->num_rows > 0;

    $nameCheck->close();


    if ($nameExists) {

        throw new RuntimeException(
            "A celestial body with that name already exists."
        );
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

        $parentId = (int)(
            $_POST["parent_id"] ?? 0
        );


        if ($parentId <= 0) {

            throw new RuntimeException(
                "Please select a parent planet."
            );
        }


        // Make sure the chosen parent exists
        // and lock it during the transaction.

        $parentQuery = $conn->prepare("
            SELECT id
            FROM celestial_bodies
            WHERE id = ?
            AND type IN (
                'Planet',
                'Dwarf Planet'
            )
            FOR UPDATE
        ");


        $parentQuery->bind_param(
            "i",
            $parentId
        );

        $parentQuery->execute();

        $parentResult =
            $parentQuery->get_result();

        $parentExists =
            $parentResult->num_rows > 0;

        $parentQuery->close();


        if (!$parentExists) {

            throw new RuntimeException(
                "Parent planet was not found."
            );
        }
    }


    // ---------------------------------
    // PLANET / DWARF PLANET
    // ---------------------------------

    else {

        $placeAfterId = (int)(
            $_POST["place_after"] ?? 0
        );


        $gap = (float)(
            $_POST["gap"] ?? 0
        );


        if (
            $placeAfterId <= 0 ||
            $gap <= 0
        ) {

            throw new RuntimeException(
                "Please choose a previous planet and gap."
            );
        }


        // ---------------------------------
        // Find selected planet position
        // ---------------------------------

        $positionQuery = $conn->prepare("
            SELECT x_position
            FROM celestial_bodies
            WHERE id = ?
            AND type IN (
                'Planet',
                'Dwarf Planet'
            )
            FOR UPDATE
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

        $positionQuery->close();


        if (!$previousPlanet) {

            throw new RuntimeException(
                "Previous planet was not found."
            );
        }


        $previousPosition = (float)
            $previousPlanet["x_position"];


        // ---------------------------------
        // Calculate new planet position
        // ---------------------------------

        $xPosition =
            $previousPosition + $gap;


        // ---------------------------------
        // Shift every planet on the right
        // ---------------------------------

        $shiftQuery = $conn->prepare("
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


        $shiftQuery->execute();

        $shiftQuery->close();
    }


    // ---------------------------------
    // Insert new celestial body
    // ---------------------------------

    $stmt = $conn->prepare("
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

    $stmt->execute();

    $insertedId = $stmt->insert_id;

    $stmt->close();


    // ---------------------------------
    // Commit transaction
    // ---------------------------------

    $conn->commit();

    $transactionStarted = false;


    // ---------------------------------
    // Return successful response
    // ---------------------------------

    echo json_encode([
        "success" => true,
        "name" => $name,
        "id" => $insertedId,
        "x_position" => $xPosition
    ]);

}


// ---------------------------------
// Handle database errors
// ---------------------------------

catch (mysqli_sql_exception $error) {

    if ($transactionStarted) {

        $conn->rollback();
    }


    error_log($error->getMessage());


    echo json_encode([
        "success" => false,
        "message" =>
            "Database operation failed. Changes were rolled back."
    ]);

}


// ---------------------------------
// Handle validation errors
// ---------------------------------

catch (RuntimeException $error) {

    if ($transactionStarted) {

        $conn->rollback();
    }


    echo json_encode([
        "success" => false,
        "message" => $error->getMessage()
    ]);

}


// ---------------------------------
// Close database connection
// ---------------------------------

finally {

    $conn->close();
}