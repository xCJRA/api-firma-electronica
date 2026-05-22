<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('firmantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('documento_id')->constrained()->onDelete('cascade');
            $table->string('nombre');
            $table->string('email');
            $table->enum('rol', ['gerente', 'cliente']);
            $table->unsignedTinyInteger('orden');        // 1 = firma primero
            $table->string('recipient_id')->nullable();  // ID en DocuSign
            $table->enum('estado', [
                'pendiente',
                'firmado',
                'rechazado'
            ])->default('pendiente');
            $table->timestamp('firmado_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('firmantes');
    }
};
