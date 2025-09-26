<?php
// ------------------- CONFIG -------------------
$clientSecret = '783437e860f0417810f8be19a717b908'; // Your Qwikcilver client secret
$tokenFile = __DIR__ . '/storage/woohoo_token.txt';

if (file_exists($tokenFile)) {
    $bearerToken = trim(file_get_contents($tokenFile));
} else {
    die("Token file missing. Please generate the token first.\n");
}

$httpMethod   = 'POST';
$apiUrl       = 'https://sandbox.woohoo.in/rest/v3/orders';

// ------------------- REQUEST BODY -------------------
$requestBody = json_encode([
  "address" => [
    "salutation" => "Mr.",
    "firstname"  => "Jhon",
    "lastname"   => "Deo",
    "email"      => "jhon.deo@gmail.com",
    "telephone"  => "+919999999999", 
    "line1"      => "address details1",
    "line2"      => "address details 2",
    "city"       => "bangalore",
    "region"     => "Karnataka",
    "country"    => "IN",
    "postcode"   => "560076",
    "billToThis" => true,
    "gstn"       => "1234567890",
    "code"       => "123"
  ],
  "billing" => [
    "salutation" => "Mr.",
    "firstname"  => "Bharat",
    "lastname"   => "Gupta",
    "email"      => "bharath@ozrit.com",
    "telephone"  => "+7382373824",
    "line1"      => "FLAT NO.303, A BLOCK, THE PLATINA, Gachibowli Road, Gachibowli Sub Post Office, Gachibowli, Hyderabad, Rangareddy, Telangana, 500032",
    "line2"      => "FLAT NO.303, A BLOCK, THE PLATINA, Gachibowli Road, Gachibowli Sub Post Office, Gachibowli, Hyderabad, Rangareddy, Telangana, 500032",
    "city"       => "Hyderabad",
    "region"     => "Telangana",
    "country"    => "IN",
    "postcode"   => "560076",
    "company"    => "Ozrit AI Solutions",
    "gstn"       => "36AAECO6179R1ZI",
    "code"       => "abc"
  ],
  "payments" => [[
    "code"     => "svc",
    "amount"   => 3000,
    "poNumber" => "36AAECO6179R1ZI",
    "mode"     => "ANY"
  ]],
  "refno"          => "MKLJJJJJJ55677K", //PhonePe Order No
  "deliveryMode"   => "ANY",
  "products" => [[
    "sku"     => "CNPIN",
    "price"   => 1000,
    "qty"     => 3,
    "currency"=> 356,
  ]],
  "deliveryMode"   => "API"
], JSON_UNESCAPED_SLASHES);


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
curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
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
