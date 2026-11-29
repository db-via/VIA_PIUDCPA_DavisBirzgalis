<?php

header("Content-Type: application/json");

require "db.php";


// =========================================
// GET ALL CELESTIAL BODIES
// =========================================

$result = $conn->query("
    SELECT *
    FROM celestial_bodies
    ORDER BY id
");

$bodies = [];

while ($row = $result->fetch_assoc()) {

    $body = [
        "id" => (int)$row["id"],
        "name" => $row["name"],
        "type" => $row["type"],

        "parent_id" =>
            $row["parent_id"] !== null
                ? (int)$row["parent_id"]
                : null,

        "x" =>
            $row["x_position"] !== null
                ? (float)$row["x_position"]
                : null,

        "size" => (int)$row["display_size"],

        "image" => $row["image_path"],
        "wiki" => $row["wiki_url"],
        "description" => $row["description"],
        "audio" => $row["audio_path"],

        "stats" => [],
        "moons" => []
    ];

    $bodies[$body["id"]] = $body;
}


// =========================================
// GET MANUALLY STORED STATISTICS
// =========================================

$statsResult = $conn->query("
    SELECT *
    FROM body_statistics
    WHERE LOWER(TRIM(stat_name)) != 'parent'
    ORDER BY id
");


while ($stat = $statsResult->fetch_assoc()) {

    $bodyId = (int)$stat["body_id"];

    if (isset($bodies[$bodyId])) {

        $bodies[$bodyId]["stats"][
            $stat["stat_name"]
        ] = $stat["stat_value"];
    }
}


// =========================================
// GENERATE PARENT STATISTICS
// =========================================

foreach ($bodies as $bodyId => $body) {

    if ($body["type"] === "Moon") {

        $parentId = $body["parent_id"];

        if (
            $parentId !== null &&
            isset($bodies[$parentId]) &&
            in_array(
                $bodies[$parentId]["type"],
                ["Planet", "Dwarf Planet"],
                true
            )
        ) {

            $bodies[$bodyId]["stats"]["Parent"] =
                $bodies[$parentId]["name"];

        } else {

            $bodies[$bodyId]["stats"]["Parent"] =
                "Unknown";
        }
    }
}


// =========================================
// FIND KERBOL AND PLANETS
// =========================================

$kerbol = null;
$planets = [];


// =========================================
// ATTACH MOONS TO PARENT PLANETS
// =========================================

foreach ($bodies as $body) {

    if ($body["type"] === "Moon") {

        $parentId = $body["parent_id"];

        if (
            $parentId !== null &&
            isset($bodies[$parentId]) &&
            in_array(
                $bodies[$parentId]["type"],
                ["Planet", "Dwarf Planet"],
                true
            )
        ) {

            $bodies[$parentId]["moons"][] =
                $body;
        }
    }
}


// =========================================
// BUILD THE MAIN RESULT
// =========================================

foreach ($bodies as $body) {

    if ($body["type"] === "Star") {

        $kerbol = $body;

    } elseif (
        $body["type"] === "Planet" ||
        $body["type"] === "Dwarf Planet"
    ) {

        $planets[] = $body;
    }
}


// =========================================
// RETURN JSON RESPONSE
// =========================================

echo json_encode(
    [
        "kerbol" => $kerbol,
        "planets" => $planets
    ],
    JSON_PRETTY_PRINT
);

$conn->close();