<?php

namespace App\Http\Controllers;

use App\Models\WoohooCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CategoryController extends Controller
{
    public function getCategories()
    {
        try {
            // Fetch all categories
            $categories = WoohooCategory::all();

            // Format each category for response
            $formattedCategories = $categories->map(function ($cat) {
                return [
                    'id'                => $cat->id,
                    'category_id'       => $cat->category_id,
                    'name'              => $cat->name,
                    'url'               => $cat->url,
                    'description'       => $cat->description,
                    'shortDescription'  => $cat->short_description,
                    'image'             => $cat->image,
                    'thumbnail'         => $cat->thumbnail,
                    'updated_at'        => $cat->updated_at->toDateTimeString(),
                ];
            });

            return response()->json([
                'totalCount' => $categories->count(),
                'categories' => $formattedCategories,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch categories', ['message' => $e->getMessage()]);
            return response()->json([
                'totalCount' => 0,
                'categories' => [],
                'error'      => 'Unable to fetch categories at this time.',
            ], 500);
        }
    }
}
