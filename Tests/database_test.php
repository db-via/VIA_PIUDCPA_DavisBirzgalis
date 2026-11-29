<?php

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$config = require __DIR__ . "/../API/config.php";

$database = $argv[1] ?? $config["database"];

function check($condition, $message) {

    if (!$condition) {
        echo "[FAIL] $message\n";
        exit(1);
    }

    echo "[PASS] $message\n";
}

try {

    $conn = new mysqli(
        $config["host"],
        $config["user"],
        $config["password"],
        $database
    );

    $conn->set_charset("utf8mb4");

    check(true, "Database connection established.");

    // Check required database tables.
    $tables = [
        "celestial_bodies",
        "body_statistics",
        "schema_migrations"
    ];

    foreach ($tables as $table) {

        $result = $conn->query("SHOW TABLES");

        $found = false;

        while ($row = $result->fetch_row()) {

            if ($row[0] === $table) {
                $found = true;
            }
        }

        check($found, "Table $table exists.");
    }

    // Check applied migrations.
    $result = $conn->query(
        "SELECT migration_name FROM schema_migrations"
    );

    $applied = [];

    while ($row = $result->fetch_assoc()) {
        $applied[] = $row["migration_name"];
    }

    $files = glob(
        __DIR__ . "/../Database/Migrations/*.sql"
    );

    check(count($files) > 0, "Migration files available.");

    foreach ($files as $file) {

        $name = basename($file);

        check(
            in_array($name, $applied, true),
            "Migration $name applied."
        );
    }

    // Check that Kerbol exists.
    $result = $conn->query("
        SELECT id FROM celestial_bodies
        WHERE name = 'Kerbol'
        AND type = 'Star'
    ");

    check(
        $result->num_rows === 1,
        "Kerbol exists as a star."
    );

    $conn->close();

    echo "\nDatabase tests completed successfully.\n";

} catch (Throwable $error) {

    echo "[ERROR] " . $error->getMessage() . "\n";

    exit(1);
}