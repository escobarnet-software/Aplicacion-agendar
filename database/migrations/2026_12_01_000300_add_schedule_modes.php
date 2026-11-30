<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            // fijo = usa el horario del negocio; personalizado = su propio horario
            $table->string('schedule_mode', 15)->default('fijo')->after('is_active');
        });

        Schema::create('schedule_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('blocks'); // [{day_of_week, starts_at, ends_at}]
            $table->string('message')->nullable();
            $table->string('status', 15)->default('pendiente'); // pendiente | aprobado | rechazado
            $table->string('response')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_requests');
        Schema::table('staff', fn (Blueprint $t) => $t->dropColumn('schedule_mode'));
    }
};
