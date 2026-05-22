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
        Schema::create('documentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('titulo');
            $table->string('archivo_path');              // ruta del PDF en storage
            $table->string('envelope_id')->nullable();   // ID que nos da DocuSign
            $table->string('proveedor')->default('docusign'); // escalabilidad: qué servicio usó
            $table->enum('estado', [
                'pendiente',    // recién subido, aún no enviado
                'enviado',      // enviado a DocuSign, esperando firmas
                'en_proceso',   // al menos un firmante ya firmó
                'completado',   // todos firmaron
                'rechazado'     // algún firmante rechazó
            ])->default('pendiente');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('documentos');
    }
};
