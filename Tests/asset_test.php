<?php

require_once __DIR__ . "/../API/assets.php";

function check($condition, $message) {

    if (!$condition) {
        echo "[FAIL] $message\n";
        exit(1);
    }

    echo "[PASS] $message\n";
}

// Retrieve available images.
$images = getAssets("image");

// Test that images are available.
check(
    count($images) > 0,
    "Image assets are available."
);

// Test a valid image.
check(
    isValidAsset($images[0], "image"),
    "Existing image is accepted."
);

// Test an invalid image.
check(
    !isValidAsset("nonexistent.png", "image"),
    "Nonexistent image is rejected."
);

// Test an invalid file extension.
check(
    !isValidAsset("Images/test.php", "image"),
    "Invalid image path is rejected."
);

// Test empty image selection.
check(
    isValidAsset("", "image"),
    "Empty image selection is accepted."
);

echo "\nAsset tests completed successfully.\n";