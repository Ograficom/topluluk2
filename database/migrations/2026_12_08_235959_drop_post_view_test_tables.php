<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::dropIfExists('post_view_test_counts');
        Schema::dropIfExists('post_view_test_settings');
    }

    public function down(): void
    {
        // Restore the empty schema only; discarded synthetic counts are not restored.
        (require __DIR__.'/2026_12_08_110000_create_post_view_test_tables.php')->up();
    }
};
