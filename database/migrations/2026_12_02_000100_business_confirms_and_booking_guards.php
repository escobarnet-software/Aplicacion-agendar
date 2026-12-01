<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // El cliente entra con teléfono o DUI: el correo pasa a ser opcional y el teléfono único.
        // Si ya había cuentas repetidas con el mismo teléfono, se queda la más antigua con él;
        // las demás siguen entrando con su DUI y pueden corregir su teléfono en «Perfil».
        $dupes = DB::table('client_accounts')->select('phone')->groupBy('phone')->havingRaw('count(*) > 1')->pluck('phone');
        foreach ($dupes as $phone) {
            DB::table('client_accounts')->where('phone', $phone)->orderBy('id')->skip(1)->take(PHP_INT_MAX)->pluck('id')
                ->each(fn ($id) => DB::table('client_accounts')->where('id', $id)->update(['phone' => substr($phone, 0, 12).'#'.$id]));
        }

        Schema::table('client_accounts', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->unique('phone');
        });

        // El negocio confirma; el cliente solo avisa si asistirá (botón del recordatorio).
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('attendance_ack_at')->nullable()->after('confirmed_via');
        });

        // Regla nueva: lo que crea el negocio ya está confirmado. Solo siguen pendientes las solicitudes en línea.
        DB::table('appointments')->where('status', 'pendiente')->where('source', 'panel')
            ->update(['status' => 'confirmada', 'confirmed_at' => DB::raw('created_at'), 'confirmed_via' => 'panel']);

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
