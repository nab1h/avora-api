<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class ArticleDetailResource extends ArticleListResource
{
    public function toArray(Request $request): array
    {
        $frontendUrl = rtrim(config('app.frontend_url', 'http://localhost:3000'), '/');

        return array_merge(parent::toArray($request), [
            'content' => $this->content,
            'translation' => $this->whenLoaded('translation', fn () => [
                'id' => $this->translation->id,
                'slug' => $this->translation->slug,
                'locale' => $this->translation->locale,
            ]),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'slug' => $tag->slug,
            ])),
            'cta' => $this->cta_text ? [
                'text' => $this->cta_text,
                'url' => $this->cta_url,
            ] : null,
            'seo' => [
                'meta_title' => $this->meta_title ?: $this->title,
                'meta_description' => $this->meta_description ?: $this->excerpt,
                'canonical_url' => "{$frontendUrl}/{$this->locale}/blog/{$this->slug}",
                'alternates' => $this->whenLoaded('translation', fn () => [
                    $this->locale => "{$frontendUrl}/{$this->locale}/blog/{$this->slug}",
                    $this->translation->locale => "{$frontendUrl}/{$this->translation->locale}/blog/{$this->translation->slug}",
                ]),
            ],
        ]);
    }
}