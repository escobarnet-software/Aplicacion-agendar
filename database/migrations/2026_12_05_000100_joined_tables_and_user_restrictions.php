<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Restaurantes: mesas extra que se juntan para un grupo grande (la mesa principal es staff_id).
        Schema::create('appointment_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->unique(['appointment_id', 'staff_id']);
            $table->index('staff_id');
        });

        // Control de usuarios desde el administrador: restricción temporal o baneo permanente.
        foreach (['users', 'client_accounts'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->timestamp('suspended_until')->nullable();
                $table->timestamp('banned_at')->nullable();
                $table->string('restriction_reason', 300)->nullable();
            });
        }

        // Clientes que ya estaban desactivados quedan como baneados.
        DB::table('client_accounts')->where('is_active', false)->update(['banned_at' => now(), 'restriction_reason' => 'Desactivado antes por el administrador']);
    }

    public function down(): void
    {
        foreach (['users', 'client_accounts'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn(['suspended_until', 'banned_at', 'restriction_reason']));
        }
        Schema::dropIfExists('appointment_tables');
    }
};
