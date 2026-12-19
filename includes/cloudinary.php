
<?php

function unggahFotoCloudinary(string $fileTmp): string
{
    // Ambil konfigurasi dari Environment Variables.
    $cloudName = getenv("CLOUDINARY_CLOUD_NAME") ?: "";
    $apiKey = getenv("CLOUDINARY_API_KEY") ?: "";
    $apiSecret = getenv("CLOUDINARY_API_SECRET") ?: "";

    // Cadangan konfigurasi lokal XAMPP.
    if ($cloudName === "" || $apiKey === "" || $apiSecret === "") {
        $configPath = __DIR__ . "/../config/cloudinary.php";

        if (is_file($configPath)) {
            $config = require $configPath;

            $cloudName = $cloudName ?: ($config["cloud_name"] ?? "");
            $apiKey = $apiKey ?: ($config["api_key"] ?? "");
            $apiSecret = $apiSecret ?: ($config["api_secret"] ?? "");
        }
    }

    if ($cloudName === "" || $apiKey === "" || $apiSecret === "") {
        error_log("[Cloudinary] Konfigurasi belum lengkap.");
        throw new Exception("Konfigurasi Cloudinary belum lengkap.");
    }

    if (!ini_get("allow_url_fopen")) {
        error_log("[Cloudinary] allow_url_fopen tidak aktif.");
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

    // Signature Cloudinary.
    $parameterString = "folder=" . $folder
        . "&timestamp=" . $timestamp;

    $signature = sha1($parameterString . $apiSecret);

    $url = "https://api.cloudinary.com/v1_1/"
        . rawurlencode($cloudName)
        . "/image/upload";

    // Siapkan multipart/form-data.
    $boundary = "--------------------------" . bin2hex(random_bytes(16));

    $filename = basename($fileTmp);
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);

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

    // Konfigurasi koneksi PHP Stream.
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

    // Kirim permintaan ke Cloudinary.
    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        $lastError = error_get_last();

        error_log(
            "[Cloudinary] Koneksi gagal: " .
            ($lastError["message"] ?? "Penyebab tidak diketahui")
        );

        throw new Exception("Koneksi ke Cloudinary gagal.");
    }

    // Ambil kode HTTP.
    $httpCode = 0;

    if (isset($http_response_header)) {
        foreach ($http_response_header as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
                $httpCode = (int) $matches[1];
            }
        }
    }

    $result = json_decode($response, true);

    // Periksa respons Cloudinary.
    if (
        $httpCode < 200 ||
        $httpCode >= 300 ||
        !is_array($result) ||
        empty($result["secure_url"])
    ) {
        $errorMessage = is_array($result)
            ? ($result["error"]["message"] ?? "Respons tidak valid")
            : "Respons bukan JSON yang valid";

        error_log(
            "[Cloudinary] HTTP " . $httpCode .
            " | " . substr($errorMessage, 0, 500)
        );

        throw new Exception(
            "Upload Cloudinary gagal. Periksa log server."
        );
    }

    return $result["secure_url"];
}
