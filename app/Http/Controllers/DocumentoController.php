<?php

namespace App\Http\Controllers;

use App\Contracts\ESignatureInterface;
use App\Http\Requests\CrearDocumentoRequest;
use App\Models\Documento;
use App\Models\Firmante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class DocumentoController extends Controller
{
    public function __construct(
        private ESignatureInterface $signatureService
    ) {}

    #[OA\Get(
        path: '/documentos',
        summary: 'Listar todos los documentos del usuario autenticado',
        security: [['sanctum' => []]],
        tags: ['Documentos'],
        responses: [
            new OA\Response(response: 200, description: 'Lista de documentos'),
            new OA\Response(response: 401, description: 'No autenticado'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $documentos = $request->user()
            ->documentos()
            ->with('firmantesOrdenados')
            ->latest()
            ->get();

        return response()->json(['data' => $documentos]);
    }

    #[OA\Post(
        path: '/documentos',
        summary: 'Subir PDF y enviarlo a DocuSign para firma',
        security: [['sanctum' => []]],
        tags: ['Documentos'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['titulo', 'archivo', 'firmantes'],
                    properties: [
                        new OA\Property(property: 'titulo', type: 'string', example: 'Contrato de servicios'),
                        new OA\Property(property: 'archivo', type: 'string', format: 'binary'),
                        new OA\Property(
                            property: 'firmantes[0][nombre]',
                            type: 'string',
                            example: 'Juan Gerente'
                        ),
                        new OA\Property(
                            property: 'firmantes[0][email]',
                            type: 'string',
                            example: 'gerente@empresa.com'
                        ),
                        new OA\Property(
                            property: 'firmantes[0][rol]',
                            type: 'string',
                            enum: ['gerente', 'cliente'],
                            example: 'gerente'
                        ),
                        new OA\Property(
                            property: 'firmantes[0][orden]',
                            type: 'integer',
                            example: 1
                        ),
                    ]
                )
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Documento enviado a DocuSign correctamente'),
            new OA\Response(response: 422, description: 'Error de validación'),
            new OA\Response(response: 500, description: 'Error al comunicarse con DocuSign'),
        ]
    )]
    public function store(CrearDocumentoRequest $request): JsonResponse
    {
        $path = $request->file('archivo')->store('documentos', 'local');

        $documento = Documento::create([
            'user_id'      => $request->user()->id,
            'titulo'       => $request->titulo,
            'archivo_path' => $path,
            'proveedor'    => 'docusign',
            'estado'       => 'pendiente',
        ]);

        foreach ($request->firmantes as $data) {
            Firmante::create([
                'documento_id' => $documento->id,
                'nombre'       => $data['nombre'],
                'email'        => $data['email'],
                'rol'          => $data['rol'],
                'orden'        => $data['orden'],
            ]);
        }

        try {
            $envelopeId = $this->signatureService->crearEnvelope(
                $documento,
                $request->firmantes
            );

            $documento->update([
                'envelope_id' => $envelopeId,
                'estado'      => 'enviado',
            ]);

            foreach ($documento->firmantesOrdenados as $index => $firmante) {
                $firmante->update(['recipient_id' => (string) ($index + 1)]);
            }

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'El documento se guardó pero ocurrió un error al enviarlo a DocuSign.',
                'error'   => $e->getMessage(),
                'data'    => $documento->load('firmantesOrdenados'),
            ], 500);
        }

        return response()->json([
            'message' => 'Documento enviado a DocuSign correctamente.',
            'data'    => $documento->load('firmantesOrdenados'),
        ], 201);
    }

    #[OA\Get(
        path: '/documentos/{id}',
        summary: 'Obtener detalle y estado de un documento',
        security: [['sanctum' => []]],
        tags: ['Documentos'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Detalle del documento'),
            new OA\Response(response: 404, description: 'Documento no encontrado'),
        ]
    )]
    public function show(Request $request, int $id): JsonResponse
    {
        $documento = $request->user()
            ->documentos()
            ->with('firmantesOrdenados')
            ->findOrFail($id);

        if ($documento->envelope_id && $documento->estado !== 'completado') {
            try {
                $estadoActual = $this->signatureService->consultarEstado($documento->envelope_id);
                if ($estadoActual !== $documento->estado) {
                    $documento->update(['estado' => $estadoActual]);
                    $documento->refresh();
                }
            } catch (\Exception $e) {
                // Si DocuSign no responde, mostramos el estado en BD
            }
        }

        return response()->json(['data' => $documento]);
    }

    #[OA\Get(
        path: '/documentos/{id}/descargar',
        summary: 'Descargar el PDF firmado desde DocuSign',
        security: [['sanctum' => []]],
        tags: ['Documentos'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'PDF firmado'),
            new OA\Response(response: 400, description: 'El documento aún no está completado'),
            new OA\Response(response: 404, description: 'Documento no encontrado'),
        ]
    )]
    public function descargar(Request $request, int $id)
    {
        $documento = $request->user()->documentos()->findOrFail($id);

        if ($documento->estado !== 'completado') {
            return response()->json([
                'message' => 'El documento aún no ha sido firmado por todos los firmantes.',
                'estado'  => $documento->estado,
            ], 400);
        }

        try {
            $pdfBytes    = $this->signatureService->descargarDocumento($documento->envelope_id);
            $nombreArchivo = 'firmado_' . $documento->id . '_' . now()->format('Ymd') . '.pdf';

            return response($pdfBytes, 200, [
                'Content-Type'        => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $nombreArchivo . '"',
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error al descargar el documento desde DocuSign.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
