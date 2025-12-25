<?php
// debug_server_response.php

// URL of the local server API
$url = 'http://localhost:8000/api_get_quotation.php?id=1'; // Assuming ID 1 exists or at least triggers a response

echo "Fetching: $url\n";

// Use file_get_contents as fallback for curl
$options = [
    "http" => [
        "method" => "GET",
        "ignore_errors" => true,
        "header" => "User-Agent: DebugScript/1.0\r\n"
    ]
];
$context = stream_context_create($options);
$response = file_get_contents($url, false, $context);

echo "--- RAW RESPONSE BODY ---\n";
echo $response;
echo "\n--- END RESPONSE ---\n";

// Check for BOM or whitespace
$hex = bin2hex(substr($response, 0, 10));
echo "First 10 bytes hex: $hex\n";

json_decode($response);
if (json_last_error() !== JSON_ERROR_NONE) {
    echo "JSON Decode Error: " . json_last_error_msg() . "\n";
} else {
    echo "JSON Decode Success\n";
}
