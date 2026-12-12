<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            // Yazarın kendi taslağı (yönetimin yayından kaldırdığı yazılardan ayrı tutulur).
            $table->boolean('is_draft')->default(false)->index();
            // Zamanlanmış yazı yayın anına gelince takipçilere bildirim gönderilecek mi?
            $table->boolean('publication_announcement_pending')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropIndex(['is_draft']);
            $table->dropIndex(['publication_announcement_pending']);
            $table->dropColumn(['is_draft', 'publication_announcement_pending']);
        });
    }
};
