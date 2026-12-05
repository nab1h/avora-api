<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleRequest;
use App\Http\Resources\ArticleDetailResource;
use App\Http\Resources\ArticleListResource;
use App\Models\Article;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $articles = Article::with(['category', 'author:id,name'])
            ->when($request->locale, fn ($q, $locale) => $q->where('locale', $locale))
            ->when($request->status, fn ($q, $status) => $q->where('status', $status))
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->search, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return ArticleListResource::collection($articles);
    }

    public function store(ArticleRequest $request)
    {
        return DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['user_id'] = $request->user()->id;

            if ($request->hasFile('featured_image')) {
                $data['featured_image'] = $request->file('featured_image')->store('articles', 'public');
            }

            $article = Article::create($data);
            $this->syncTranslation($article);
            $this->syncTags($article, $request->input('tags', []));

            return new ArticleDetailResource($article->load(['category', 'author', 'tags', 'translation']));
        });
    }

    public function show(Article $article)
    {
        return new ArticleDetailResource($article->load(['category', 'author', 'tags', 'translation']));
    }

    public function update(ArticleRequest $request, Article $article)
    {
        return DB::transaction(function () use ($request, $article) {
            $data = $request->validated();

            if ($request->hasFile('featured_image')) {
                if ($article->featured_image) {
                    Storage::disk('public')->delete($article->featured_image);
                }
                $data['featured_image'] = $request->file('featured_image')->store('articles', 'public');
            } elseif ($request->boolean('remove_image') && $article->featured_image) {
                Storage::disk('public')->delete($article->featured_image);
                $data['featured_image'] = null;
            }

            $article->update($data);
            $this->syncTranslation($article);

            if ($request->has('tags')) {
                $this->syncTags($article, $request->input('tags', []));
            }

            return new ArticleDetailResource($article->load(['category', 'author', 'tags', 'translation']));
        });
    }

    public function destroy(Article $article)
    {
        $article->delete();

        return response()->json(['message' => 'تم نقل المقال إلى سلة المحذوفات']);
    }

    private function syncTranslation(Article $article): void
    {
        if ($article->translation_id) {
            Article::where('id', $article->translation_id)
                ->update(['translation_id' => $article->id]);
        }
    }

    private function syncTags(Article $article, array $tagNames): void
    {
        $tagIds = collect($tagNames)
            ->map(fn ($name) => trim((string) $name))
            ->filter()
            ->unique()
            ->map(function ($name) {
                $slug = preg_replace('/[^\p{L}\p{N}\s-]+/u', '', $name);
                $slug = mb_strtolower(preg_replace('/[\s-]+/', '-', $slug), 'UTF-8');

                return Tag::firstOrCreate(
                    ['slug' => $slug],
                    ['name' => $name]
                )->id;
            });

        $article->tags()->sync($tagIds);
    }
}