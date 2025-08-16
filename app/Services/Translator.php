<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class Translator
{
    protected ?string $key;
    protected string $base;

    public function __construct()
    {
        $this->key = env('DEEPL_API_KEY');
        $this->base = rtrim(env('DEEPL_API_BASE', 'https://api-free.deepl.com'), '/');
    }

    public function translateCollection($items, string $lang)
    {
        if (!$items) return collect();
        $target = $this->normalize($lang);
        if (!$target || !$this->key) return collect($items);
        $out = collect();
        foreach (collect($items) as $it) {
            $it->title = $this->translateText((string)$it->title, $target);
            $it->summary = $this->translateText((string)$it->summary, $target);
            $out->push($it);
        }
        return $out;
    }

    public function translateText(?string $text, string $target): string
    {
        $t = trim((string)$text);
        if ($t === '' || !$this->key) return $t;
        try {
            $r = Http::asForm()->timeout(20)->post($this->base.'/v2/translate', [
                'auth_key' => $this->key,
                'text' => $t,
                'target_lang' => $target,
                'preserve_formatting' => 1,
            ]);
            if ($r->ok()) {
                $j = $r->json();
                if (isset($j['translations'][0]['text'])) {
                    return (string)$j['translations'][0]['text'];
                }
            }
        } catch (\Throwable $e) {}
        return $t;
    }

    protected function normalize(string $lang): ?string
    {
        $l = strtolower($lang);
        if ($l === 'es' || str_starts_with($l, 'es')) return 'ES';
        if ($l === 'en' || str_starts_with($l, 'en')) return 'EN';
        return null;
    }
}
