<?php

if (PHP_SAPI !== "cli") {
    exit(1);
}

$tests = [
    "asset_test.php",
    "database_test.php",
    "api_test.php"
];

foreach ($tests as $test) {

    echo "\n====== $test ======\n\n";

    $command = escapeshellarg(PHP_BINARY) . " " .
        escapeshellarg(__DIR__ . "/" . $test);

    passthru($command, $exitCode);

    if ($exitCode !== 0) {

        echo "\n[FAIL] Testing stopped.\n";
        exit(1);
    }
}

echo "\n[PASS] All tests completed successfully.\n";