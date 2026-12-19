<?php

function unggahFotoCloudinary(string $fileTmp): string
{
    $configPath = __DIR__ . "/../config/cloudinary.php";

    if (!file_exists($configPath)) {
        throw new Exception("Konfigurasi Cloudinary tidak ditemukan.");
    }

    $config = require $configPath;

    $cloudName = $config["cloud_name"] ?? "";
    $apiKey = $config["api_key"] ?? "";
    $apiSecret = $config["api_secret"] ?? "";

    if ($cloudName === "" || $apiKey === "" || $apiSecret === "") {
        throw new Exception("Konfigurasi Cloudinary belum lengkap.");
    }

    if (!function_exists("curl_init")) {
        throw new Exception("Ekstensi cURL tidak tersedia.");
    }

    $timestamp = time();
    $folder = "saviride/sepeda";

    $parameterString = "folder=" . $folder
        . "&timestamp=" . $timestamp;

    $signature = sha1($parameterString . $apiSecret);

    $postData = [
        "file" => new CURLFile($fileTmp),
        "api_key" => $apiKey,
        "timestamp" => $timestamp,
        "folder" => $folder,
        "signature" => $signature
    ];

    $url = "https://api.cloudinary.com/v1_1/"
        . rawurlencode($cloudName)
        . "/image/upload";

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $postData,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_CONNECTTIMEOUT => 15
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);

    curl_close($ch);

    if ($response === false) {
        throw new Exception("Koneksi Cloudinary gagal: " . $curlError);
    }

    $result = json_decode($response, true);

    if (
        $httpCode < 200 ||
        $httpCode >= 300 ||
        empty($result["secure_url"])
    ) {
        throw new Exception(
            "Upload Cloudinary gagal. Periksa konfigurasi dan koneksi."
        );
    }

    return $result["secure_url"];
}
