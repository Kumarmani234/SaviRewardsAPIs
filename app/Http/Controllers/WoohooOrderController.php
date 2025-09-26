<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use DateTime;
use DateTimeZone;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class WoohooOrderController extends Controller
{
    private $clientSecret = '783437e860f0417810f8be19a717b908';
    private $tokenFile;
    private $apiUrl = 'https://sandbox.woohoo.in/rest/v3/orders';

    public function __construct()
    {
        $this->tokenFile = storage_path('woohoo_token.txt');
    }

   public function createOrder(Request $request)
{
    // ------------------- READ TOKEN -------------------
    if (!file_exists($this->tokenFile)) {
        return response()->json(['error' => 'Token file missing. Please generate the token first.'], 400);
    }
    $bearerToken = trim(file_get_contents($this->tokenFile));

    // ------------------- VALIDATE INPUT -------------------
    $validated = $request->validate([
        // Address fields
        'address_salutation' => 'nullable|string',
        'address_firstname'  => 'nullable|string',
        'address_lastname'   => 'nullable|string',
        'address_email'      => 'nullable|email',
        'address_telephone'  => 'nullable|string',
        'address_line1'      => 'nullable|string',
        'address_line2'      => 'nullable|string',
        'address_city'       => 'nullable|string',
        'address_region'     => 'nullable|string',
        'address_country'    => 'nullable|string',
        'address_postcode'   => 'nullable|string',
        'address_gstn'       => 'nullable|string',
        'address_code'       => 'nullable|string',

        // Product fields
        'sku'   => 'required|string',
        'price' => 'required|numeric',
        'qty'   => 'required|integer',
        'card_number' => 'nullable|numeric',
    ]);

    // ------------------- DEFAULTS -------------------
    $sku   = $validated['sku'];
    $price = $validated['price'];
    $qty   = $validated['qty'];
    $cardNumber = $request->card_number ?? null;

    $address = [
        "salutation" => $validated['address_salutation'] ?? "Mr.",
        "firstname"  => $validated['address_firstname'] ?? "Jhon",
        "lastname"   => $validated['address_lastname'] ?? "Deo",
        "email"      => $validated['address_email'] ?? "jhon.deo@gmail.com",
        "telephone"  => $validated['address_telephone'] ?? "+919999999999",
        "line1"      => $validated['address_line1'] ?? "address details1",
        "line2"      => $validated['address_line2'] ?? "address details2",
        "city"       => $validated['address_city'] ?? "bangalore",
        "region"     => $validated['address_region'] ?? "Karnataka",
        "country"    => $validated['address_country'] ?? "IN",
        "postcode"   => $validated['address_postcode'] ?? "560076",
        "billToThis" => true,
        "gstn"       => $validated['address_gstn'] ?? "1234567890",
        "code"       => $validated['address_code'] ?? "123"
    ];

    $products = [
        [
            "sku"             => $sku,
            "price"           => $price,
            "qty"             => $qty,
            "currency"        => 356,
            "cardNumber"      => $cardNumber,
            "reloadCardNumber"=> $cardNumber,
        ]
    ];

    $billing = [
        "salutation" => "Mr.",
        "firstname"  => "Bharat",
        "lastname"   => "Gupta",
        "email"      => "bharath@ozrit.com",
        "telephone"  => "+917382373824",
        "line1"      => "FLAT NO.303, A BLOCK, THE PLATINA, Gachibowli, Hyderabad, Telangana, 500032",
        "line2"      => "FLAT NO.303, A BLOCK, THE PLATINA, Gachibowli, Hyderabad, Telangana, 500032",
        "city"       => "Hyderabad",
        "region"     => "Telangana",
        "country"    => "IN",
        "postcode"   => "560076",
        "company"    => "Ozrit AI Solutions",
        "gstn"       => "36AAECO6179R1ZI",
        "code"       => "abc"
    ];

    $totalAmount = $price * $qty;

    $payments = [
        [
            "code"     => "svc",
            "amount"   => $totalAmount,
            "poNumber" => $billing['gstn'] ?? 'NA',
            "mode"     => "ANY"
        ]
    ];

    $refno = 'ORD' . strtoupper(time() . bin2hex(random_bytes(3)));

    $requestBody = json_encode([
        'address' => $address,
        'billing' => $billing,
        'payments' => $payments,
        'refno' => $refno,
        'products' => $products,
        'cardNumber' => $cardNumber,
        'reloadCardNumber' => $cardNumber,
        'orderType' => "FULFILLMENT_BY_SELLER",
        'syncOnly' => false,
        'deliveryMode' => 'API'
    ], JSON_UNESCAPED_SLASHES);

    $baseString = $this->getBaseString($this->apiUrl, 'POST', $requestBody);
    $signature = hash_hmac('sha512', $baseString, $this->clientSecret);
    $dateAtClient = now('Asia/Kolkata')->format(DateTime::ATOM);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $this->apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: Bearer $bearerToken",
        "dateAtClient: $dateAtClient",
        "signature: $signature",
        "Content-Type: application/json"
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        Log::error("Woohoo API CURL error: $curlError");
        return response()->json(['error' => $curlError], 500);
    }

    return response()->json([
        'http_status' => $httpCode,
        'signature' => $signature,
        'response' => json_decode($response, true)
    ]);
}


    // ------------------- HELPER FUNCTIONS -------------------
    private function sortParams(array &$params)
    {
        ksort($params);
        foreach ($params as &$value) {
            if (is_array($value)) $this->sortParams($value);
        }
    }

    private function sortQueryParams($queryParam)
    {
        $query = explode('&', $queryParam);
        sort($query, SORT_STRING);
        return implode('&', $query);
    }

    private function getBaseString($url, $httpMethod, $body = '')
    {
        $parts = [strtoupper($httpMethod)];
        $urlParts = explode('?', $url);
        $apiUrl = $urlParts[0];

        if (isset($urlParts[1])) {
            $parts[] = rawurlencode($apiUrl . '?' . $this->sortQueryParams($urlParts[1]));
        } else {
            $parts[] = rawurlencode($apiUrl);
        }

        if ($body) {
            $json = json_decode($body, true);
            $this->sortParams($json);
            $parts[] = rawurlencode(json_encode($json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        return implode('&', $parts);
    }

    private function fetchData($url, $token, $clientSecret)
    {
        $httpMethod = 'GET';
        $dateAtClient = (new \DateTime("now", new \DateTimeZone("Asia/Kolkata")))->format(\DateTime::ATOM);
        $baseString = $httpMethod . '&' . rawurlencode($url);
        $signature = hash_hmac('sha512', $baseString, $clientSecret);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $httpMethod);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $token",
            "dateAtClient: $dateAtClient",
            "signature: $signature",
            "Content-Type: application/json",
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        Log::info('Woohoo fetch executed', ['url' => $url, 'http_code' => $httpCode]);

        if ($httpCode !== 200) {
            Log::error('Woohoo fetch failed', ['url' => $url, 'http_code' => $httpCode, 'response' => $response]);
            return null;
        }

        return json_decode($response, true);
    }

    public function getOrders(Request $request)
    {
        try {
            $status = $request->query('status');
            $ordered_by = $request->query('ordered_by');

            $query = DB::table('orders');

            if ($status) $query->where('status', $status);
            if ($ordered_by) $query->where('ordered_by', $ordered_by);

            $orders = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'success' => true,
                'count' => $orders->count(),
                'data' => $orders
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
