<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('waba_id')->nullable();
            $table->string('phone_number_id')->unique();
            $table->string('display_phone', 20)->nullable();
            $table->text('access_token'); // cifrado
            $table->text('app_secret')->nullable(); // cifrado; solo si el negocio usa su propia app de Meta
            $table->string('template_language', 10)->default('es');
            $table->string('status', 20)->default('pendiente'); // pendiente | conectado | error
            $table->string('last_error')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 20)->default('whatsapp');
            $table->string('direction', 3)->default('out'); // out | in
            $table->string('template', 40);
            $table->string('to', 20)->nullable();
            $table->string('status', 30);
            $table->string('provider_message_id')->nullable()->index();
            $table->decimal('estimated_cost', 8, 4)->default(0);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('response')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'created_at']);
            $table->index(['appointment_id', 'template']);
        });

        Schema::create('message_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7); // 2026-11
            $table->unsignedInteger('sent')->default(0);
            $table->timestamp('warned_80_at')->nullable();
            $table->timestamp('warned_100_at')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_usage');
        Schema::dropIfExists('message_logs');
        Schema::dropIfExists('whatsapp_accounts');
    }
};
