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

$bodyId = filter_var($_POST["id"] ?? null, FILTER_VALIDATE_INT);
if ($bodyId === false || $bodyId <= 0) {
    sendError("Invalid celestial body ID.", 400);
}
if (!in_array($type, ["Star", "Planet", "Moon", "Dwarf Planet"], true)) {
    sendError("Invalid celestial body type.", 400);
}
$parentId = $type === "Moon" ? filter_var($_POST["parent_id"] ?? null, FILTER_VALIDATE_INT) : null;
$xPosition = in_array($type, ["Planet", "Dwarf Planet"], true) ? readOrbitalNumber($_POST["x_position"] ?? null) : null;

// CHECK THAT BODY EXISTS
$bodyCheck =
    $conn->prepare("
        SELECT
            id,
            name,
            type,
            image_path,
            audio_path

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

    $bodyCheck->close();

sendError("Celestial body does not exist.", 404);
}


// RETRIEVE ORIGINAL BODY DATA
$originalBody =
    $bodyResult->fetch_assoc();

$originalImage =
    $originalBody["image_path"] ?? "";

$originalAudio =
    $originalBody["audio_path"] ?? "";

// VALIDATE CHANGED ASSETS
if (
    $image !== $originalImage &&
    !isValidAsset($image, "image")
) {

    sendError(
        "The selected image is invalid or does not exist.",
        400
    );
}


if (
    $audio !== $originalAudio &&
    !isValidAsset($audio, "audio")
) {

    sendError(
        "The selected audio file is invalid or does not exist.",
        400
    );
}

$bodyCheck->close();

// PROTECT THE CENTRAL STAR
if ($originalType === "Star") {

    if (
        $type !== "Star" ||
        $name !== $originalName
    ) {

        sendError("The central star's name and type cannot be changed.", 403);
    }
}

// PREVENT NEW STARS
if (
    $originalType !== "Star" &&
    $type === "Star"
) {

    sendError("Celestial bodies cannot be converted into stars.", 403);
}

// PREVENT INVALID BODY RELATIONSHIPS
if (
    $originalType !== $type &&
    $type === "Moon"
) {

    $childCheck =
        $conn->prepare("
            SELECT COUNT(*) AS child_count
            FROM celestial_bodies
            WHERE parent_id = ?
        ");

    $childCheck->bind_param(
        "i",
        $bodyId
    );

    $childCheck->execute();

    $childResult =
        $childCheck
            ->get_result()
            ->fetch_assoc();

    $childCount =
        (int)$childResult["child_count"];

    $childCheck->close();

    if ($childCount > 0) {

        sendError($originalName .
                " cannot become a moon because it has " .
                $childCount .
                " moon(s).", 409);
    }
}
// CHECK FOR DUPLICATE NAME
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

    $nameCheck->close();

sendError("Another celestial body already uses that name.", 409);
}

$nameCheck->close();

// TYPE-SPECIFIC VALUES
if ($type === "Moon") {

    if (
        $parentId === false ||
        $parentId === null ||
        $parentId <= 0
    ) {

        sendError("A moon must have a parent planet.", 400);
    }

    if ($parentId === $bodyId) {

        sendError("A celestial body cannot be its own parent.", 400);
    }

    // Check that the chosen parent is really a planet or dwarf planet.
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

        $parentCheck->close();

sendError("Invalid parent planet.", 400);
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
        $xPosition < 0 || $xPosition > 999.99
    ) {

        sendError("A planet must have a valid orbital position.", 400);
    }

    // Planets and dwarf planets don't use parent_id.
    $parentId =
        null;
}

else if ($type === "Star") {

    $parentId =
        null;

    $xPosition =
        null;
}

// UPDATE BODY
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

$stmt->execute();
$stmt->close();
$conn->close();
sendSuccess("Celestial body updated successfully.", ["id" => $bodyId, "name" => $name]);