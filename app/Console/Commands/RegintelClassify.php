<?php

namespace App\Console\Commands;

use App\Jobs\ClassifyRegulationUpdateJob;
use App\Models\RegulationUpdate;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RegintelClassify extends Command
{
    protected $signature = 'regintel:classify {--since=} {--limit=0} {--only-new} {--queue}';
    protected $description = 'Clasifica registros de regulation_updates';

    public function handle(): int
    {
        $since = $this->option('since');
        $limit = (int)($this->option('limit') ?? 0);
        $onlyNew = (bool)$this->option('only-new');
        $queue = (bool)$this->option('queue');

        $q = RegulationUpdate::query();
        if ($since) {
            $q->where('created_at', '>=', Carbon::parse($since));
        }
        if ($onlyNew) {
            $q->where('status', 'new');
        }
        $q->orderByDesc('id');
        if ($limit > 0) {
            $q->limit($limit);
        }

        $ids = $q->pluck('id')->all();
        $this->info('Registros a clasificar: '.count($ids));

        $n = 0;
        foreach ($ids as $id) {
            if ($queue) {
                ClassifyRegulationUpdateJob::dispatch($id);
            } else {
                (new ClassifyRegulationUpdateJob($id))->handle();
            }
            $n++;
            if ($n % 100 === 0) {
                $this->line('Procesados: '.$n);
            }
        }

        $this->info('Listo. Procesados: '.$n);
        return self::SUCCESS;
    }
}
