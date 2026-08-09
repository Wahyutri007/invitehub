<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('template_media_assets')) {
            return;
        }

        Schema::create('template_media_assets', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->integer('template_id');
            $table->integer('user_id');
            $table->string('asset_type', 20)->default('image');
            $table->string('original_name', 255);
            $table->string('stored_name', 255);
            $table->string('relative_path', 600)->unique();
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['template_id', 'asset_type'], 'idx_template_media_type');
            $table->index(['user_id', 'created_at'], 'idx_template_media_user');
            $table->foreign('template_id', 'fk_template_media_template')->references('id')->on('wedding_templates')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_template_media_user')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_media_assets');
    }
};
