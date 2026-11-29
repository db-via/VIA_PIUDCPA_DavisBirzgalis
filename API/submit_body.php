<?php

require_once __DIR__ . "/assets.php";

// CHECK REQUEST METHOD
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: POST");
    sendError("Request method not allowed.", 405);
}

require_once __DIR__ . "/db.php";

// GET VALUES AND VALIDATE INPUT TYPES
foreach (["name", "type", "image", "audio", "description"] as $field) {
    if (isset($_POST[$field]) && !is_string($_POST[$field])) {
        sendError("Invalid value for " . $field . ".", 400);
    }
}

$name = trim($_POST["name"] ?? "");
$type = trim($_POST["type"] ?? "");
$size = filter_var($_POST["size"] ?? null, FILTER_VALIDATE_INT);
$image = trim($_POST["image"] ?? "");
$audio = trim($_POST["audio"] ?? "");
$description = trim($_POST["description"] ?? "");

// VALIDATE LENGTHS AND RANGES
if ($name === "" || mb_strlen($name, "UTF-8") > 100) {
    sendError("Name must contain 1–100 characters.", 400);
}
if ($size === false || $size < 1 || $size > 200) {
    sendError("Display size must be an integer between 1 and 200.", 400);
}
foreach (["Description" => [$description, 5000],
          "Image path" => [$image, 255],
          "Audio path" => [$audio, 255]] as $label => [$value, $limit]) {
    if (!mb_check_encoding($value, "UTF-8") || mb_strlen($value, "UTF-8") > $limit) {
        sendError($label . " must be valid UTF-8 and cannot exceed " . $limit . " characters.", 400);
    }
}
if (!mb_check_encoding($name, "UTF-8")) {
    sendError("Name must be valid UTF-8.", 400);
}

function readOrbitalNumber($value) {
    if (!is_string($value) || !preg_match('/^(?:[0-9]+(?:\.[0-9]{1,2})?|\.[0-9]{1,2})$/D', $value)) {
        return null;
    }
    $number = (float)$value;
    return is_finite($number) && $number <= 999.99 ? $number : null;
}

if (!in_array($type, ["Planet", "Moon", "Dwarf Planet"], true)) {
    sendError("Invalid celestial body type.", 400);
}

// VALIDATE SELECTED ASSETS
if (!isValidAsset($image, "image")) {

    sendError(
        "The selected image is invalid or does not exist.",
        400
    );
}


if (!isValidAsset($audio, "audio")) {

    sendError(
        "The selected audio file is invalid or does not exist.",
        400
    );
}

// Begin database transaction
$transactionStarted = false;

try {

    $conn->begin_transaction();

    $transactionStarted = true;

    // Check for duplicate name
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

        throw new RuntimeException("A celestial body with that name already exists.", 409);
    }

    // Values depend on whether this is a moon or planet.
    $parentId = null;

    $xPosition = null;

    // MOON
    if ($type === "Moon") {

        $parentId = filter_var($_POST["parent_id"] ?? null, FILTER_VALIDATE_INT);

        if ($parentId <= 0) {

            throw new RuntimeException(
                "Please select a parent planet."
            );
        }

        // Make sure the chosen parent exists and lock it during the transaction.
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
                "Parent planet was not found.", 404
            );
        }
    }

    // PLANET / DWARF PLANET
    else {

        $placeAfterId = filter_var($_POST["place_after"] ?? null, FILTER_VALIDATE_INT);

        $gap = readOrbitalNumber($_POST["gap"] ?? null);

        if (
            $placeAfterId <= 0 ||
            $gap === null || $gap < 0.01
        ) {

            throw new RuntimeException(
                "Please choose a previous planet and gap."
            );
        }

        // Find selected planet position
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
                "Previous planet was not found.", 404
            );
        }

        if ($previousPlanet["x_position"] === null) {
            throw new RuntimeException("Previous planet has no orbital position.", 409);
        }

        $previousPosition = (float)
            $previousPlanet["x_position"];

        // Calculate new planet position
        $xPosition =
            round($previousPosition + $gap, 2);

        // Lock affected planets and check that all shifted positions fit DECIMAL(5,2).
        $rangeCheck = $conn->prepare("
            SELECT x_position FROM celestial_bodies
            WHERE x_position > ? AND type IN ('Planet', 'Dwarf Planet')
            FOR UPDATE
        ");
        $rangeCheck->bind_param("d", $previousPosition);
        $rangeCheck->execute();
        $rangeResult = $rangeCheck->get_result();
        $overflow = $xPosition > 999.99;
        while ($row = $rangeResult->fetch_assoc()) {
            if (round((float)$row["x_position"] + $gap, 2) > 999.99) {
                $overflow = true;
            }
        }
        $rangeCheck->close();
        if ($overflow) {
            throw new RuntimeException("Orbital gap would exceed the maximum position of 999.99.", 409);
        }

        // Shift every planet on the right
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

    // Insert new celestial body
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

    // Run INSERT
    $stmt->execute();

    $insertedId = $stmt->insert_id;

    $stmt->close();

    // Commit transaction
    $conn->commit();

    $transactionStarted = false;

    $responseData = [
        "name" => $name,
        "id" => $insertedId,
        "x_position" => $xPosition
    ];

} catch (mysqli_sql_exception $error) {
    if ($transactionStarted) {
        $conn->rollback();
    }
    error_log($error->getMessage());
    $conn->close();
    sendError("Database operation failed. Changes were rolled back.", 500);

} catch (RuntimeException $error) {
    if ($transactionStarted) {
        $conn->rollback();
    }
    $conn->close();
    $status = in_array($error->getCode(), [400, 404, 409], true)
        ? $error->getCode() : 400;
    sendError($error->getMessage(), $status);

} catch (Throwable $error) {
    if ($transactionStarted) {
        $conn->rollback();
    }
    $conn->close();
    throw $error;
}

$conn->close();
sendSuccess("Celestial body added successfully.", $responseData, 201);
