<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Barazimi financiar: paratë që kompania ia paguan klientit
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending')->index(); // pending, paid, rejected
            $table->unsignedInteger('delivered_count');
            $table->unsignedInteger('returned_count');
            $table->decimal('cod_total', 10, 2);
            $table->decimal('delivery_total', 10, 2);
            $table->decimal('return_total', 10, 2);
            $table->decimal('net_amount', 10, 2);
            $table->string('client_note')->nullable();
            $table->string('payment_method', 20)->nullable(); // cash, bank
            $table->string('staff_note')->nullable();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // Barazimi i refuzimeve: kërkesa për kthimin fizik të pakove
        Schema::create('return_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('pending')->index(); // pending, completed, rejected
            $table->unsignedInteger('orders_count');
            $table->decimal('return_total', 10, 2);
            $table->string('client_note')->nullable();
            $table->string('staff_note')->nullable();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('processed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // Dorëzimi i parave të arkëtuara nga korrieri te financieri
        Schema::create('cash_handovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('orders_count');
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->nullable()->unique();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('package_size_id')->constrained()->restrictOnDelete();
            $table->foreignId('zone_id')->constrained()->restrictOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('settlement_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('return_request_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('cash_handover_id')->nullable()->constrained()->nullOnDelete();

            $table->string('recipient_name');
            $table->string('recipient_phone', 30);
            $table->string('recipient_city');
            $table->string('recipient_address');
            $table->string('description');
            $table->string('note')->nullable();

            $table->decimal('cod_amount', 10, 2); // shuma që arkëtohet nga marrësi
            // Çmimet kopjohen nga shablloni, që ndryshimi i tij të mos prekë porositë e vjetra
            $table->decimal('delivery_cost', 8, 2);
            $table->decimal('return_cost', 8, 2);

            $table->string('status', 30)->default('registered')->index();
            $table->timestamp('delivered_at')->nullable()->index();
            $table->timestamp('returned_at')->nullable()->index();
            $table->timestamps();
        });

        // Rrugëtimi i porosisë (tracking)
        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('status', 30);
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('refusals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->constrained('users')->restrictOnDelete();
            $table->string('reason', 40);
            $table->string('note')->nullable();
            $table->string('decision', 20)->default('pending')->index(); // pending, redelivery, return
            $table->string('decision_note')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        // Të hyrat dhe daljet që nuk vijnë nga porositë (paga, karburant, qira...)
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index(); // income, expense
            $table->string('category', 40);
            $table->decimal('amount', 10, 2);
            $table->date('date')->index();
            $table->string('description')->nullable();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        foreach (['transactions', 'refusals', 'order_events', 'orders', 'cash_handovers', 'return_requests', 'settlements'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
