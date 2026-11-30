<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            // Precio mensual de cada profesional adicional sobre el límite del plan.
            $table->decimal('extra_staff_price', 8, 2)->default(5)->after('max_staff');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->unsignedSmallInteger('extra_staff')->default(0)->after('plan_id');
        });

        Schema::create('message_packs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('messages');
            $table->decimal('price', 8, 2);
            $table->unsignedSmallInteger('valid_days')->default(90);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('message_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('message_pack_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('messages');
            $table->unsignedInteger('remaining');
            $table->decimal('price', 8, 2)->default(0);
            $table->timestamp('expires_at');
            $table->string('reference')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'expires_at']);
        });

        Schema::table('message_logs', function (Blueprint $table) {
            // De dónde salió el mensaje: "plan" o "credito:{id}". Permite devolverlo si falla.
            $table->string('charged_to', 30)->nullable()->after('estimated_cost');
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', fn (Blueprint $t) => $t->dropColumn('charged_to'));
        Schema::dropIfExists('message_credits');
        Schema::dropIfExists('message_packs');
        Schema::table('businesses', fn (Blueprint $t) => $t->dropColumn('extra_staff'));
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn('extra_staff_price'));
    }
};
