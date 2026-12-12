<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->orderBy('nom')
            ->get(['id', 'nom', 'slug', 'description']);

        return response()->json([
            'data' => $categories->map(fn (Category $category) => [
                'type' => 'categories',
                'id' => (string) $category->id,
                'attributes' => [
                    'nom' => $category->nom,
                    'slug' => $category->slug,
                    'description' => $category->description,
                ],
            ])->values(),
        ]);
    }
}
