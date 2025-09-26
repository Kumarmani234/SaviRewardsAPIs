<?php
// ------------------- CONFIG -------------------
$clientSecret = '783437e860f0417810f8be19a717b908'; 
$tokenFile = __DIR__ . '/storage/woohoo_token.txt';

if (file_exists($tokenFile)) {
    $bearerToken = trim(file_get_contents($tokenFile));
} else {
    die("Token file missing. Please generate the token first.\n");
}

$httpMethod   = 'GET';

// For all orders
$apiUrl = 'https://sandbox.woohoo.in/rest/v3/catalog/products';

// For single order (by refno), uncomment below
// $refno = 'FGH001000000aDbc';
// $apiUrl = "https://sandbox.woohoo.in/rest/v3/orders/$refno";

$requestBody = ''; // GET → no body

// ------------------- FUNCTIONS -------------------
function sortParams(array &$params) {
    ksort($params);
    foreach ($params as &$value) {
        if (is_array($value)) sortParams($value);
    }
}
function sortQueryParams($queryParam) {
    $query = explode('&', $queryParam);
    sort($query, SORT_STRING);
    return implode('&', $query);
}
function getBaseString($url, $httpMethod, $body='') {
    $parts = [strtoupper($httpMethod)];
    $urlParts = explode('?', $url);
    $apiUrl = $urlParts[0];

    if (isset($urlParts[1])) {
        $parts[] = rawurlencode($apiUrl.'?'.sortQueryParams($urlParts[1]));
    } else {
        $parts[] = rawurlencode($apiUrl);
    }
    if ($body) {
        $json = json_decode($body, true);
        sortParams($json);
        $parts[] = rawurlencode(json_encode($json, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
    }
    return implode('&', $parts);
}

// ------------------- GENERATE SIGNATURE -------------------
$baseString = getBaseString($apiUrl, $httpMethod, $requestBody);
$signature  = hash_hmac('sha512', $baseString, $clientSecret);

// ------------------- DATE -------------------
$dateAtClient = (new DateTime("now", new DateTimeZone("Asia/Kolkata")))->format(DateTime::ATOM);

// ------------------- SEND API REQUEST -------------------
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $httpMethod);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer $bearerToken",
    "dateAtClient: $dateAtClient",
    "signature: $signature",
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// ------------------- OUTPUT -------------------
echo "HTTP Status: $httpCode\n";
echo "Signature: $signature\n";
echo "Response:\n$response\n";
