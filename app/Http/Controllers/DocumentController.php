<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentPage;
use App\Services\EmbeddingService;
use App\Services\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 */
class DocumentController extends Controller
{
    public function __construct(
        private PdfService $pdfService,
        private EmbeddingService $embeddingService
    ) {}

    /**
     * @OA\Post(
     *     path="/api/documents/upload",
     *     summary="Subir documento PDF",
     *     tags={"Documentos"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(
     *                     property="file",
     *                     type="file",
     *                     format="binary",
     *                     description="Archivo PDF a subir"
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Documento subido exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="document", type="object")
     *         )
     *     ),
     *     @OA\Response(response=401, description="No autorizado"),
     *     @OA\Response(response=422, description="Error de validación")
     * )
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:pdf|max:10240', // 10MB max
        ]);

        $file = $request->file('file');
        $fileName = time().'_'.$file->getClientOriginalName();
        $filePath = $file->storeAs('documents', $fileName, 'public');

        // Create document record
        $document = Document::create([
            'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $filePath,
            'user_id' => Auth::id(),
            'language' => app()->getLocale(),
        ]);

        // Process PDF and extract pages
        $pages = $this->pdfService->extractTextFromPdf(storage_path('app/public/'.$filePath));

        $document->update(['total_pages' => count($pages)]);

        // Create pages and generate embeddings
        foreach ($pages as $pageData) {
            $embedding = $this->embeddingService->generateEmbedding($pageData['content']);

            DocumentPage::create([
                'document_id' => $document->id,
                'page_number' => $pageData['page_number'],
                'content' => $pageData['content'],
                'embedding' => $embedding,
            ]);
        }

        return response()->json([
            'message' => 'Document uploaded and processed successfully',
            'document' => $document->load('pages'),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/documents",
     *     summary="Listar documentos del usuario",
     *     tags={"Documentos"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Lista de documentos",
     *         @OA\JsonContent(
     *             @OA\Property(property="documents", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=401, description="No autorizado")
     * )
     */
    public function index(): JsonResponse
    {
        $documents = Auth::user()->documents()->with('pages')->get();

        return response()->json([
            'documents' => $documents,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/documents/{id}",
     *     summary="Obtener documento específico",
     *     tags={"Documentos"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Documento encontrado",
     *         @OA\JsonContent(
     *             @OA\Property(property="document", type="object")
     *         )
     *     ),
     *     @OA\Response(response=401, description="No autorizado"),
     *     @OA\Response(response=403, description="No autorizado para este documento"),
     *     @OA\Response(response=404, description="Documento no encontrado")
     * )
     */
    public function show(Document $document): JsonResponse
    {
        if ($document->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'document' => $document->load('pages'),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/documents/{id}",
     *     summary="Eliminar documento",
     *     tags={"Documentos"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Documento eliminado exitosamente",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string")
     *         )
     *     ),
     *     @OA\Response(response=401, description="No autorizado"),
     *     @OA\Response(response=403, description="No autorizado para este documento")
     * )
     */
    public function destroy(Document $document): JsonResponse
    {
        if ($document->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Delete file from storage
        Storage::disk('public')->delete($document->file_path);

        // Delete document (pages will be deleted via cascade)
        $document->delete();

        return response()->json([
            'message' => 'Document deleted successfully',
        ]);
    }
}
