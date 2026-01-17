<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use Illuminate\Http\Request;

/**
 * SearchController queries the Meilisearch index via Laravel Scout
 * and returns up to 10 matching products.  Empty queries return
 * an empty array.  The resulting objects are trimmed down to only
 * include fields that are needed by the frontend autocomplete.
 */
class SearchController
{
    public function __invoke(Request $request)
    {
        $q = $request->input('q', '');
        $results = [];
        if ($q) {
            $results = Product::search($q)
                ->take(10)
                ->get()
                ->map(function (Product $product) {
                    return [
                        'id' => $product->id,
                        'full_name' => $product->full_name,
                        'category' => $product->category,
                        'mrp' => $product->mrp,
                        'price' => $product->price,
                        'prescription_required' => $product->prescription_required,
                    ];
                });
        }
        return response()->json($results);
    }
}