<?php

// ASSET CONFIGURATION
function getAssetConfig($type) {

    $config = [

        "image" => [

            "directories" => [
                "Images/Planets",
                "Images/Moons"
            ],

            "extensions" => [
                "png",
                "jpg",
                "jpeg",
                "webp",
                "gif"
            ]
        ],

        "audio" => [

            "directories" => [
                "Audio/Planet_Ambiance"
            ],

            "extensions" => [
                "mp3",
                "wav",
                "ogg"
            ]
        ]
    ];

    return $config[$type] ?? null;
}

// GET AVAILABLE ASSETS
function getAssets($type) {

    $config = getAssetConfig($type);

    if ($config === null) {
        return [];
    }

    $projectRoot = dirname(__DIR__);

    $assets = [];


    foreach ($config["directories"] as $directory) {

        $fullDirectory =
            $projectRoot .
            DIRECTORY_SEPARATOR .
            $directory;


        if (
            !is_dir($fullDirectory) ||
            is_link($fullDirectory)
        ) {

            continue;
        }


        $iterator = new RecursiveIteratorIterator(

            new RecursiveDirectoryIterator(
                $fullDirectory,
                FilesystemIterator::SKIP_DOTS
            )
        );


        foreach ($iterator as $file) {

            if (
                !$file->isFile() ||
                $file->isLink()
            ) {

                continue;
            }


            $extension = strtolower(
                $file->getExtension()
            );


            if (
                !in_array(
                    $extension,
                    $config["extensions"],
                    true
                )
            ) {

                continue;
            }


            $relativePath = substr(
                $file->getPathname(),
                strlen($projectRoot) + 1
            );


            $relativePath = str_replace(
                "\\",
                "/",
                $relativePath
            );


            $assets[] = $relativePath;
        }
    }


    sort(
        $assets,
        SORT_NATURAL | SORT_FLAG_CASE
    );


    return $assets;
}

// VALIDATE ASSET PATH
function isValidAsset($path, $type) {

    if (!is_string($path)) {

        return false;
    }


    // Empty paths are permitted.

    if ($path === "") {

        return true;
    }


    // Check whether the path belongs to the list of available assets.

    return in_array(
        $path,
        getAssets($type),
        true
    );
}