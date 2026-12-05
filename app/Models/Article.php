<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'category_id', 'locale', 'translation_id',
        'title', 'slug', 'excerpt', 'content',
        'featured_image', 'status', 'published_at', 'reading_time',
        'views_count', 'is_featured', 'cta_text', 'cta_url',
        'meta_title', 'meta_description',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
    ];

    protected $attributes = [
        'locale' => 'ar',
        'views_count' => 0,
        'is_featured' => false,
    ];

    protected static function booted(): void
    {
        static::saving(function (Article $article) {
            if (empty($article->slug)) {
                $article->slug = static::generateUniqueSlug($article->title, $article->id);
            } elseif ($article->isDirty('slug')) {
                $article->slug = static::generateUniqueSlug($article->slug, $article->id);
            }

            if ($article->isDirty('content')) {
                $article->content = clean($article->content);
                $words = preg_split('/\s+/u', trim(strip_tags($article->content)), -1, PREG_SPLIT_NO_EMPTY);
                $article->reading_time = max(1, (int) ceil(count($words) / 200));
            }

            if ($article->status === 'published' && (is_null($article->published_at) || $article->published_at->isFuture())) {
                $article->published_at = now();
            }
        });
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = preg_replace('/[^\p{L}\p{N}\s-]+/u', '', trim($title));
        $base = mb_strtolower(preg_replace('/[\s-]+/', '-', $base), 'UTF-8');
        $slug = $base;
        $counter = 1;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }

    public function scopePublished($query)
    {
        return $query->whereIn('status', ['published', 'scheduled'])
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function getFeaturedImageUrlAttribute(): ?string
    {
        return $this->featured_image ? asset('storage/' . $this->featured_image) : null;
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function tags()
    {
        return $this->belongsToMany(Tag::class);
    }

    public function translation()
    {
        return $this->belongsTo(Article::class, 'translation_id');
    }
}