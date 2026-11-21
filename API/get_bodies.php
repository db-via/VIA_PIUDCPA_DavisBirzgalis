<?php

header("Content-Type: application/json");

require "db.php";

$sql = "
    SELECT *
    FROM celestial_bodies
    ORDER BY id
";

$result = $conn->query($sql);

$bodies = [];

while ($row = $result->fetch_assoc()) {
    $bodies[] = $row;
}

echo json_encode($bodies);