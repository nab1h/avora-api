<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $locale = $request->attributes->get('api_locale');

        return [
            'id' => $this->id,
            'name' => $locale === 'en'
                ? ($this->name_en ?? $this->name_ar)
                : ($this->name_ar ?? $this->name_en),
            'slug' => $this->slug,
            'articles_count' => $this->whenCounted('articles'),
        ];
    }
}