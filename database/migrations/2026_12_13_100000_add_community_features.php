<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Topluluk özellikleri (2026-12-13): yazarın öne çıkardığı yorum, PRO'ya özel yazı, etkinlik saati,
 * yazar destek bağlantısı, ortak yazar rolü ve düzenleme geçmişinde önceki sürüm.
 * Yalnız sütun ekler; mevcut kayıtlara dokunmaz.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            if (! Schema::hasColumn('posts', 'pinned_comment_id')) $table->unsignedBigInteger('pinned_comment_id')->nullable();
            if (! Schema::hasColumn('posts', 'is_pro_only')) $table->boolean('is_pro_only')->default(false);
            if (! Schema::hasColumn('posts', 'event_starts_at')) $table->timestamp('event_starts_at')->nullable();
            if (! Schema::hasColumn('posts', 'event_ends_at')) $table->timestamp('event_ends_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'support_url')) $table->string('support_url', 255)->nullable();
        });

        Schema::table('post_collaborators', function (Blueprint $table): void {
            if (! Schema::hasColumn('post_collaborators', 'role')) $table->string('role', 16)->default('editor');
        });

        Schema::table('post_edit_histories', function (Blueprint $table): void {
            if (! Schema::hasColumn('post_edit_histories', 'previous_title')) $table->string('previous_title', 255)->nullable();
            if (! Schema::hasColumn('post_edit_histories', 'previous_text')) $table->mediumText('previous_text')->nullable();
            if (! Schema::hasColumn('post_edit_histories', 'current_text')) $table->mediumText('current_text')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('post_edit_histories', function (Blueprint $table): void {
            $table->dropColumn(['previous_title', 'previous_text', 'current_text']);
        });
        Schema::table('post_collaborators', function (Blueprint $table): void {
            $table->dropColumn('role');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('support_url');
        });
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn(['pinned_comment_id', 'is_pro_only', 'event_starts_at', 'event_ends_at']);
        });
    }
};
