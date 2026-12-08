<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organismes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // toujours en MAJUSCULES
            $table->string('sigle')->nullable();
            $table->enum('type', ['assurance', 'mutuelle', 'gestionnaire', 'bon']);
            $table->enum('status', ['ok', 'new', 'dup', 'merged', 'rejected', 'off'])->default('ok');
            $table->foreignId('merged_into')->nullable()->constrained('organismes')->nullOnDelete();
            $table->string('declared_by_type')->nullable(); // pharmacy | client | admin
            $table->unsignedBigInteger('declared_by_id')->nullable();
            $table->timestamps();
        });

        Schema::create('organisme_pharmacy', function (Blueprint $table) {
            $table->foreignId('organisme_id')->constrained()->cascadeOnDelete();
            $table->foreignId('pharmacy_id')->constrained()->cascadeOnDelete();
            $table->primary(['organisme_id', 'pharmacy_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organisme_pharmacy');
        Schema::dropIfExists('organismes');
    }
};
