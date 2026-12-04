<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('custom_reactions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('pack', 80);
            $table->string('image_path')->nullable();
            $table->string('symbol', 32)->nullable();
            $table->boolean('is_pro')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('custom_reactions'); }
};
