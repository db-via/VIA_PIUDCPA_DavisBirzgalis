<?php

header("Content-Type: application/json");

require "db.php";


// Get all celestial bodies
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


// Get statistics
$statsResult = $conn->query("
    SELECT *
    FROM body_statistics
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


// Find Kerbol and planets
$kerbol = null;
$planets = [];


// First attach moons to planets
foreach ($bodies as $body) {

    if ($body["type"] === "Moon") {

        $parentId = $body["parent_id"];

        if (isset($bodies[$parentId])) {

            $bodies[$parentId]["moons"][] =
                $body;
        }
    }
}


// Then build the main result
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


echo json_encode(
    [
        "kerbol" => $kerbol,
        "planets" => $planets
    ],
    JSON_PRETTY_PRINT
);