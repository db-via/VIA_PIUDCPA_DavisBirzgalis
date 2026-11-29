<?php

if (PHP_SAPI !== "cli") {
    exit(1);
}

echo "\n====== KERBOL SYSTEM SETUP ======\n\n";

// Check PHP version.
if (version_compare(PHP_VERSION, "8.0.0", "<")) {
    echo "[FAIL] PHP 8.0 or newer is required.\n";
    exit(1);
}

echo "[OK] PHP version: " . PHP_VERSION . "\n";

// Check required PHP extensions.
$extensions = ["mysqli", "mbstring"];

foreach ($extensions as $extension) {

    if (!extension_loaded($extension)) {
        echo "[FAIL] Missing PHP extension: $extension\n";
        exit(1);
    }

    echo "[OK] PHP extension: $extension\n";
}

// Prepare configuration.
$configPath = __DIR__ . "/API/config.php";
$templatePath = __DIR__ . "/API/config-example.php";

if (!file_exists($configPath)) {

    if (!copy($templatePath, $configPath)) {
        echo "[FAIL] Could not create configuration file.\n";
        exit(1);
    }

    echo "[OK] Configuration file created.\n";
    echo "Configure your MySQL credentials in API/config.php.\n";
    echo "Run start.bat again afterwards.\n";

    exit(1);
}

echo "[OK] Configuration file available.\n";

$config = require $configPath;

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Connect to MySQL.
try {

    $conn = new mysqli(
        $config["host"],
        $config["user"],
        $config["password"]
    );

} catch (mysqli_sql_exception $error) {

    echo "[FAIL] Could not connect to MySQL.\n";

    if ($error->getCode() === 2002 ||
        $error->getCode() === 2003) {

        echo "MySQL may not be installed or running.\n";

        echo "If already installed, start the MySQL service.\n";

        echo "Download MySQL if necessary:\n";

        echo "https://dev.mysql.com/downloads/mysql/\n";

        if (PHP_OS_FAMILY === "Windows") {

            exec('start "" "https://dev.mysql.com/downloads/mysql/"');
        }

    } elseif ($error->getCode() === 1045) {

        echo "Incorrect MySQL username or password.\n";
        echo "Check API/config.php.\n";

    } else {

        echo $error->getMessage() . "\n";
    }

    exit(1);
}

// Prepare the database.
try {

    $conn->set_charset("utf8mb4");

    echo "[OK] MySQL connection established.\n";

    $database = $config["database"];

    // Validate database name.
    if (!preg_match('/^[a-zA-Z0-9_]+$/D', $database)) {
        throw new RuntimeException("Invalid database name.");
    }

    // Create database if it does not exist.
    $conn->query("
        CREATE DATABASE IF NOT EXISTS `$database`
        CHARACTER SET utf8mb4
        COLLATE utf8mb4_0900_ai_ci
    ");

    echo "[OK] Database available: $database\n";

    $conn->close();

    // Execute database migrations.
    echo "\n====== DATABASE MIGRATIONS ======\n\n";

    $command = escapeshellarg(PHP_BINARY) . " " .
        escapeshellarg(__DIR__ . "/Database/migrate.php") . " " .
        escapeshellarg($database);

    passthru($command, $exitCode);

    if ($exitCode !== 0) {
        echo "[FAIL] Database migration failed.\n";
        exit(1);
    }

    echo "\n[OK] Environment setup completed.\n";

} catch (Throwable $error) {

    echo "[FAIL] " . $error->getMessage() . "\n";
    exit(1);
}