<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            if (! Schema::hasColumn('articles', 'title')) {
                $table->string('title', 255)->after('id');
                $table->string('slug', 255)->unique()->after('title');
                $table->string('category', 80)->default('Cerita Komunitas')->after('slug');
                $table->text('excerpt')->nullable()->after('category');
                $table->longText('content')->after('excerpt');
                $table->string('cover_image')->nullable()->after('content');
                $table->string('location_label', 120)->nullable()->after('cover_image');
                $table->foreignId('author_id')->nullable()->after('location_label')->constrained('users')->nullOnDelete();
                $table->boolean('is_published')->default(true)->after('author_id');
                $table->timestamp('published_at')->nullable()->after('is_published');
            }
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $columns = ['title', 'slug', 'category', 'excerpt', 'content', 'cover_image', 'location_label', 'author_id', 'is_published', 'published_at'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('articles', $col)) {
                    if ($col === 'author_id') {
                        $table->dropConstrainedForeignId('author_id');
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });
    }
};
