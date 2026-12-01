<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reservas para varios rubros: mesas, espacios, hospedaje y pedidos para recoger,
 * además de anticipos y planes por rubro.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Mesa (personas), cancha o salón (capacidad), habitación (huéspedes máximos).
        Schema::table('staff', function (Blueprint $table) {
            $table->unsignedSmallInteger('capacity')->nullable()->after('specialty');
        });

        Schema::table('services', function (Blueprint $table) {
            // Hospedaje: el precio es por noche. Pedidos no usan servicios (tienen productos).
            $table->string('price_unit', 10)->default('reserva')->after('price');
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedSmallInteger('party_size')->nullable()->after('service_id');
            $table->json('details')->nullable()->after('notes');
            // Anticipo: el cliente paga con el enlace del negocio y reporta su comprobante.
            $table->decimal('deposit_amount', 8, 2)->nullable();
            $table->string('deposit_status', 20)->nullable(); // pendiente | reportado | pagado
            $table->string('deposit_reference', 120)->nullable();
            $table->timestamp('deposit_paid_at')->nullable();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('description', 300)->nullable();
            $table->string('category', 60)->nullable();
            $table->decimal('price', 8, 2);
            $table->string('photo_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['business_id', 'is_active']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('code', 12);
            $table->string('public_token', 40)->unique();
            $table->timestamp('pickup_at');
            $table->string('status', 20)->default('recibido');
            $table->decimal('total', 10, 2)->default(0);
            $table->string('notes', 300)->nullable();
            $table->string('source', 20)->default('pagina_publica');
            $table->decimal('deposit_amount', 8, 2)->nullable();
            $table->string('deposit_status', 20)->nullable();
            $table->string('deposit_reference', 120)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'pickup_at']);
            $table->unique(['business_id', 'code']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->decimal('unit_price', 8, 2);
            $table->unsignedSmallInteger('quantity');
            $table->string('notes', 150)->nullable();
            $table->timestamps();
        });

        Schema::table('plans', function (Blueprint $table) {
            $table->json('modes')->nullable()->after('features'); // null = todos los rubros
            $table->boolean('allows_deposits')->default(false)->after('modes');
            $table->boolean('allows_orders')->default(false)->after('allows_deposits');
        });

        Schema::table('businesses', function (Blueprint $table) {
            // El administrador puede habilitar anticipos aunque el plan no los incluya.
            $table->boolean('deposits_enabled')->default(false);
        });

        Schema::table('message_logs', function (Blueprint $table) {
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', fn (Blueprint $t) => $t->dropConstrainedForeignId('order_id'));
        Schema::table('businesses', fn (Blueprint $t) => $t->dropColumn('deposits_enabled'));
        Schema::table('plans', fn (Blueprint $t) => $t->dropColumn(['modes', 'allows_deposits', 'allows_orders']));
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('products');
        Schema::table('appointments', fn (Blueprint $t) => $t->dropColumn(['party_size', 'details', 'deposit_amount', 'deposit_status', 'deposit_reference', 'deposit_paid_at']));
        Schema::table('services', fn (Blueprint $t) => $t->dropColumn('price_unit'));
        Schema::table('staff', fn (Blueprint $t) => $t->dropColumn('capacity'));
    }
};
