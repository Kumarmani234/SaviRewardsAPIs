<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\Log;

class ProductController extends Controller
{
    public function getProducts()
    {
        try {
            $products = Product::all();

            $formattedProducts = $products->map(function ($product) {
                return [
                    'id'          => $product->product_id,
                    'name'        => $product->name,
                    'sku'         => $product->sku,
                    'productType' => $product->product_type,
                    'image'       => [
                        'thumbnail' => $product->image_thumbnail,
                        'mobile'    => $product->image_mobile,
                        'base'      => $product->image_base,
                        'small'     => $product->image_small,
                    ],
                    'stores'   => json_decode($product->stores ?? '[]'),
                    'websites' => json_decode($product->websites ?? '[]'),
                ];
            });

            return response()->json([
                'totalCount' => $products->count(),
                'products'   => $formattedProducts,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch products', ['message' => $e->getMessage()]);
            return response()->json([
                'totalCount' => 0,
                'products'   => [],
                'error'      => 'Unable to fetch products at this time.',
            ], 500);
        }
    }



    public function getProductsByCategory($categoryId)
    {
        try {
            $products = Product::where('category_id', $categoryId)->get();

            $formattedProducts = $products->map(function ($product) {
                return [
                    'id'          => $product->product_id,
                    'name'        => $product->name,
                    'sku'         => $product->sku,
                    'productType' => $product->product_type,
                    'image'       => [
                        'thumbnail' => $product->image_thumbnail,
                        'mobile'    => $product->image_mobile,
                        'base'      => $product->image_base,
                        'small'     => $product->image_small,
                    ],
                    'stores'   => json_decode($product->stores ?? '[]'),
                    'websites' => json_decode($product->websites ?? '[]'),
                ];
            });

            return response()->json([
                'totalCount' => $products->count(),
                'products'   => $formattedProducts,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch products by category', [
                'category_id' => $categoryId,
                'message'     => $e->getMessage()
            ]);

            return response()->json([
                'totalCount' => 0,
                'products'   => [],
                'error'      => 'Unable to fetch products for this category.',
            ], 500);
        }
    }
}
