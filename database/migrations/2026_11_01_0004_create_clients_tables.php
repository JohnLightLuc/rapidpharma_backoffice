<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 12)->unique(); // RP-48213
            $table->string('phone')->unique();
            $table->string('nom');
            $table->string('prenoms');
            $table->string('email')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('blood_group', 3)->nullable();
            $table->unsignedInteger('wallet')->default(0);
            $table->enum('status', ['active', 'suspended'])->default('active');
            $table->timestamps();
        });

        Schema::create('client_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['domicile', 'travail', 'autre']);
            $table->string('label')->nullable();
            $table->string('line');
            $table->string('commune');
            $table->string('info')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('client_organisme', function (Blueprint $table) {
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organisme_id')->constrained()->cascadeOnDelete();
            $table->primary(['client_id', 'organisme_id']);
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->enum('plan', ['mensuel', 'trimestriel', 'annuel']);
            $table->unsignedInteger('price');
            $table->date('starts_at');
            $table->date('ends_at');
            $table->enum('status', ['active', 'expired', 'cancelled'])->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('client_organisme');
        Schema::dropIfExists('client_addresses');
        Schema::dropIfExists('clients');
    }
};
