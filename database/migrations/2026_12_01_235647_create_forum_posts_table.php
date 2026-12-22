<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forum_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('forum_categories')->restrictOnDelete();
            $table->string('title', 200);
            $table->text('content');
            $table->boolean('is_anonymous')->default(false);
            $table->enum('status', ['published', 'flagged', 'hidden', 'removed'])->default('published');
            $table->timestamps();

            $table->index(['category_id', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forum_posts');
    }
};