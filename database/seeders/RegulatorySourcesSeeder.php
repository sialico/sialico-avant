<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RegulatorySourcesSeeder extends Seeder
{
    public function run(): void
    {
        $csvPath = storage_path('app/regintel_sources_merged.csv');
        if (!file_exists($csvPath)) {
            $this->command?->error("No encuentro el CSV en: {$csvPath}");
            return;
        }

        // Abrir CSV
        $fh = fopen($csvPath, 'r');
        if ($fh === false) {
            $this->command?->error("No pude abrir el CSV.");
            return;
        }

        // Detectar delimitador automáticamente con la primera línea
        $first = fgets($fh);
        if ($first === false) {
            $this->command?->error("CSV vacío.");
            return;
        }
        $commaCount = substr_count($first, ',');
        $semiCount  = substr_count($first, ';');
        $delimiter  = $semiCount > $commaCount ? ';' : ',';
        rewind($fh);

        // Leer encabezados y normalizarlos (snake sencillo)
        $headers = fgetcsv($fh, 0, $delimiter);
        if ($headers === false) {
            $this->command?->error("No pude leer encabezados.");
            return;
        }
        $norm = function ($h) {
            $h = trim((string)$h);
            $h = strtr($h, [
                '-' => ' ', '.' => ' ', '/' => ' ', "\n" => ' ', "\r" => ' ',
                'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ñ'=>'n',
                'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ñ'=>'N',
            ]);
            $h = preg_replace('/\s+/', ' ', strtolower($h));
            $h = preg_replace('/[^a-z0-9 ]+/', '', $h);
            return str_replace(' ', '_', $h);
        };
        $headers = array_map($norm, $headers);
        $idx = array_flip($headers);

        // Lector seguro: si la columna no existe, regresa null
        $R = function (array $row, array $idx, string $col) {
            return isset($idx[$col]) ? ($row[$idx[$col]] ?? null) : null;
        };

        // Normalización de idioma
        $langMap = [
            'english'=>'en','en'=>'en','eng'=>'en',
            'espanol'=>'es','español'=>'es','es'=>'es','spa'=>'es',
            'french'=>'fr','francais'=>'fr','français'=>'fr','fr'=>'fr',
            'portuguese'=>'pt','pt'=>'pt',
            'german'=>'de','deutsch'=>'de','de'=>'de',
        ];
        $normLang = fn($x) => $x ? ($langMap[strtolower(trim($x))] ?? substr(strtolower(trim($x)),0,2)) : null;

        // Mapa de estados US (para state_code cuando aplique)
        $usStates = [
            'AL','AK','AZ','AR','CA','CO','CT','DE','FL','GA','HI','ID','IL','IN','IA',
            'KS','KY','LA','ME','MD','MA','MI','MN','MS','MO','MT','NE','NV','NH','NJ',
            'NM','NY','NC','ND','OH','OK','OR','PA','RI','SC','SD','TN','TX','UT','VT',
            'VA','WA','WV','WI','WY','DC'
        ];

        // Detectar país a partir de "region" tipo US-CA, EU-AT, CA-FED, etc.
        $parseRegion = function (?string $region) use ($usStates) {
            $country = null; $state = null;
            if ($region) {
                if (preg_match('/^([A-Z]{2,3})(?:-([A-Z]{2,3}))?$/', strtoupper(trim($region)), $m)) {
                    $country = $m[1];
                    $maybe = $m[2] ?? null;
                    if ($country === 'US' && $maybe && in_array($maybe, $usStates, true)) {
                        $state = $maybe;
                    }
                }
            }
            return [$country, $state];
        };

        // Detección adicional por agencia si no hay region clara
        $detectCountryByAgency = function ($agency) {
            $st = strtolower((string)$agency);
            if (!$st) return null;
            if (str_contains($st,'fda')||str_contains($st,'usda')||str_contains($st,'cdc')||str_contains($st,'epa')||str_contains($st,'noaa')) return 'US';
            if (str_contains($st,'canada')||str_contains($st,'cfia')||str_contains($st,'phac')||str_contains($st,'health canada')) return 'CA';
            if (str_contains($st,'european')||str_contains($st,'efsa')||str_contains($st,'eu ')) return 'EU';
            return null;
        };

        // Alcance
        $scopeLevel = function ($countryCode, $state, $agency) {
            $a = strtolower((string)$agency);
            if ($countryCode === 'EU') return 'eu';
            if ($countryCode === 'US' && $state) return 'state';
            if (str_contains($a,'fda')||str_contains($a,'usda')||str_contains($a,'cdc')||str_contains($a,'epa')||str_contains($a,'noaa')) return 'federal';
            if (in_array($countryCode, ['US','CA']) && !$state) return 'federal';
            return 'other';
        };

        // Programas básicos por heurística
        $detectProgram = function (?string $txt) {
            if (!$txt) return null;
            $s = strtolower($txt);
            if (str_contains($s,'fsvp')) return 'FSVP';
            if (str_contains($s,'recall')) return 'Recalls';
            if (str_contains($s,'outbreak')) return 'Outbreaks';
            if (str_contains($s,'pesticide') || str_contains($s,'mrl')) return 'Pesticides';
            return null;
        };

        // Último recurso: dominio de una URL
        $hostFrom = function (?string $u) {
            if (!$u) return null;
            $h = parse_url($u, PHP_URL_HOST);
            return $h ? preg_replace('/^www\./', '', strtolower($h)) : null;
        };

        $now   = Carbon::now();
        $seen  = [];   // dedupe en memoria por url+authority
        $batch = [];
        $rows  = 0; $ins = 0; $skip = 0;

        while (($row = fgetcsv($fh, 0, $delimiter)) !== false) {
            $rows++;

            // Campos posibles del CSV (tolerantes)
            $agency  = $R($row,$idx,'agency');
            $nameCol = $R($row,$idx,'name');           // puede no existir o venir vacío
            $titleCol= $R($row,$idx,'title');          // puede existir
            $region  = $R($row,$idx,'region');         // tipo US-CA, EU-AT, US-FED, CA-FED, etc.
            $juris   = $R($row,$idx,'jurisdiction');   // opcional
            $lang    = $normLang($R($row,$idx,'language'));
            $notes   = $R($row,$idx,'notes');

            $rssUrl  = $R($row,$idx,'rss_feed_url');
            $urlRaw  = $R($row,$idx,'url');

            // source_type: si hay rss_feed_url => rss; si no => web (por defecto)
            $sourceTypeRaw = $R($row,$idx,'source_type');
            $sourceType = $sourceTypeRaw ? strtolower(trim($sourceTypeRaw)) : ( $rssUrl ? 'rss' : 'web' );

            // URL final
            $url = null;
            if ($sourceType === 'rss' && $rssUrl) {
                $url = trim((string)$rssUrl);
            } elseif ($urlRaw) {
                $url = trim((string)$urlRaw);
            }
            if (!$url) { $skip++; continue; }

            // Nombre visible obligatorio (NOT NULL en la BD)
            $displayName = null;
            foreach (['name','title','source_name','source'] as $cand) {
                $val = $R($row,$idx,$cand);
                if ($val !== null && trim($val) !== '') { $displayName = trim($val); break; }
            }
            if (!$displayName && $agency) $displayName = trim((string)$agency);
            if (!$displayName) $displayName = $hostFrom($url) ?: 'Fuente sin nombre';

            // Dedupe por url+authority (en memoria)
            $key = strtolower($url.'|'.(string)$agency);
            if (isset($seen[$key])) { $skip++; continue; }
            $seen[$key] = true;

            // País y estado
            [$cc, $state] = $parseRegion($region);
            if (!$cc) $cc = $detectCountryByAgency($agency);

            // country_id (si existe el país en tu tabla; si no, null)
            $countryId = null;
            if ($cc) {
                $countryId = DB::table('countries')->where('code',$cc)->value('id');
            }

            // Alcance
            $scope = $scopeLevel($cc, $state, $agency);

            // Programa por heurística usando nombre/título/agencia
            $program = $detectProgram($displayName) ?: $detectProgram($agency);

            // Tags opcionales desde columnas (si existen)
            $split = function($x){
                if (!$x) return [];
                $parts = preg_split('/[;,]\s*/', (string)$x);
                return array_values(array_filter(array_map('trim',$parts), fn($v)=>$v!==''));
            };
            $tags = [
                'include_keywords'    => $split($R($row,$idx,'include_keywords')),
                'exclude_keywords'    => $split($R($row,$idx,'exclude_keywords')),
                'allow_path_prefixes' => $split($R($row,$idx,'allow_path_prefixes')),
                'item_selector'       => (string)($R($row,$idx,'item_selector') ?? ''),
                'title_selector'      => (string)($R($row,$idx,'title_selector') ?? ''),
                'link_selector'       => (string)($R($row,$idx,'link_selector') ?? ''),
                'date_selector'       => (string)($R($row,$idx,'date_selector') ?? ''),
                'summary_selector'    => (string)($R($row,$idx,'summary_selector') ?? ''),
                'agency_raw'          => $agency,
                'jurisdiction_raw'    => $juris,
                'region_raw'          => $region,
            ];

            // Evitar duplicados ya existentes en BD por url+authority (rápido y claro)
            $exists = DB::table('regulatory_sources')
                ->where('url', $url)
                ->where('authority', $agency)
                ->exists();
            if ($exists) { $skip++; continue; }

            // Preparar inserción
            $batch[] = [
                'country_id'      => $countryId,
                'region'          => $region ?: null,
                'authority'       => $agency ?: null,
                'program'         => $program,
                'source_type'     => $sourceType ?: null,
                'title'           => $displayName,   // visible
                'name'            => $displayName,   // NOT NULL en tu tabla
                'summary'         => $notes ?: null,
                'url'             => $url,
                'language'        => $lang,
                'scope_level'     => $scope,
                'state_code'      => $state,
                'last_checked_at' => null,
                'tags'            => json_encode($tags, JSON_UNESCAPED_UNICODE),
                'is_active'       => true,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];

            // Insertar por lotes
            if (count($batch) >= 500) {
                DB::table('regulatory_sources')->insert($batch);
                $ins += count($batch);
                $batch = [];
            }
        }
        fclose($fh);

        if (!empty($batch)) {
            DB::table('regulatory_sources')->insert($batch);
            $ins += count($batch);
        }

        $this->command?->info("Regulatory sources importadas. Filas leídas: {$rows} | Insertadas: {$ins} | Omitidas: {$skip}");
    }
}
