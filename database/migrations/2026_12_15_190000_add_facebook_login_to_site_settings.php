<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('site_settings', 'facebook_login_enabled')) {
                $table->boolean('facebook_login_enabled')->default(false);
                $table->string('facebook_client_id')->nullable();
                $table->text('facebook_client_secret')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table): void {
            $table->dropColumn(['facebook_login_enabled', 'facebook_client_id', 'facebook_client_secret']);
        });
    }
};
