<?php
// verify_api_endpoint.php
require_once __DIR__ . '/src/Database.php';

$baseUrl = 'http://localhost:8000';
$cookie = '';

function request($url, $method = 'GET', $data = [], $cookie = '')
{
    $options = [
        'http' => [
            'header' => "Content-type: application/x-www-form-urlencoded\r\n" .
                ($cookie ? "Cookie: $cookie\r\n" : ""),
            'method' => $method,
            'content' => http_build_query($data),
            'ignore_errors' => true // Capture error responses
        ]
    ];
    $context = stream_context_create($options);
    $result = file_get_contents($url, false, $context);
    return [$result, $http_response_header ?? []];
}

echo "1. Authenticating...\n";
list($response, $headers) = request($baseUrl . '/index.php?action=login', 'POST', ['username' => 'ssingh84', 'password' => 'ssingh84']);

// Extract Cookie
foreach ($headers as $hdr) {
    if (preg_match('/^Set-Cookie:\s*([^;]+)/', $hdr, $matches)) {
        $cookie = $matches[1];
        break;
    }
}

if (!$cookie) {
    // Maybe PHPSESSID is already set or login failed?
    // Check output
    if (strpos($response, 'Invalid username') !== false) {
        die("FAILED: Authentication failed (Invalid credentials).\n");
    }
    echo "   Note: No Set-Cookie found. Assuming session might work or already active.\n";
} else {
    echo "   Authenticated. Cookie: $cookie\n";
}

// 2. Identify a valid Quotation ID
$db = Database::getInstance()->getConnection();
$stmt = $db->query("SELECT id, quote_no FROM quotations ORDER BY id DESC LIMIT 1");
$row = $stmt->fetch();

if (!$row) {
    die("FAILED: No quotations found in DB to test.\n");
}
$quoteId = $row['id'];
$quoteNo = $row['quote_no'];

echo "2. Testing API for Quote ID: $quoteId ($quoteNo)...\n";

list($response, $headers) = request("$baseUrl/index.php?action=get_quotation_details&id=$quoteId", 'GET', [], $cookie);

// Check status code (roughly)
$statusLine = $headers[0] ?? '';
echo "   Status: $statusLine\n";

if (strpos($statusLine, '200') === false) {
    echo "FAILED: HTTP Status not 200.\n";
    echo substr($response, 0, 500) . "\n";
    exit(1);
}

$json = json_decode($response, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo "FAILED: Invalid JSON.\n";
    echo "Response: " . substr($response, 0, 500) . "...\n";
    exit(1);
}

if (isset($json['error'])) {
    echo "FAILED: API returned error: " . $json['error'] . "\n";
    exit(1);
}

if ($json['id'] == $quoteId && $json['quote_no'] == $quoteNo) {
    echo "SUCCESS: API returned correct data for $quoteNo.\n";
    echo "   Customer: " . ($json['customer_name'] ?? 'N/A') . "\n";
    echo "   Total: " . $json['total_quote_value'] . "\n";
} else {
    echo "FAILED: Data mismatch.\n";
    print_r($json);
    exit(1);
}
