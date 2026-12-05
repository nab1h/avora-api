<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $locale = $request->attributes->get('api_locale');

        $categories = Category::query()
            ->when($request->boolean('for_blog'), function ($query) use ($locale) {
                $filter = function ($q) use ($locale) {
                    $q->published()->when($locale, fn ($sub) => $sub->where('locale', $locale));
                };

                $query->whereHas('articles', $filter)
                    ->withCount(['articles' => $filter]);
            })
            ->get();

        return CategoryResource::collection($categories);
    }
}