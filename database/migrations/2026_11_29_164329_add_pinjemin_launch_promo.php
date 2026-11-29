<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('promo_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('starts_at')->nullable();
        });
        DB::table('promo_campaigns')->insert(['id' => 1]);

        Schema::create('promo_claims', function (Blueprint $table): void {
            $table->id();
            $table->string('role', 10);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('claimed_at');
            $table->timestamp('story_published_at')->nullable();
            $table->unique(['role', 'user_id']);
            $table->unique(['role', 'booking_id']);
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->decimal('promo_discount', 12, 2)->default(0);
        });

        Schema::table('booking_payouts', function (Blueprint $table): void {
            $table->decimal('promo_commission_return', 12, 2)->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('booking_payouts', fn (Blueprint $table) => $table->dropColumn('promo_commission_return'));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn('promo_discount'));
        Schema::dropIfExists('promo_claims');
        Schema::dropIfExists('promo_campaigns');
    }
};
