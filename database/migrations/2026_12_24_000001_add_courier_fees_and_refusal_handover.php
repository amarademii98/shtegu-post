<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sa paguhet korrieri për një pako të dorëzuar, sipas madhësisë
        Schema::table('package_sizes', function (Blueprint $table) {
            $table->decimal('courier_fee', 6, 2)->default(0);
        });

        Schema::create('courier_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('paid_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('orders_count');
            $table->decimal('amount', 10, 2);
            $table->timestamps();
        });

        // Tarifa kopjohet te porosia kur dorëzohet, që ndryshimi i saj të mos prekë punën e kryer
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('courier_fee', 6, 2)->nullable();
            $table->foreignId('courier_payout_id')->nullable()->constrained()->nullOnDelete();
        });

        // Kur dhe te kush e dorëzoi korrieri pakon e refuzuar
        Schema::table('refusals', function (Blueprint $table) {
            $table->foreignId('received_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('received_at')->nullable();
        });

        // Të dhënat ekzistuese: tarifat fillestare dhe refuzimet që janë vendosur më parë
        foreach (['S' => 0.60, 'M' => 0.80, 'L' => 1.00, 'XL' => 1.50] as $code => $fee) {
            $sizes = DB::table('package_sizes')->where('code', $code);
            $sizes->clone()->update(['courier_fee' => $fee]);
            DB::table('orders')->whereIn('package_size_id', $sizes->clone()->pluck('id'))
                ->where('status', 'delivered')->update(['courier_fee' => $fee]);
        }
        DB::table('refusals')->where('decision', '!=', 'pending')
            ->update(['received_at' => DB::raw('processed_at'), 'received_by' => DB::raw('processed_by')]);
    }

    public function down(): void
    {
        Schema::table('refusals', function (Blueprint $table) {
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn('received_at');
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('courier_payout_id');
            $table->dropColumn('courier_fee');
        });
        Schema::dropIfExists('courier_payouts');
        Schema::table('package_sizes', fn (Blueprint $table) => $table->dropColumn('courier_fee'));
    }
};
