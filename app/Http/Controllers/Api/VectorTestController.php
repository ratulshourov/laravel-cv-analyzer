<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\EmbeddingService;
use App\Services\QdrantService;
use Illuminate\Http\Request;

class VectorTestController extends Controller
{
    public function store(
        Request $request,
        EmbeddingService $embedding,
        QdrantService $qdrant
    ) {
        $data = $request->validate([
            'candidate_id' => ['required', 'integer'],
            'candidate_name' => ['required', 'string'],
            'content' => ['required', 'string'],
        ]);

        $vector = $embedding->generate($data['content']);

        $result = $qdrant->store(
            $data['candidate_id'],
            $vector,
            [
                'candidate_id' => $data['candidate_id'],
                'candidate_name' => $data['candidate_name'],
                'content' => $data['content'],
            ]
        );

        return response()->json([
            'message' => 'Vector stored successfully',
            'dimension' => count($vector),
            'result' => $result,
        ]);
    }

    public function search(
        Request $request,
        EmbeddingService $embedding,
        QdrantService $qdrant
    ) {
        $data = $request->validate([
            'query' => ['required', 'string'],
        ]);

        $vector = $embedding->generate($data['query']);

        $results = $qdrant->search($vector);

        return response()->json([
            'query' => $data['query'],
            'results' => $results,
        ]);
    }
}
