<?php

namespace App\Console\Commands;

use App\Services\EmbeddingService;
use App\Services\OllamaService;
use App\Services\QdrantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class AiStackCheck extends Command
{
    protected $signature = 'ai:check';

    protected $description = 'Verify MySQL, Redis, Ollama models and Qdrant collection';

    public function handle(
        OllamaService $ollama,
        EmbeddingService $embeddings,
        QdrantService $qdrant,
    ): int {
        $ok = true;

        $ok = $this->report(DB::select('select 1') !== [], 'MySQL connection');

        try {
            Redis::connection()->ping();
            $ok = $this->report(true, 'Redis connection');
        } catch (Throwable $e) {
            $ok = $this->report(false, 'Redis connection', $e->getMessage());
        }

        try {
            $models = $ollama->installedModels();
            $ok = $this->report(true, 'Ollama API', implode(', ', $models) ?: 'no models');
            $ok = $this->report($this->hasModel($models, $ollama->chatModel()), "Chat model {$ollama->chatModel()}");
            $embeddingModel = (string) config('services.ollama.embedding_model');
            $ok = $this->report($this->hasModel($models, $embeddingModel), "Embedding model {$embeddingModel}");
        } catch (Throwable $e) {
            $ok = $this->report(false, 'Ollama API', $e->getMessage());
        }

        try {
            $vector = $embeddings->generate('stack health check');
            $ok = $this->report(count($vector) > 0, 'Embedding generation', count($vector).' dims');
        } catch (Throwable $e) {
            $ok = $this->report(false, 'Embedding generation', $e->getMessage());
        }

        try {
            $ok = $this->report($qdrant->collectionExists(), 'Qdrant collection '.$qdrant->collection());
        } catch (Throwable $e) {
            $ok = $this->report(false, 'Qdrant', $e->getMessage());
        }

        $this->newLine();
        $this->info($ok ? 'All systems ready.' : 'Some checks failed.');

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param  array<int, string>  $models
     */
    private function hasModel(array $models, string $name): bool
    {
        return collect($models)->contains(
            fn (string $model) => $model === $name
                || str_starts_with($model, $name.':')
                || str_starts_with($model, $name.'/')
        );
    }

    private function report(bool $pass, string $label, ?string $detail = null): bool
    {
        parent::line(sprintf(
            '  %s %s%s',
            $pass ? '<fg=green>OK</>' : '<fg=red>FAIL</>',
            $label,
            $detail ? " <fg=gray>({$detail})</>" : ''
        ));

        return $pass;
    }
}
