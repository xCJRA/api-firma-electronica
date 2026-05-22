<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'API de Firma Electrónica',
    version: '1.0.0',
    description: 'API REST que integra DocuSign para gestionar el flujo completo de firma electrónica de documentos PDF. Construida con Laravel 11 y autenticación Sanctum.',
    contact: new OA\Contact(
        name: 'César José Reyes Alonso',
        email: 'cesarjreyesa1@gmail.com'
    )
)]
#[OA\Server(
    url: '/api',
    description: 'Servidor local'
)]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Token',
    description: 'Token de Sanctum. Obtenlo en POST /api/login'
)]
#[OA\Tag(name: 'Autenticación', description: 'Endpoints de registro, login y logout')]
#[OA\Tag(name: 'Documentos', description: 'Gestión de documentos y firma electrónica')]
#[OA\Tag(name: 'Webhooks', description: 'Notificaciones automáticas de DocuSign')]
abstract class Controller
{
}
