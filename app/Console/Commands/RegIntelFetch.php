<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\RegulatorySource;
use App\Jobs\FetchRegulatorySourceJob;

class RegIntelFetch extends Command
{
    protected $signature = 'regintel:fetch {--source_id=} {--limit=50}';
    protected $description = 'Descarga actualizaciones de fuentes regulatorias (RSS/HTML) y crea registros en regulation_updates.';

    public function handle(): int
    {
        $q = RegulatorySource::query()->where('is_active', true);
        if ($id = $this->option('source_id')) {
            $q->where('id', $id);
        }
        $limit = (int) $this->option('limit') ?: 50;
        $count = 0;
        foreach ($q->take($limit)->get() as $src) {
            FetchRegulatorySourceJob::dispatch($src->id);
            $count++;
        }
        $this->info("Jobs encolados: {$count}");
        return self::SUCCESS;
    }
}
