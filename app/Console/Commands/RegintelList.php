<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class RegintelList extends Command
{
    protected $signature = 'regintel:list
        {--limit=50}
        {--page=1}
        {--type=}
        {--product=}
        {--additive=}
        {--authority=}
        {--country=}
        {--region=}
        {--status=}
        {--after=}
        {--before=}
        {--q=}
        {--lang=}
        {--format=table : table|csv|json}
        {--out=} 
        {--colorants-only}';
    protected $description = 'Lista actualizaciones filtrando por columnas clave y con exportación opcional';

    public function handle(): int
    {
        $limit = max(1,(int)$this->option('limit'));
        $page = max(1,(int)$this->option('page'));
        $offset = ($page-1)*$limit;
        $type = $this->optLower('type');
        $product = $this->optLower('product');
        $additive = $this->optLower('additive');
        $authority = $this->optLower('authority');
        $country = $this->optLower('country');
        $region = $this->optLower('region');
        $status = $this->optLower('status');
        $after = $this->optLower('after');
        $before = $this->optLower('before');
        $q = $this->optLower('q');
        $lang = $this->optLower('lang') ?: null;
        $format = $this->optLower('format') ?: 'table';
        $out = $this->option('out') ? trim((string)$this->option('out')) : null;
        $colorantsOnly = (bool)$this->option('colorants-only');

        $query = DB::table('regulation_updates as ru')
            ->leftJoin('regulatory_sources as rs','rs.id','=','ru.regulatory_source_id');

        if ($type) $query->where('ru.regulation_type',$type);
        if ($product) $query->where('ru.product_category',$product);
        if ($status) $query->where('ru.status',$status);
        if ($country) $query->where('ru.country_id',(int)$country);
        if ($region) $query->where('rs.region',$region);
        if ($authority) {
            $query->where(function($w) use ($authority){
                $w->whereRaw('lower(ru.authority) like ?', ['%'.$authority.'%'])
                  ->orWhereRaw('lower(rs.authority) like ?', ['%'.$authority.'%']);
            });
        }
        if ($after) $query->whereRaw('date(coalesce(ru.published_at,ru.created_at)) >= date(?)', [$after]);
        if ($before) $query->whereRaw('date(coalesce(ru.published_at,ru.created_at)) <= date(?)', [$before]);

        if ($q) {
            $query->where(function($w) use ($q){
                $w->orWhereRaw('lower(ru.title) like ?', ['%'.$q.'%'])
                  ->orWhereRaw('lower(ru.summary) like ?', ['%'.$q.'%'])
                  ->orWhereRaw('lower(ru.url) like ?', ['%'.$q.'%']);
            });
        }

        if ($additive) {
            $terms = preg_split('/\s*\|\s*/', $additive);
            $query->where(function($w) use ($terms){
                foreach ($terms as $t) {
                    $w->orWhereRaw('lower(ru.title) like ?', ['%'.$t.'%'])
                      ->orWhereRaw('lower(ru.summary) like ?', ['%'.$t.'%'])
                      ->orWhereRaw('lower(ru.url) like ?', ['%'.$t.'%'])
                      ->orWhereRaw('lower(ru.additives) like ?', ['%'.$t.'%']);
                }
            });
        }

        if ($colorantsOnly) {
            $keys = [
                'color additive','colorant','colorante','fd&c','fd&c red','fd&c yellow','fd&c blue','fd&c green',
                'e100','e101','e102','e104','e110','e120','e122','e123','e124','e127','e129','e131','e132','e133','e140','e141','e150','e153','e160','e160a','e160b','e160c','e160d','e160e','e160f','e161','e171','e172','e173','e174','e175',
                'tartrazine','allura red','sunset yellow','ponceau','erythrosine','brilliant blue','indigotine','fast green',
                'red 40','red no. 40','rojo 40','rojo no. 40'
            ];
            $query->where(function($w) use ($keys){
                foreach ($keys as $k) {
                    $w->orWhereRaw('lower(ru.title) like ?', ['%'.$k.'%'])
                      ->orWhereRaw('lower(ru.summary) like ?', ['%'.$k.'%'])
                      ->orWhereRaw('lower(ru.url) like ?', ['%'.$k.'%'])
                      ->orWhereRaw('lower(ru.additives) like ?', ['%'.$k.'%']);
                }
            });
        }

        $query->orderByRaw('coalesce(ru.published_at,ru.created_at) desc')->orderBy('ru.id','desc');
        $rows = $query->offset($offset)->limit($limit)->get([
            'ru.id',
            DB::raw('coalesce(ru.authority, rs.authority) as authority'),
            'ru.regulation_type',
            'ru.product_category',
            DB::raw('coalesce(ru.published_at, ru.created_at) as date_at'),
            'ru.title',
            'ru.url',
            'ru.additives',
            'rs.region'
        ]);

        $outRows = [];
        foreach ($rows as $r) {
            $title = $r->title ?? '';
            if ($lang && $lang !== 'en') {
                $title = $this->translate($title, $lang);
            }
            $adds = $this->normalizeAdditives($r->additives);
            $outRows[] = [
                'ID' => $r->id,
                'Autoridad' => $r->authority,
                'Tipo' => $r->regulation_type,
                'Producto' => $r->product_category,
                'Fecha' => $r->date_at,
                'Título' => $title,
                'URL' => $r->url,
                'Aditivos' => $adds,
                'Región' => $r->region,
            ];
        }

        if ($format === 'json') {
            $this->line(json_encode($outRows, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
            return self::SUCCESS;
        }

        if ($format === 'csv') {
            $csv = $this->toCsv($outRows);
            if ($out) {
                file_put_contents(base_path($out), $csv);
                $this->info('CSV guardado en '.$out);
            } else {
                $this->line($csv);
            }
            return self::SUCCESS;
        }

        $this->printTable($outRows);
        return self::SUCCESS;
    }

    private function optLower(string $k): ?string
    {
        $v = $this->option($k);
        if ($v === null) return null;
        $v = is_string($v) ? trim($v) : $v;
        if ($v === '') return null;
        return mb_strtolower((string)$v);
    }

    private function normalizeAdditives($raw): string
    {
        if (!$raw) return '';
        if (is_array($raw)) return implode(', ', $raw);
        $t = (string)$raw;
        $j = json_decode($t, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($j)) {
            return implode(', ', $j);
        }
        return $t;
    }

    private function translate(?string $text, string $target): string
    {
        $text = (string)($text ?? '');
        if ($text === '') return $text;
        $apiKey = env('DEEPL_API_KEY');
        $base = env('DEEPL_API_BASE', 'https://api-free.deepl.com');
        if (!$apiKey) return $text;
        try {
            $res = Http::asForm()->timeout(20)->post(rtrim($base,'/').'/v2/translate', [
                'auth_key' => $apiKey,
                'text' => $text,
                'target_lang' => strtoupper($target),
                'preserve_formatting' => 1,
            ]);
            if ($res->ok() && isset($res['translations'][0]['text'])) {
                return (string)$res['translations'][0]['text'];
            }
        } catch (\Throwable $e) {}
        return $text;
    }

    private function toCsv(array $rows): string
    {
        if (empty($rows)) return "ID,Autoridad,Tipo,Producto,Fecha,Título,URL,Aditivos,Región\n";
        $fh = fopen('php://temp','r+');
        fputcsv($fh, array_keys($rows[0]));
        foreach ($rows as $r) fputcsv($fh, $r);
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);
        return $csv;
    }

    private function printTable(array $rows): void
    {
        $this->line('ID | Autoridad | Tipo | Producto | Fecha | Título | URL | Aditivos | Región');
        foreach ($rows as $r) {
            $line = $r['ID'].' | '
                .($r['Autoridad'] ?? '').' | '
                .($r['Tipo'] ?? '').' | '
                .($r['Producto'] ?? '').' | '
                .($r['Fecha'] ?? '').' | '
                .str_replace(["\n","\r"],' ', $r['Título'] ?? '').' | '
                .($r['URL'] ?? '').' | '
                .($r['Aditivos'] ?? '').' | '
                .($r['Región'] ?? '');
            $this->line($line);
        }
    }
}
