<?php

function unggahFotoCloudinary(string $fileTmp): string
{
    // Ambil konfigurasi dari Environment Variables.
    $cloudName = getenv("CLOUDINARY_CLOUD_NAME") ?: "";
    $apiKey = getenv("CLOUDINARY_API_KEY") ?: "";
    $apiSecret = getenv("CLOUDINARY_API_SECRET") ?: "";

    // Cadangan konfigurasi untuk XAMPP.
    if ($cloudName === "" || $apiKey === "" || $apiSecret === "") {
        $configPath = __DIR__ . "/../config/cloudinary.php";

        if (file_exists($configPath)) {
            $config = require $configPath;

            $cloudName = $cloudName ?: ($config["cloud_name"] ?? "");
            $apiKey = $apiKey ?: ($config["api_key"] ?? "");
            $apiSecret = $apiSecret ?: ($config["api_secret"] ?? "");
        }
    }

    if ($cloudName === "" || $apiKey === "" || $apiSecret === "") {
        throw new Exception("Konfigurasi Cloudinary belum lengkap.");
    }

    if (!ini_get("allow_url_fopen")) {
        throw new Exception("PHP Stream tidak tersedia pada server.");
    }

    if (!is_file($fileTmp) || !is_readable($fileTmp)) {
        throw new Exception("File foto tidak dapat dibaca.");
    }

    $fileContent = file_get_contents($fileTmp);

    if ($fileContent === false) {
        throw new Exception("Gagal membaca file foto.");
    }

    $timestamp = time();
    $folder = "saviride/sepeda";

    $parameterString = "folder=" . $folder
        . "&timestamp=" . $timestamp;

    $signature = sha1($parameterString . $apiSecret);

    $url = "https://api.cloudinary.com/v1_1/"
        . rawurlencode($cloudName)
        . "/image/upload";

    // Siapkan data multipart/form-data.
    $boundary = "--------------------------" . bin2hex(random_bytes(16));

    $filename = basename($fileTmp);
    $filename = str_replace(
        ["\\", '"', "\r", "\n"],
        "_",
        $filename
    );

    $mimeType = function_exists("mime_content_type")
        ? mime_content_type($fileTmp)
        : "application/octet-stream";

    $fields = [
        "api_key" => $apiKey,
        "timestamp" => (string) $timestamp,
        "folder" => $folder,
        "signature" => $signature
    ];

    $body = "";

    foreach ($fields as $name => $value) {
        $body .= "--" . $boundary . "\r\n";
        $body .= 'Content-Disposition: form-data; name="' . $name . '"' . "\r\n\r\n";
        $body .= $value . "\r\n";
    }

    $body .= "--" . $boundary . "\r\n";
    $body .= 'Content-Disposition: form-data; name="file"; filename="' . $filename . '"' . "\r\n";
    $body .= "Content-Type: " . $mimeType . "\r\n\r\n";
    $body .= $fileContent . "\r\n";
    $body .= "--" . $boundary . "--\r\n";

    // Kirim foto menggunakan PHP Stream, tanpa cURL.
    $context = stream_context_create([
        "http" => [
            "method" => "POST",
            "header" => [
                "Content-Type: multipart/form-data; boundary=" . $boundary,
                "Content-Length: " . strlen($body),
                "Connection: close"
            ],
            "content" => $body,
            "timeout" => 60,
            "ignore_errors" => true
        ],
        "ssl" => [
            "verify_peer" => true,
            "verify_peer_name" => true
        ]
    ]);

    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        throw new Exception("Koneksi ke Cloudinary gagal.");
    }

    $httpCode = 0;

    if (isset($http_response_header)) {
        foreach ($http_response_header as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
                $httpCode = (int) $matches[1];
                break;
            }
        }
    }

    $result = json_decode($response, true);

    if (
        $httpCode < 200 ||
        $httpCode >= 300 ||
        empty($result["secure_url"])
    ) {
        throw new Exception(
            "Upload Cloudinary gagal. Periksa konfigurasi dan koneksi server."
        );
    }

    return $result["secure_url"];
}