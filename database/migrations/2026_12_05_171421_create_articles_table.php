<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
        $table->foreignId('category_id')->constrained()->restrictOnDelete();

        $table->string('title');
        $table->string('slug')->unique();
        $table->text('excerpt')->nullable();
        $table->longText('content');
        $table->string('featured_image')->nullable();

 
        $table->enum('status', ['draft', 'published', 'scheduled'])->default('draft');
        $table->timestamp('published_at')->nullable();


        $table->unsignedSmallInteger('reading_time')->default(1);
        $table->unsignedBigInteger('views_count')->default(0);
        $table->boolean('is_featured')->default(false);
        $table->string('cta_text')->nullable(); 
        $table->string('cta_url')->nullable();

        $table->string('meta_title')->nullable();
        $table->string('meta_description', 160)->nullable();

        $table->timestamps();
        $table->softDeletes();

        $table->index(['status', 'published_at']);
    });

    Schema::create('tags', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('slug')->unique();
        $table->timestamps();
    });

    Schema::create('article_tag', function (Blueprint $table) {
        $table->foreignId('article_id')->constrained()->cascadeOnDelete();
        $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
        $table->primary(['article_id', 'tag_id']);
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
