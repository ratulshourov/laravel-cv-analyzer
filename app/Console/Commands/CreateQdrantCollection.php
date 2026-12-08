<?php

namespace App\Console\Commands;

use App\Services\QdrantService;
use Illuminate\Console\Command;
use Throwable;

class CreateQdrantCollection extends Command
{
    protected $signature = 'qdrant:create-collection {--recreate : Drop and recreate the collection}';

    protected $description = 'Create the Qdrant collection used for CV vector storage';

    public function handle(QdrantService $qdrant): int
    {
        try {
            if ($this->option('recreate') && $qdrant->collectionExists()) {
                $qdrant->deleteCollection();
                $this->warn('Existing collection deleted.');
            }

            if ($qdrant->collectionExists() && ! $this->option('recreate')) {
                $this->info('Collection already exists: '.$qdrant->collection());

                return self::SUCCESS;
            }

            $qdrant->ensureCollection();
            $this->info('Collection ready: '.$qdrant->collection());

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
