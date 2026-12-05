<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleDetailResource;
use App\Http\Resources\ArticleListResource;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $locale = $request->attributes->get('api_locale');

        $articles = Article::published()
            ->with(['category', 'author:id,name'])
            ->when($locale, fn ($q) => $q->where('locale', $locale))
            ->when($request->category, function ($query, $categorySlug) {
                $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
            })
            ->when($request->tag, function ($query, $tagSlug) {
                $query->whereHas('tags', fn ($q) => $q->where('slug', $tagSlug));
            })
            ->when($request->boolean('featured'), fn ($q) => $q->where('is_featured', true))
            ->when($request->search, function ($query, $term) {
                $query->where(function ($sub) use ($term) {
                    $sub->where('title', 'like', "%{$term}%")
                        ->orWhere('excerpt', 'like', "%{$term}%");
                });
            })
            ->orderByDesc('is_featured')
            ->latest('published_at')
            ->paginate($request->integer('per_page', 12));

        return ArticleListResource::collection($articles);
    }

    public function show(Request $request, string $slug)
    {
        $article = Article::published()
            ->with(['category', 'author:id,name', 'tags:id,name,slug', 'translation:id,slug,locale'])
            ->where('slug', $slug)
            ->firstOrFail();

        $cacheKey = "article_viewed_{$article->id}_{$request->ip()}";
        if (Cache::add($cacheKey, true, now()->addHour())) {
            $article->increment('views_count');
        }

        $relatedArticles = Article::published()
            ->with(['category', 'author:id,name'])
            ->where('id', '!=', $article->id)
            ->where('category_id', $article->category_id)
            ->where('locale', $article->locale)
            ->latest('published_at')
            ->limit(3)
            ->get();

        return (new ArticleDetailResource($article))->additional([
            'related_articles' => ArticleListResource::collection($relatedArticles),
        ]);
    }
}