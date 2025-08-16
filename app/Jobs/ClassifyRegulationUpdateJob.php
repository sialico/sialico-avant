<?php

namespace App\Jobs;

use App\Models\RegulationUpdate;
use App\Models\RegulatorySource;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ClassifyRegulationUpdateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $updateId) {}

    public function handle(): void
    {
        $u = RegulationUpdate::find($this->updateId);
        if (!$u) return;

        $src = $u->regulatory_source_id ? RegulatorySource::find($u->regulatory_source_id) : null;
        $region = $src?->region ?: null;

        $hay = mb_strtolower(trim(($u->title ?? '').' '.($u->summary ?? '').' '.($u->url ?? '').' '.($u->authority ?? '')));

        $category = $this->classifyCategory($hay);
        $product = $this->classifyProduct($hay);
        $additives = $this->extractAdditives($hay);
        $hazard = $this->classifyHazard($hay);
        $jur = $region ?: null;

        $u->category = $category ?: null;
        $u->product_type = $product ?: null;
        $u->additive_tags = $additives ? json_encode(array_values(array_unique($additives))) : null;
        $u->hazard = $hazard ?: null;
        $u->jurisdiction_code = $jur;
        $u->save();
    }

    private function any(string $hay, array $needles): bool
    {
        foreach ($needles as $n) {
            if ($n !== '' && str_contains($hay, mb_strtolower($n))) return true;
        }
        return false;
    }

    private function classifyCategory(string $hay): ?string
    {
        if ($this->any($hay, ['recall','market withdrawal','retirada','alerta','allergy alert','safety alert'])) return 'recall';
        if ($this->any($hay, ['outbreak','brote'])) return 'outbreak';
        if ($this->any($hay, ['final rule','proposed rule','regulation','regulatory','reglamento','norma'])) return 'regulation';
        if ($this->any($hay, ['guidance','draft guidance','orientación','guía'])) return 'guidance';
        if ($this->any($hay, ['press release','news release','announcement','comunicado'])) return 'market';
        return 'other';
    }

    private function classifyProduct(string $hay): ?string
    {
        $map = [
            'dairy' => ['dairy','milk','cheese','yogurt','lácteos','leche','queso','yogur'],
            'beverages' => ['beverage','drink','juice','bebida','zumo','jugo'],
            'seafood' => ['seafood','fish','shellfish','mariscos','pescado','molusco','crustacean','crustáceo'],
            'meat' => ['meat','beef','pork','carne','res','cerdo'],
            'poultry' => ['poultry','chicken','turkey','aves','pollo','pavo'],
            'egg' => ['egg','huevo','huevos'],
            'produce' => ['produce','fruit','vegetable','fruta','verdura','vegetal'],
            'bakery' => ['bakery','bread','pan','bollería','pastelería'],
            'confectionery' => ['candy','confectionery','dulce','caramelo','chocolate'],
            'supplements' => ['dietary supplement','supplement','suplemento','suplementos','nutracéutico'],
            'additives' => ['color additive','colorant','colorante','aditivo','additive','edulcorante','sweetener','conservant','preservative'],
        ];
        foreach ($map as $type => $words) {
            if ($this->any($hay, $words)) return $type;
        }
        return null;
    }

    private function extractAdditives(string $hay): array
    {
        $list = [
            'red 40','fd&c red no. 40','fdc red no. 40','allura red ac','e129',
            'red 3','fd&c red no. 3','erythrosine','e127',
            'yellow 5','tartrazine','e102',
            'yellow 6','sunset yellow','e110',
            'blue 1','brilliant blue','e133',
            'blue 2','indigotine','e132',
            'green 3','fast green','e143',
            'titanium dioxide','e171',
            'caramel color','caramel colouring','e150',
            'genipin','gardenia blue',
            'soy leghemoglobin',
            'aspartame','e951',
            'sucralose','e955',
            'acesulfame k','acesulfame potassium','e950',
            'saccharin','e954',
            'benzoate','sodium benzoate','e211',
            'sorbate','potassium sorbate','e202',
            'nitrite','sodium nitrite','e250',
            'bht','e321',
            'bha','e320',
            'msg','monosodium glutamate','e621',
        ];
        $found = [];
        foreach ($list as $k) {
            if (str_contains($hay, $k)) $found[] = $k;
        }
        if ($this->any($hay, ['color additive','colorant','colorante'])) $found[] = 'color additive';
        return $found;
    }

    private function classifyHazard(string $hay): ?string
    {
        $haz = [];
        if ($this->any($hay, ['listeria'])) $haz[] = 'listeria';
        if ($this->any($hay, ['salmonella'])) $haz[] = 'salmonella';
        if ($this->any($hay, ['e. coli','ecoli','escherichia coli'])) $haz[] = 'ecoli';
        if ($this->any($hay, ['campylobacter'])) $haz[] = 'campylobacter';
        if ($this->any($hay, ['norovirus'])) $haz[] = 'norovirus';
        if ($this->any($hay, ['cronobacter'])) $haz[] = 'cronobacter';
        if ($this->any($hay, ['vibrio'])) $haz[] = 'vibrio';
        if ($this->any($hay, ['allergen','undeclared','alérgeno','no declarado'])) $haz[] = 'allergen';
        return $haz ? implode(',', array_unique($haz)) : null;
    }
}
