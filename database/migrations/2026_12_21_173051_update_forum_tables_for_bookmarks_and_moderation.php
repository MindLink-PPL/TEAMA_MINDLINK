<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('forum_posts', 'hidden_by_admin')) {
            Schema::table('forum_posts', function (Blueprint $table) {
                $table->boolean('hidden_by_admin')->default(false)->after('status');
            });
        }

        if (! Schema::hasTable('forum_saved_posts')) {
            Schema::create('forum_saved_posts', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('post_id')->constrained('forum_posts')->cascadeOnDelete();
                $table->timestamp('saved_at')->useCurrent();
                $table->primary(['user_id', 'post_id']);
            });
        }

        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE forum_comments MODIFY COLUMN status ENUM('published', 'flagged', 'hidden', 'removed') NOT NULL DEFAULT 'published'");
            DB::statement("ALTER TABLE forum_moderation_logs MODIFY COLUMN action ENUM('flagged', 'hidden', 'restored', 'removed', 'dismissed_report') NOT NULL");
        } elseif ($driver === 'sqlite') {
            Schema::disableForeignKeyConstraints();

            Schema::table('forum_comments', function (Blueprint $table) {
                $table->string('status', 30)->default('published')->change();
            });

            Schema::table('forum_moderation_logs', function (Blueprint $table) {
                $table->string('action', 40)->change();
            });

            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::table('forum_comments')->where('status', 'flagged')->update(['status' => 'published']);
            DB::table('forum_moderation_logs')->where('action', 'flagged')->update(['action' => 'hidden']);

            DB::statement("ALTER TABLE forum_comments MODIFY COLUMN status ENUM('published', 'hidden', 'removed') NOT NULL DEFAULT 'published'");
            DB::statement("ALTER TABLE forum_moderation_logs MODIFY COLUMN action ENUM('hidden', 'restored', 'removed', 'dismissed_report') NOT NULL");
        }

        Schema::dropIfExists('forum_saved_posts');

        if (Schema::hasColumn('forum_posts', 'hidden_by_admin')) {
            Schema::table('forum_posts', function (Blueprint $table) {
                $table->dropColumn('hidden_by_admin');
            });
        }
    }
};