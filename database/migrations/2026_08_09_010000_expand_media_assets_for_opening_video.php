<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media_assets') || !Schema::hasColumn('media_assets', 'asset_type')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE media_assets MODIFY asset_type ENUM('image','audio','video') NOT NULL");
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('media_assets') || !Schema::hasColumn('media_assets', 'asset_type')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            && !DB::table('media_assets')->where('asset_type', 'video')->exists()) {
            DB::statement("ALTER TABLE media_assets MODIFY asset_type ENUM('image','audio') NOT NULL");
        }
    }
};
