<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('advertisements', function (Blueprint $table): void {
            $table->string('advertiser_company_name', 255)->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('advertisements', function (Blueprint $table): void {
            $table->dropColumn('advertiser_company_name');
        });
    }
};
