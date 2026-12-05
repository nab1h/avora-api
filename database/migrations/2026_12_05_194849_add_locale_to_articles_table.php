<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('locale', 5)->default('ar')->after('category_id')->index();
            $table->foreignId('translation_id')->nullable()->after('locale')
                ->constrained('articles')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['translation_id']);
            $table->dropColumn(['locale', 'translation_id']);
        });
    }
};