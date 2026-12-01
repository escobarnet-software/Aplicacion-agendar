<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Verificación de la cuenta del cliente: un código al correo y otro al WhatsApp. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_accounts', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
        });

        // Las cuentas que ya existían quedan verificadas para no bloquear a nadie.
        DB::table('client_accounts')->update(['email_verified_at' => now(), 'phone_verified_at' => now()]);

        Schema::create('client_verification_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_account_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 10); // correo | telefono
            $table->string('code_hash');
            $table->timestamp('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();
            $table->unique(['client_account_id', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_verification_codes');
        Schema::table('client_accounts', fn (Blueprint $t) => $t->dropColumn(['email_verified_at', 'phone_verified_at']));
    }
};
