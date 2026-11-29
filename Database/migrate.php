<?php

// Only allow execution from the command line.
if (PHP_SAPI !== "cli") {
    exit("CLI execution only.");
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$config = require __DIR__ . "/../API/config.php";

$database = $argv[1] ?? $config["database"];

try {
    $conn = new mysqli(
        $config["host"],
        $config["user"],
        $config["password"],
        $database
    );

    $conn->set_charset("utf8mb4");

    // Create migration tracking table.
    $conn->query("
        CREATE TABLE IF NOT EXISTS schema_migrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            migration_name VARCHAR(255) NOT NULL UNIQUE,
            applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Find previously applied migrations.
    $result = $conn->query("
        SELECT migration_name FROM schema_migrations
    ");

    $applied = [];

    while ($row = $result->fetch_assoc()) {
        $applied[] = $row["migration_name"];
    }

    // Find and sort migration files.
    $files = glob(__DIR__ . "/Migrations/*.sql");

    if (empty($files)) {
        echo "[FAIL] No migration files found.\n";
        exit(1);
    }

    sort($files);

    // Execute pending migrations.
    foreach ($files as $file) {

        $name = basename($file);

        if (in_array($name, $applied, true)) {
            echo "[SKIP] $name\n";
            continue;
        }

        $sql = file_get_contents($file);

        if ($sql === false || trim($sql) === "") {
            throw new RuntimeException("Invalid migration: $name");
        }

        // Execute all SQL statements in the file.
        $conn->multi_query($sql);

        while ($conn->more_results()) {
            $conn->next_result();
        }

        // Register successful migration.
        $stmt = $conn->prepare("
            INSERT INTO schema_migrations (migration_name)
            VALUES (?)
        ");

        $stmt->bind_param("s", $name);
        $stmt->execute();
        $stmt->close();

        echo "[OK] $name\n";
    }

    $conn->close();

    echo "\nMigrations completed successfully.\n";

} catch (Throwable $error) {

    echo "[ERROR] " . $error->getMessage() . "\n";

    exit(1);
}