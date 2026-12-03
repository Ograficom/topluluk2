<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Tepkiler (yeni tasarım): kişinin seçtiği emoji. Boşsa eski kayıttır: yazıda beğeni ❤️, beğenmeme 👎; yorumda ❤️.
| "type" sütunu olduğu gibi kalır (like / dislike), beğeni sayıları, puan ve bildirimler ona bakmaya devam eder.
*/
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('post_reactions', 'emoji')) {
            Schema::table('post_reactions', function (Blueprint $table) {
                $table->string('emoji', 32)->nullable()->after('type');
            });
        }

        if (! Schema::hasColumn('comment_reactions', 'emoji')) {
            Schema::table('comment_reactions', function (Blueprint $table) {
                $table->string('emoji', 32)->nullable()->after('user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('post_reactions', 'emoji')) {
            Schema::table('post_reactions', function (Blueprint $table) {
                $table->dropColumn('emoji');
            });
        }

        if (Schema::hasColumn('comment_reactions', 'emoji')) {
            Schema::table('comment_reactions', function (Blueprint $table) {
                $table->dropColumn('emoji');
            });
        }
    }
};
