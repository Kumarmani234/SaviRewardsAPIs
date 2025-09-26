<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\WoohooCategory;

class WoohooSyncCommand extends Command
{
    protected $signature = 'woohoo:sync';
    protected $description = 'Refresh token and fetch Woohoo products and categories using cURL';

    public function handle()
    {
        Log::info('Woohoo sync started.');

        try {
            $baseUrl      = env('WOOHOO_BASE_URL');
            $clientId     = env('WOOHOO_CLIENT_ID');
            $clientSecret = env('WOOHOO_CLIENT_SECRET');
            $username     = env('WOOHOO_USERNAME');
            $password     = env('WOOHOO_PASSWORD');

            if (!$baseUrl || !$clientId || !$clientSecret || !$username || !$password) {
                Log::error('Woohoo environment variables missing.');
                $this->error('Woohoo environment variables missing.');
                return;
            }

            // ---------------- Step 1: Get Authorization Code ----------------
            $verifyCh = curl_init();
            curl_setopt($verifyCh, CURLOPT_URL, $baseUrl . '/oauth2/verify');
            curl_setopt($verifyCh, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($verifyCh, CURLOPT_POST, true);
            curl_setopt($verifyCh, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($verifyCh, CURLOPT_POSTFIELDS, json_encode([
                'clientId' => $clientId,
                'username' => $username,
                'password' => $password,
            ]));
            $verifyResponse = curl_exec($verifyCh);
            $verifyHttpCode = curl_getinfo($verifyCh, CURLINFO_HTTP_CODE);
            curl_close($verifyCh);

            Log::info('Woohoo verify response', ['http_code' => $verifyHttpCode, 'response' => $verifyResponse]);

            $verifyData = json_decode($verifyResponse, true);
            $authorizationCode = $verifyData['authorizationCode'] ?? null;

            if (!$authorizationCode) {
                $this->error('Woohoo verify failed.');
                Log::error('Woohoo verify failed', ['response' => $verifyResponse]);
                return;
            }

            Log::info('Woohoo authorization code obtained.');

            // ---------------- Step 2: Get Token ----------------
            $tokenCh = curl_init();
            curl_setopt($tokenCh, CURLOPT_URL, $baseUrl . '/oauth2/token');
            curl_setopt($tokenCh, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($tokenCh, CURLOPT_POST, true);
            curl_setopt($tokenCh, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($tokenCh, CURLOPT_POSTFIELDS, json_encode([
                'clientId' => $clientId,
                'clientSecret' => $clientSecret,
                'authorizationCode' => $authorizationCode,
            ]));
            $tokenResponse = curl_exec($tokenCh);
            $tokenHttpCode = curl_getinfo($tokenCh, CURLINFO_HTTP_CODE);
            curl_close($tokenCh);

            Log::info('Woohoo token response', ['http_code' => $tokenHttpCode, 'response' => $tokenResponse]);

            $tokenData = json_decode($tokenResponse, true);
            $token = $tokenData['token'] ?? null;

            if (!$token) {
                $this->error('Woohoo token request failed.');
                Log::error('Woohoo token request failed', ['response' => $tokenResponse]);
                return;
            }

            $tokenFile = storage_path('woohoo_token.txt');
            file_put_contents($tokenFile, $token);

            Log::info('Woohoo token stored locally.', ['file' => $tokenFile]);

            Log::info('Woohoo token obtained successfully.');

            // ---------------- Step 3: Fetch Products ----------------
            $productsUrl = $baseUrl . '/rest/v3/catalog/products';
            $productsData = $this->fetchData($productsUrl, $token, $clientSecret);

            if (!isset($productsData['products']) || !is_array($productsData['products'])) {
                Log::error('Woohoo products response invalid', ['response' => $productsData]);
                $this->error('Woohoo products response invalid.');
                return;
            }

            foreach ($productsData['products'] as $item) {
                Product::updateOrCreate(
                    ['product_id' => $item['id']],
                    [
                        'name'            => $item['name'] ?? null,
                        'sku'             => $item['sku'] ?? null,
                        'product_type'    => $item['productType'] ?? null,
                        'image_thumbnail' => $item['image']['thumbnail'] ?? null,
                        'image_mobile'    => $item['image']['mobile'] ?? null,
                        'image_base'      => $item['image']['base'] ?? null,
                        'image_small'     => $item['image']['small'] ?? null,
                        'stores'          => json_encode($item['stores'] ?? []),
                        'websites'        => json_encode($item['websites'] ?? []),
                        'updated_at'      => now(),
                    ]
                );
            }

            $this->info("Woohoo products synced successfully. Total products: " . count($productsData['products']));
            Log::info('Woohoo products synced successfully.', ['total' => count($productsData['products'])]);

            // ---------------- Step 4: Fetch Categories ----------------
            $categoriesUrl = $baseUrl . '/rest/v3/catalog/categories';
            $categoriesData = $this->fetchData($categoriesUrl, $token, $clientSecret);

            Log::info('Woohoo categories raw response', ['response' => $categoriesData]);


            $categoriesRaw = $categoriesData ?? null;

            if (!$categoriesRaw) {
                $this->error('Woohoo categories response empty.');
                Log::error('Woohoo categories response empty.', ['response' => $categoriesData]);
                return;
            }

            // If it’s an object, cast to array
            if (is_object($categoriesRaw)) {
                $categoriesRaw = (array)$categoriesRaw;
            }

            // Wrap single object in array for foreach
            $categories = [$categoriesRaw];

            foreach ($categories as $cat) {
                // cast nested images to array if needed
                $images = isset($cat['images']) && is_object($cat['images']) ? (array)$cat['images'] : ($cat['images'] ?? []);

                WoohooCategory::updateOrCreate(
                    ['category_id' => $cat['id']],
                    [
                        'name'              => $cat['name'] ?? null,
                        'url'               => $cat['url'] ?? null,
                        'description'       => $cat['description'] ?? null,
                        'short_description' => $cat['shortDescription'] ?? null,
                        'image'             => $images['image'] ?? null,
                        'thumbnail'         => $images['thumbnail'] ?? null,
                        'updated_at'        => now(),
                    ]
                );
            }


            $this->info('Woohoo categories synced successfully. Total: ' . count($categories));
            Log::info('Woohoo categories synced successfully.', ['total' => count($categories)]);



            // ---------------- Step 5: Map Products to Categories ----------------
            foreach ($categories as $cat) {
                $catId = $cat['id'];

                $catProductsUrl = $baseUrl . "/rest/v3/catalog/categories/{$catId}/products";
                $catProductsData = $this->fetchData($catProductsUrl, $token, $clientSecret);

                Log::info("Woohoo category {$catId} products response", ['response' => $catProductsData]);

                if (
                    !isset($catProductsData['products']) ||
                    !is_array($catProductsData['products'])
                ) {
                    continue; // no products in this category
                }

                foreach ($catProductsData['products'] as $woohooProduct) {
                    $sku = $woohooProduct['sku'] ?? null;

                    if (!$sku) {
                        continue;
                    }

                    $product = Product::where('sku', $sku)->first();

                    $category = WoohooCategory::where('category_id', $catId)->first();

                    if ($product) {
                        $product->update([
                            'category_id' => $category->id,
                            'updated_at'  => now(),
                        ]);

                        Log::info("Product {$sku} mapped to category {$catId}");
                    }
                }
            }

            // ---------------- Step 6: Fetch Orders ----------------
            $ordersUrl = $baseUrl . "/rest/v3/orders"; // adjust endpoint if needed
            $ordersData = $this->fetchData($ordersUrl, $token, $clientSecret);

            Log::info("Woohoo orders response", ['response' => $ordersData]);

            if (isset($ordersData['orders']) && is_array($ordersData['orders'])) {
                foreach ($ordersData['orders'] as $woohooOrder) {

                    $orderId = $woohooOrder['orderId'] ?? null;
                    if (!$orderId) continue;

                    // Encode JSON fields
                    $currency            = isset($woohooOrder['currency']) ? json_encode($woohooOrder['currency']) : null;
                    $products            = isset($woohooOrder['products']) ? json_encode($woohooOrder['products']) : null;
                    $base_currency       = isset($woohooOrder['baseCurrency']) ? json_encode($woohooOrder['baseCurrency']) : null;
                    $biz_approve         = isset($woohooOrder['bizApprove']) ? json_encode($woohooOrder['bizApprove']) : null;
                    $corporate_discount  = isset($woohooOrder['corporateDiscount']) ? json_encode($woohooOrder['corporateDiscount']) : null;
                    $extension_params    = isset($woohooOrder['extensionParams']) ? json_encode($woohooOrder['extensionParams']) : null;

                    // Create or update in a single step
                    $order = Order::updateOrCreate(
                        ['order_id' => $orderId], // Condition to check existence
                        [
                            'status'               => $woohooOrder['status'] ?? null,
                            'status_label'         => $woohooOrder['statusLabel'] ?? null,
                            'ordered_by'           => $woohooOrder['orderedBy'] ?? null,
                            'total_qty_ordered'    => $woohooOrder['totalQtyOrdered'] ?? 0,
                            'ref_no'               => $woohooOrder['refNo'] ?? null,
                            'po_number'            => $woohooOrder['poNumber'] ?? null,
                            'sub_total'            => $woohooOrder['subTotal'] ?? 0,
                            'grand_total'          => $woohooOrder['grandTotal'] ?? 0,
                            'currency'             => $currency,
                            'products'             => $products,
                            'created_by'           => $woohooOrder['createdBy'] ?? null,
                            'order_type'           => $woohooOrder['orderType'] ?? null,
                            'full_filled_by_seller' => $woohooOrder['fullFilledBySeller'] ?? false,
                            'discount'             => $woohooOrder['discount'] ?? 0,
                            'conversion_rate'      => $woohooOrder['conversionRate'] ?? 1,
                            'convenience_charge'   => $woohooOrder['convenienceCharge'] ?? 0,
                            'base_grand_total'     => $woohooOrder['baseGrandTotal'] ?? 0,
                            'base_sub_total'       => $woohooOrder['baseSubTotal'] ?? 0,
                            'base_currency'        => $base_currency,
                            'biz_approve'          => $biz_approve,
                            'corporate_discount'   => $corporate_discount,
                            'extension_params'     => $extension_params,
                            'order_mode'           => $woohooOrder['orderMode'] ?? null,
                        ]
                    );

                    Log::info("Order {$orderId} created/updated successfully.");
                }
            }



            Log::info('Woohoo sync completed successfully.');
        } catch (\Exception $e) {
            Log::error('Woohoo sync exception', ['message' => $e->getMessage()]);
            $this->error('Exception: ' . $e->getMessage());
        }
    }

    /**
     * Helper function to fetch data with signature
     */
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
}
