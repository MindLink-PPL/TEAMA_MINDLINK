<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->enum('status', ['draft', 'published'])->default('published')->after('source');
            $table->foreignId('author_id')->nullable()->after('status')->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable()->after('author_id');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['author_id']);
            $table->dropColumn(['status', 'author_id', 'published_at']);
        });
    }
};
