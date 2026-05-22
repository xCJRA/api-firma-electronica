<?php

namespace App\Services\DocuSign;

use App\Contracts\ESignatureInterface;
use App\Models\Documento;
use DocuSign\eSign\Api\EnvelopesApi;
use DocuSign\eSign\Model\Document;
use DocuSign\eSign\Model\EnvelopeDefinition;
use DocuSign\eSign\Model\Recipients;
use DocuSign\eSign\Model\Signer;
use DocuSign\eSign\Model\SignHere;
use DocuSign\eSign\Model\Tabs;

class DocuSignService implements ESignatureInterface
{
    public function __construct(
        private DocuSignAuthService $authService
    ) {}

    /**
     * Crea un envelope en DocuSign con el PDF y los firmantes.
     */
    public function crearEnvelope(Documento $documento, array $firmantes): string
    {
        $apiClient = $this->authService->getApiClient();
        $envelopesApi = new EnvelopesApi($apiClient);

        // 1. Preparar el documento PDF en base64
        $pdfPath = storage_path('app/private/' . $documento->archivo_path);
        $contenidoPdf = base64_encode(file_get_contents($pdfPath));

        $docuSignDocument = new Document([
            'document_base64' => $contenidoPdf,
            'name'            => $documento->titulo,
            'file_extension'  => 'pdf',
            'document_id'     => '1',
        ]);

        // 2. Preparar cada firmante con su campo de firma
        $signers = [];
        foreach ($firmantes as $firmante) {
            // Campo de firma (donde aparece el cuadro de firma en el PDF)
            $signHere = new SignHere([
                'anchor_string'  => '/firma_' . $firmante['orden'] . '/',  // ancla en el PDF
                'anchor_units'   => 'pixels',
                'anchor_x_offset' => '20',
                'anchor_y_offset' => '-10',
            ]);

            $signer = new Signer([
                'email'         => $firmante['email'],
                'name'          => $firmante['nombre'],
                'recipient_id'  => (string) $firmante['orden'],
                'routing_order' => (string) $firmante['orden'],  // orden de firma
                'tabs'          => new Tabs(['sign_here_tabs' => [$signHere]]),
            ]);

            $signers[] = $signer;
        }

        // 3. Construir el envelope
        $envelopeDefinition = new EnvelopeDefinition([
            'email_subject' => 'Por favor firme el documento: ' . $documento->titulo,
            'documents'     => [$docuSignDocument],
            'recipients'    => new Recipients(['signers' => $signers]),
            'status'        => 'sent',  // 'sent' = enviar de inmediato, 'created' = borrador
        ]);

        // 4. Enviar a DocuSign
        $resultado = $envelopesApi->createEnvelope(
            config('docusign.account_id'),
            $envelopeDefinition
        );

        return $resultado->getEnvelopeId();
    }

    /**
     * Consulta el estado del envelope en DocuSign y lo normaliza.
     */
    public function consultarEstado(string $envelopeId): string
    {
        $apiClient = $this->authService->getApiClient();
        $envelopesApi = new EnvelopesApi($apiClient);

        $envelope = $envelopesApi->getEnvelope(
            config('docusign.account_id'),
            $envelopeId
        );

        // DocuSign usa sus propios estados, los normalizamos a los nuestros
        return match ($envelope->getStatus()) {
            'completed' => 'completado',
            'declined'  => 'rechazado',
            'voided'    => 'rechazado',
            'sent'      => 'enviado',
            'delivered' => 'en_proceso',
            default     => 'enviado',
        };
    }

    /**
     * Descarga el PDF firmado desde DocuSign.
     */
    public function descargarDocumento(string $envelopeId): string
    {
        $apiClient = $this->authService->getApiClient();
        $envelopesApi = new EnvelopesApi($apiClient);

        $result = $envelopesApi->getDocument(
            config('docusign.account_id'),
            $envelopeId,
            'combined'  // 'combined' = todos los docs del envelope en un solo PDF
        );

        return file_get_contents($result->getPathname());
    }
}
