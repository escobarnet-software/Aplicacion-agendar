<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El cliente entra con teléfono o DUI: el correo pasa a ser opcional y el teléfono único.
        Schema::table('client_accounts', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->unique('phone');
        });

        // El negocio confirma; el cliente solo avisa si asistirá (botón del recordatorio).
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('attendance_ack_at')->nullable()->after('confirmed_via');
        });

        // Bloqueo de clientes que reservan y no llegan.
        Schema::table('customers', function (Blueprint $table) {
            $table->timestamp('blocked_at')->nullable();
            $table->string('block_reason', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', fn (Blueprint $t) => $t->dropColumn(['blocked_at', 'block_reason']));
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn('attendance_ack_at'));
        Schema::table('client_accounts', function (Blueprint $table) {
            $table->dropUnique(['phone']);
        });
    }
};
