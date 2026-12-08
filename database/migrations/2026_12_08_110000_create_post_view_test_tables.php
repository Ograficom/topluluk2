<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('post_view_test_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->boolean('enabled')->default(false);
            $table->string('target')->default('all');
            $table->text('post_ids')->nullable();
            $table->unsignedInteger('minimum')->default(1);
            $table->unsignedInteger('maximum')->default(10);
            $table->unsignedInteger('interval_minutes')->default(15);
            $table->unsignedBigInteger('cursor')->default(0);
            $table->timestamp('next_run_at')->nullable();
            $table->timestamp('last_run_at')->nullable();
        });
        DB::table('post_view_test_settings')->insert(['id' => 1, 'enabled' => false]);
        Schema::create('post_view_test_counts', function (Blueprint $table): void {
            $table->foreignId('post_id')->primary()->constrained('posts')->cascadeOnDelete();
            $table->unsignedBigInteger('simulated_views')->default(0);
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_view_test_counts');
        Schema::dropIfExists('post_view_test_settings');
    }
};
