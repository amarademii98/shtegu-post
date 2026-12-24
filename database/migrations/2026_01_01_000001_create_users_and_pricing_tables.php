<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 30)->nullable();
            $table->string('password'); // vetëm hash (bcrypt), kurrë tekst i thjeshtë
            $table->string('role', 30)->index();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        // Zonat dhe madhësitë përcaktojnë çmimin e transportit
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('package_sizes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 5)->unique();
            $table->string('name');
            $table->decimal('max_weight', 6, 2); // kg
            $table->timestamps();
        });

        // Shablloni i kostove: një listë çmimesh që i caktohet një ose më shumë klientëve
        Schema::create('price_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('description')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('price_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('price_template_id')->constrained()->cascadeOnDelete();
            $table->foreignId('package_size_id')->constrained()->restrictOnDelete();
            $table->foreignId('zone_id')->constrained()->restrictOnDelete();
            $table->decimal('delivery_price', 8, 2);
            $table->decimal('return_price', 8, 2);
            $table->timestamps();
            $table->unique(['price_template_id', 'package_size_id', 'zone_id'], 'template_size_zone_unique');
        });

        // Të dhënat e biznesit për përdoruesit me rolin klient (1 me 1)
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('price_template_id')->constrained()->restrictOnDelete();
            $table->string('business_name');
            $table->string('city');
            $table->string('address');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['clients', 'price_template_items', 'price_templates', 'package_sizes', 'zones', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
