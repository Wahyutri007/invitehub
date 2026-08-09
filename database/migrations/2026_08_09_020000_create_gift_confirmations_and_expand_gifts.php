<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('wedding_gifts')) {
            Schema::table('wedding_gifts', function (Blueprint $table): void {
                if (!Schema::hasColumn('wedding_gifts', 'gift_type')) {
                    $table->string('gift_type', 24)->default('bank')->after('wedding_id');
                }
                if (!Schema::hasColumn('wedding_gifts', 'instructions')) {
                    $table->text('instructions')->nullable()->after('account_name');
                }
                if (!Schema::hasColumn('wedding_gifts', 'qr_image')) {
                    $table->text('qr_image')->nullable()->after('instructions');
                }
                if (!Schema::hasColumn('wedding_gifts', 'delivery_address')) {
                    $table->text('delivery_address')->nullable()->after('qr_image');
                }
                if (!Schema::hasColumn('wedding_gifts', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('sort_order');
                }
            });
        }

        if (!Schema::hasTable('gift_confirmations')) {
            Schema::create('gift_confirmations', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->integer('wedding_id');
                $table->integer('guest_id')->nullable();
                $table->integer('wedding_gift_id')->nullable();
                $table->string('guest_name', 160);
                $table->string('confirmation_type', 24)->default('transfer');
                $table->decimal('amount', 14, 2)->nullable();
                $table->string('sender_name', 160)->nullable();
                $table->string('sender_account', 100)->nullable();
                $table->string('delivery_service', 100)->nullable();
                $table->text('gift_description')->nullable();
                $table->text('proof_url')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 24)->default('pending');
                $table->string('ip_address', 60)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();

                $table->index(['wedding_id', 'created_at'], 'idx_gift_confirmations_wedding');
                $table->index(['wedding_id', 'status'], 'idx_gift_confirmations_status');
                $table->foreign('wedding_id', 'fk_gift_confirmation_wedding')->references('id')->on('weddings')->cascadeOnDelete();
                $table->foreign('guest_id', 'fk_gift_confirmation_guest')->references('id')->on('wedding_guests')->nullOnDelete();
                $table->foreign('wedding_gift_id', 'fk_gift_confirmation_target')->references('id')->on('wedding_gifts')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_confirmations');

        if (Schema::hasTable('wedding_gifts')) {
            Schema::table('wedding_gifts', function (Blueprint $table): void {
                $columns = array_values(array_filter(
                    ['gift_type', 'instructions', 'qr_image', 'delivery_address', 'is_active'],
                    static fn (string $column): bool => Schema::hasColumn('wedding_gifts', $column)
                ));
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
