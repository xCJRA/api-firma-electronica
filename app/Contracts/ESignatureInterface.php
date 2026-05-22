<?php

namespace App\Contracts;

use App\Models\Documento;
use Illuminate\Http\UploadedFile;

/**
 * Contrato para cualquier proveedor de firma electrónica.
 * Para agregar un nuevo proveedor (SignNow, Tratto, etc.),
 * solo crea una clase que implemente esta interface.
 */
interface ESignatureInterface
{
    /**
     * Crea un envelope/sobre con el documento y los firmantes.
     * Retorna el ID del envelope generado por el proveedor.
     */
    public function crearEnvelope(Documento $documento, array $firmantes): string;

    /**
     * Consulta el estado actual de un envelope.
     * Retorna el estado normalizado: 'enviado', 'en_proceso', 'completado', 'rechazado'
     */
    public function consultarEstado(string $envelopeId): string;

    /**
     * Descarga el documento firmado como contenido binario (bytes del PDF).
     */
    public function descargarDocumento(string $envelopeId): string;
}
