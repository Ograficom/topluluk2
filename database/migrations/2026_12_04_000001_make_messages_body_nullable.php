<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // A message may carry only a file or a GIF, so its text can be empty.
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->text('body')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('messages')->whereNull('body')->update(['body' => '']);

        Schema::table('messages', function (Blueprint $table): void {
            $table->text('body')->nullable(false)->change();
        });
    }
};
