<?php

namespace App\Jobs;

use App\Models\RegulatorySource;
use App\Models\RegulationUpdate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Symfony\Component\DomCrawler\Crawler;

class FetchRegulatorySourceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $sourceId) {}

    public function handle(): void
    {
        $src = RegulatorySource::find($this->sourceId);
        if (!$src || !$src->url) return;

        $tags = $this->srcTags($src);
        $sourceType = strtolower((string)($src->source_type ?? ''));

        try {
            if ($sourceType === 'rss') {
                $resp = Http::timeout(30)->get($src->url);
                if (!$resp->ok()) return;
                $this->parseRss($src, $resp->body());
                return;
            }

            $maxPages = (int)($tags['max_pages'] ?? 1);
            $startPage = (int)($tags['start_page'] ?? 0);
            $paginateUrl = $tags['paginate_url'] ?? null;

            if ($paginateUrl) {
                for ($p = $startPage; $p < $startPage + $maxPages; $p++) {
                    $url = str_replace('{page}', (string)$p, $paginateUrl);
                    $resp = Http::timeout(30)->get($url);
                    if (!$resp->ok()) break;
                    $body = $resp->body();
                    if ($this->looksLikeRss($body)) {
                        $this->parseRss($src, $body);
                    } else {
                        $this->parseHtml($src, $body, $tags);
                    }
                }
            } else {
                $resp = Http::timeout(30)->get($src->url);
                if (!$resp->ok()) return;
                $body = $resp->body();
                if ($this->looksLikeRss($body)) {
                    $this->parseRss($src, $body);
                } else {
                    $this->parseHtml($src, $body, $tags);
                }
            }
        } catch (\Throwable $e) {
            Log::error('FetchRegulatorySourceJob error', ['source_id'=>$this->sourceId, 'e'=>$e->getMessage()]);
        }
    }

    private function srcTags(RegulatorySource $src): array
    {
        $t = $src->tags;
        if (is_array($t)) return $t;
        if (is_string($t)) {
            $dec = json_decode($t, true);
            return is_array($dec) ? $dec : [];
        }
        return [];
    }

    private function looksLikeRss(string $body): bool
    {
        $l = strtolower($body);
        return str_contains($l, '<rss') || str_contains($l, '<feed');
    }

    private function parseRss(RegulatorySource $src, string $xml): void
    {
        $rss = @simplexml_load_string($xml);
        if (!$rss) return;
        $items = [];
        if (isset($rss->channel->item)) $items = $rss->channel->item;
        elseif (isset($rss->entry)) $items = $rss->entry;

        foreach ($items as $it) {
            $title = (string)($it->title ?? '');
            $link = '';
            if (isset($it->link)) {
                if (is_string($it->link)) {
                    $link = (string)$it->link;
                } else {
                    $attrs = $it->link->attributes();
                    if (isset($attrs['href'])) $link = (string)$attrs['href'];
                }
            }
            if (!$link && isset($it->guid)) $link = (string)$it->guid;
            $desc  = (string)($it->description ?? $it->summary ?? '');
            $pub   = (string)($it->pubDate ?? $it->updated ?? $it->published ?? '');
            $publishedAt = $this->parseDate($pub, $link);
            if ($this->shouldKeep($src, $title, $desc, $link)) {
                $this->storeUpdate($src, $title, $desc, $link, $publishedAt);
            }
        }
    }

    private function parseHtml(RegulatorySource $src, string $html, array $tags): void
    {
        $crawler = new Crawler($html);
        $itemSel = $tags['item_selector'] ?? 'article, li, .post';
        $titleSel= $tags['title_selector'] ?? 'a, h2, h3';
        $linkSel = $tags['link_selector'] ?? 'a';
        $dateSel = $tags['date_selector'] ?? '';
        $sumSel  = $tags['summary_selector'] ?? '';
        $allowPrefixes = $tags['allow_path_prefixes'] ?? [];

        $crawler->filter($itemSel)->each(function(Crawler $node) use ($src,$titleSel,$linkSel,$dateSel,$sumSel,$allowPrefixes){
            $titleNode = $node->filter($titleSel)->first();
            $title = $titleNode->count()? trim($titleNode->text()) : null;

            $linkNode = $node->filter($linkSel)->first();
            $href = $linkNode->count()? trim((string)$linkNode->attr('href')) : null;
            $href = $this->absoluteUrl($src->url, $href);

            $summary = $sumSel && $node->filter($sumSel)->count()? trim($node->filter($sumSel)->first()->text()) : null;

            $dateTxtNode = $dateSel ? $node->filter($dateSel)->first() : null;
            $dateTxt = ($dateTxtNode && $dateTxtNode->count()) ? trim($dateTxtNode->text()) : null;
            $publishedAt = $this->parseDate($dateTxt, $href);

            if ($href && $allowPrefixes && !$this->pathAllowed($href, $allowPrefixes)) return;

            if ($title && $href && $this->shouldKeep($src, $title, $summary, $href)) {
                $this->storeUpdate($src, $title, $summary, $href, $publishedAt);
            }
        });
    }

    private function absoluteUrl(string $base, ?string $href): ?string
    {
        if (!$href) return null;
        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) return $href;
        if (str_starts_with($href, '//')) {
            $b = parse_url($base);
            return ($b['scheme'] ?? 'https') . ':' . $href;
        }
        if (str_starts_with($href, '/')) {
            $b = parse_url($base);
            return ($b['scheme'] ?? 'https') . '://' . ($b['host'] ?? '') . $href;
        }
        return $href;
    }

    private function pathAllowed(string $url, array $prefixes): bool
    {
        $u = mb_strtolower($url);
        foreach ($prefixes as $p) {
            if (str_contains($u, mb_strtolower($p))) return true;
        }
        return empty($prefixes);
    }

    private function parseDate(?string $textDate, ?string $url): ?string
    {
        $t = trim((string)$textDate);
        if ($t !== '' && ($ts = strtotime($t)) !== false) {
            return date('Y-m-d H:i:s', $ts);
        }
        $u = (string)$url;
        $m = [];
        if (preg_match('~/(20\d{2})/([01]?\d)/([0-3]?\d)/~', $u, $m)) {
            $y = (int)$m[1]; $mo = (int)$m[2]; $d = (int)$m[3];
            return sprintf('%04d-%02d-%02d 00:00:00', $y, $mo, $d);
        }
        if (preg_match('~(20\d{2})-([01]?\d)-([0-3]?\d)~', $u, $m)) {
            $y = (int)$m[1]; $mo = (int)$m[2]; $d = (int)$m[3];
            return sprintf('%04d-%02d-%02d 00:00:00', $y, $mo, $d);
        }
        if (preg_match('~/(20\d{2})/([01]?\d)/~', $u, $m)) {
            $y = (int)$m[1]; $mo = (int)$m[2];
            return sprintf('%04d-%02d-01 00:00:00', $y, $mo);
        }
        return null;
    }

    private function shouldKeep(RegulatorySource $src, ?string $title, ?string $summary, ?string $url): bool
    {
        $title = (string)$title;
        $summary = (string)$summary;
        $url = (string)$url;
        $hay = mb_strtolower($title.' '.$summary.' '.$url);

        $drugExcl = [
            'opioid','opioids','precheck program','pain medication',' new drug ',' drug approval ',
            'cder ','cber ','cdrh ','oncology','chemotherapy','biologic','biologics','vaccine','vaccines',
            'prescription','rx-only','human drug','animal drug','medical device','devices'
        ];
        foreach ($drugExcl as $bad) {
            if (str_contains($hay, $bad)) return false;
        }

        $tags = $this->detectTopicTags($title, $summary, $url);
        foreach ($tags as $tg) {
            if (str_starts_with($tg, 'additive:') || $tg === 'colorant' || $tg === 'food') return true;
        }

        if ($this->isFoodDomainOrPath($url)) return true;

        $incl = [
            'food','foods','foodborne','recall','allergen','outbreak','contamination','nutrition','label',
            'fsma','haccp','fsvp','gras','additive','color additive','dye','colorant','ingredient',
            'seafood','fish','shellfish','meat','poultry','egg','dairy','milk','cheese','yogurt',
            'produce','fruits','vegetables','juice','listeria','salmonella','e. coli','campylobacter','norovirus',
            'pesticide','pesticides','tolerance','mrl','residue','supplement','dietary supplement'
        ];
        $inc = false;
        foreach ($incl as $g) {
            if (str_contains($hay, $g)) { $inc = true; break; }
        }
        if ($inc) return true;

        if (str_contains($url, 'hhs.gov/about/news')) {
            if ((str_contains($hay,'fda') || str_contains($hay,'food and drug administration')) &&
                (str_contains($hay,'food') || str_contains($hay,'nutrition') || str_contains($hay,'supplement') || str_contains($hay,'color') || str_contains($hay,'additive') || str_contains($hay,'recall') || str_contains($hay,'outbreak'))) {
                return true;
            }
        }

        return false;
    }

    private function storeUpdate(RegulatorySource $src, ?string $title, ?string $summary, ?string $url, ?string $publishedAt): void
    {
        if (!$title || !$url) return;

        $hash = hash('sha256', strtolower($title.'|'.$url));
        $tags = $this->detectTopicTags($title, $summary, $url);
        $topicTags = !empty($tags) ? json_encode(array_values(array_unique($tags))) : null;

        $upd = RegulationUpdate::firstOrNew([
            'regulatory_source_id' => $src->id,
            'hash' => $hash,
        ]);

        $preserveStatus = $upd->exists ? $upd->status : 'new';

        $upd->regulatory_source_id = $src->id;
        $upd->country_id = $src->country_id;
        $upd->authority = $src->authority;
        $upd->title = $title;
        $upd->summary = $summary;
        $upd->url = $url;
        $upd->language = $src->language;
        $upd->published_at = $publishedAt;
        $upd->status = $preserveStatus ?: 'new';
        $upd->topic_tags = $topicTags;
        $upd->save();
    }

    private function detectTopicTags(?string $title, ?string $summary, ?string $url): array
    {
        $tags = [];
        $hay = mb_strtolower(trim(($title ?? '').' '.($summary ?? '').' '.($url ?? '')));

        $map = [
            'red 40' => ['red 40','red no. 40','fd&c red no. 40','fd&c red 40','allura red','e129'],
            'red 3' => ['red 3','red no. 3','fd&c red no. 3','fd&c red 3','erythrosine','e127'],
            'blue 1' => ['blue 1','fd&c blue no. 1','brilliant blue','e133'],
            'blue 2' => ['blue 2','fd&c blue no. 2','indigotine','e132'],
            'yellow 5' => ['yellow 5','fd&c yellow no. 5','tartrazine','e102'],
            'yellow 6' => ['yellow 6','fd&c yellow no. 6','sunset yellow','e110'],
            'green 3' => ['green 3','fd&c green no. 3','fast green','e143'],
            'caramel' => ['caramel color','caramel colouring','caramelo','e150'],
            'titanium dioxide' => ['titanium dioxide','e171'],
            'genipin' => ['genipin','gardenia blue'],
            'leghemoglobin' => ['leghemoglobin','soy leghemoglobin'],
            'color additive' => ['color additive','colour additive','colorant','dye'],
        ];

        $hitAdditive = false;
        foreach ($map as $key => $syns) {
            foreach ($syns as $s) {
                if (str_contains($hay, $s)) {
                    $tags[] = 'additive:'.$key;
                    $hitAdditive = true;
                    break;
                }
            }
        }

        if ($hitAdditive) $tags[] = 'colorant';

        $foodHints = ['food','recall','outbreak','allergen','nutrition','label','fsma','haccp','fsvp','gras','supplement','dietary supplement','ingredient','contamination'];
        foreach ($foodHints as $f) {
            if (str_contains($hay, $f)) { $tags[] = 'food'; break; }
        }

        $host = parse_url((string)$url, PHP_URL_HOST) ?: '';
        if ($host) $tags[] = 'host:'.$host;

        return $tags;
    }

    private function isFoodDomainOrPath(?string $url): bool
    {
        if (!$url) return false;
        $allowPaths = [
            'fda.gov/food/','fda.gov/food-','fda.gov/safety/recalls','fsis.usda.gov',
            'cdc.gov/food','inspection.canada.ca','/food-','/foods/','recalls-rappels.canada.ca',
            'efsa.europa.eu/en/news','food.ec.europa.eu','fisheries.noaa.gov/tags/seafood'
        ];
        $u = mb_strtolower($url);
        foreach ($allowPaths as $p) {
            if (str_contains($u, $p)) return true;
        }
        return false;
    }
}
