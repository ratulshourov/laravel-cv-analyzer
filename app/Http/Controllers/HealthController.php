<?php

namespace App\Http\Controllers;

use App\Services\OllamaService;
use App\Services\QdrantService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\View\View;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(
        OllamaService $ollama,
        QdrantService $qdrant,
    ): View {
        $checks = [];

        $checks['mysql'] = $this->check(fn () => DB::select('select 1') !== []);
        $checks['redis'] = $this->check(fn () => Redis::connection()->ping() !== null);
        $checks['ollama'] = $this->check(fn () => $ollama->isAvailable());
        $checks['qdrant'] = $this->check(fn () => $qdrant->collectionExists());

        $models = [];

        try {
            $models = $ollama->installedModels();
        } catch (Throwable) {
            // Ollama down; check already recorded as failed.
        }

        return view('health', [
            'checks' => $checks,
            'models' => $models,
            'chatModel' => config('services.ollama.chat_model'),
            'embeddingModel' => config('services.ollama.embedding_model'),
            'collection' => config('services.qdrant.collection'),
        ]);
    }

    private function check(callable $probe): bool
    {
        try {
            return (bool) $probe();
        } catch (Throwable) {
            return false;
        }
    }
}
