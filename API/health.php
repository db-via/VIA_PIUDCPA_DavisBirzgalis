<?php

require_once __DIR__ . "/db.php";

// Check database availability.
$conn->query("SELECT 1");

$conn->close();

sendSuccess("Application is operational.", [
    "status" => "healthy",
    "database" => "connected",
    "timestamp" => date("c")
]);