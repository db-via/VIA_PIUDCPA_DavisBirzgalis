<?php

if (PHP_SAPI !== "cli") {
    exit(1);
}

echo "\n====== KERBOL SYSTEM SETUP ======\n\n";

// Check PHP version.
if (version_compare(PHP_VERSION, "8.0.0", "<")) {
    exit("[FAIL] PHP 8.0 or newer is required.\n");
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
$templatePath = __DIR__ . "/API/config.example.php";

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