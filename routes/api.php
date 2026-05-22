<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// ─── Autenticación ────────────────────────────────────────────────────────────
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// ─── Webhook de DocuSign (sin auth — DocuSign no puede enviar tokens) ─────────
Route::post('/webhooks/docusign', [WebhookController::class, 'docusign']);

// ─── Rutas protegidas con Sanctum ─────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Documentos
    Route::get('/documentos',                [DocumentoController::class, 'index']);
    Route::post('/documentos',               [DocumentoController::class, 'store']);
    Route::get('/documentos/{id}',           [DocumentoController::class, 'show']);
    Route::get('/documentos/{id}/descargar', [DocumentoController::class, 'descargar']);
});
