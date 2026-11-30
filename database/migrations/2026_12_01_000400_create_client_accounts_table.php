<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cuenta del cliente final: una sola para reservar en cualquier negocio.
        Schema::create('client_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 20);
            $table->text('dui'); // cifrado
            $table->string('dui_hash', 64)->unique(); // para impedir cuentas duplicadas sin guardar el DUI en claro
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('client_account_id')->nullable()->after('business_id')->constrained()->nullOnDelete();
        });

        Schema::create('client_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_password_reset_tokens');
        Schema::table('customers', fn (Blueprint $t) => $t->dropConstrainedForeignId('client_account_id'));
        Schema::dropIfExists('client_accounts');
    }
};
