<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('specialty')->nullable();
            $table->string('color', 7)->default('#2563EB');
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['business_id', 'is_active']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('buffer_minutes')->default(0);
            $table->decimal('price', 8, 2)->default(0);
            $table->decimal('deposit_amount', 8, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['business_id', 'is_active']);
        });

        Schema::create('service_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->decimal('price_override', 8, 2)->nullable();
            $table->unsignedSmallInteger('duration_override')->nullable();

            $table->unique(['service_id', 'staff_id']);
        });

        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = domingo … 6 = sábado
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();

            $table->index(['staff_id', 'day_of_week']);
        });

        Schema::create('time_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            // NULL = cierre de todo el negocio (feriado nacional, inventario…)
            $table->foreignId('staff_id')->nullable()->constrained('staff')->cascadeOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->string('reason', 20)->default('otro');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'starts_at', 'ends_at']);
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('whatsapp_consent_at')->nullable();
            $table->unsignedInteger('no_show_count')->default(0);
            $table->timestamps();

            $table->unique(['business_id', 'phone']);
            $table->index(['business_id', 'name']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->timestampTz('blocked_until'); // fin + tiempo de preparación
            $table->string('status', 20)->default('pendiente');
            $table->string('source', 20)->default('panel');
            $table->decimal('price', 8, 2)->default(0);
            $table->text('notes')->nullable();
            $table->string('public_token', 64)->unique();
            $table->timestamp('confirmed_at')->nullable();
            $table->string('confirmed_via', 20)->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_via', 20)->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('reminder_24h_sent_at')->nullable();
            $table->timestamp('reminder_2h_sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['business_id', 'starts_at']);
            $table->index(['staff_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            // Blindaje a nivel de base de datos: un profesional nunca puede tener
            // dos citas activas que se traslapen, aunque lleguen al mismo milisegundo.
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
            DB::statement(<<<'SQL'
                ALTER TABLE appointments
                ADD CONSTRAINT appointments_no_overlap
                EXCLUDE USING gist (
                    staff_id WITH =,
                    tstzrange(starts_at, blocked_until, '[)') WITH &&
                ) WHERE (status <> 'cancelada')
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('time_off');
        Schema::dropIfExists('working_hours');
        Schema::dropIfExists('service_staff');
        Schema::dropIfExists('services');
        Schema::dropIfExists('staff');
    }
};
