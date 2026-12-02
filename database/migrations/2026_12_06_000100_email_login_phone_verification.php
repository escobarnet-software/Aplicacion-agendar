<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Ya no se pide el DUI: se entra con el correo y se verifica el teléfono. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_accounts', function (Blueprint $table) {
            $table->text('dui')->nullable()->change();
            $table->string('dui_hash', 64)->nullable()->change();
        });

        // Correo único sin importar mayúsculas (se entra con él).
        DB::statement('UPDATE client_accounts SET email = lower(trim(email)) WHERE email IS NOT NULL');
    }

    public function down(): void
    {
        // No se vuelve a exigir el DUI.
    }
};
