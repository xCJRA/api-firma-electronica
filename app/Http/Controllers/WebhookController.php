<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use App\Models\Firmante;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use OpenApi\Attributes as OA;

class WebhookController extends Controller
{
    #[OA\Post(
        path: '/webhooks/docusign',
        summary: 'Recibe notificaciones de cambio de estado desde DocuSign',
        description: 'Este endpoint es llamado automáticamente por DocuSign. No requiere autenticación Sanctum.',
        tags: ['Webhooks'],
        responses: [
            new OA\Response(response: 200, description: 'Notificación procesada'),
            new OA\Response(response: 400, description: 'Payload inválido'),
        ]
    )]
    public function docusign(Request $request): Response
    {
        $payload = $request->all();

        Log::info('Webhook DocuSign recibido', $payload);

        $envelopeId = $payload['envelopeId'] ?? null;
        $status     = $payload['status'] ?? null;

        if (!$envelopeId || !$status) {
            return response('Payload inválido.', 400);
        }

        $documento = Documento::where('envelope_id', $envelopeId)->first();

        if (!$documento) {
            return response('OK', 200);
        }

        $estadoNormalizado = match ($status) {
            'completed' => 'completado',
            'declined'  => 'rechazado',
            'voided'    => 'rechazado',
            'delivered' => 'en_proceso',
            'sent'      => 'enviado',
            default     => $documento->estado,
        };

        $documento->update(['estado' => $estadoNormalizado]);

        if (isset($payload['recipients']['signers'])) {
            foreach ($payload['recipients']['signers'] as $signer) {
                $firmante = Firmante::where('documento_id', $documento->id)
                    ->where('recipient_id', $signer['recipientId'])
                    ->first();

                if ($firmante) {
                    $estadoFirmante = match ($signer['status']) {
                        'completed' => 'firmado',
                        'declined'  => 'rechazado',
                        default     => 'pendiente',
                    };

                    $firmante->update([
                        'estado'     => $estadoFirmante,
                        'firmado_at' => $estadoFirmante === 'firmado' ? now() : null,
                    ]);
                }
            }
        }

        return response('OK', 200);
    }
}
