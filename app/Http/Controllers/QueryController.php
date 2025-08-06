<?php

namespace App\Http\Controllers;

use App\Models\DocumentPage;
use App\Models\Query as QueryModel;
use App\Services\EmbeddingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QueryController extends Controller
{
    public function __construct(
        private EmbeddingService $embeddingService
    ) {}

    /**
     * @OA\Post(
     *     path="/api/query",
     *     summary="Realizar búsqueda semántica",
     *     tags={"Consultas"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"query"},
     *             @OA\Property(property="query", type="string", example="¿Cuáles son los requisitos para el proyecto?")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Resultados de la búsqueda",
     *         @OA\JsonContent(
     *             @OA\Property(property="query", type="string"),
     *             @OA\Property(property="results", type="array", @OA\Items(type="object")),
     *             @OA\Property(property="total_results", type="integer")
     *         )
     *     ),
     *     @OA\Response(response=401, description="No autorizado"),
     *     @OA\Response(response=422, description="Error de validación")
     * )
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string|max:1000',
        ]);

        $userQuery = $request->input('query');

        // Generate embedding for the query  
        $queryEmbedding = $this->embeddingService->generateEmbedding($userQuery);

        // Search for similar pages
        $similarPages = DocumentPage::with('document')
            ->whereNotNull('embedding')
            ->selectRaw('*, (embedding <=> ?) as distance', [json_encode($queryEmbedding)])
            ->orderBy('distance')
            ->limit(5)
            ->get();

        // Format results
        $results = $similarPages->map(function ($page) {
            return [
                'page_number' => $page->page_number,
                'content' => $page->content,
                'document_name' => $page->document->name,
                'distance' => $page->distance,
            ];
        });

        // Save query to history
        QueryModel::create([
            'user_id' => Auth::id(),
            'query' => $userQuery,
            'results' => $results->toArray(),
            'language' => app()->getLocale(),
        ]);

        return response()->json([
            'query' => $userQuery,
            'results' => $results,
            'total_results' => $results->count(),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/query/history",
     *     summary="Obtener historial de consultas",
     *     tags={"Consultas"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Historial de consultas",
     *         @OA\JsonContent(
     *             @OA\Property(property="queries", type="array", @OA\Items(type="object"))
     *         )
     *     ),
     *     @OA\Response(response=401, description="No autorizado")
     * )
     */
    public function history(): JsonResponse
    {
        $queries = Auth::user()->queries()
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return response()->json([
            'queries' => $queries,
        ]);
    }
}
