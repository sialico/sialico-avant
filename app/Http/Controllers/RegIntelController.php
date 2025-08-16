<?php

namespace App\Http\Controllers;

use App\Models\RegulationUpdate;
use App\Models\RegulatorySource;
use Illuminate\Http\Request;
use Carbon\Carbon;

class RegIntelController extends Controller
{
    public function index(Request $request)
    {
        $defaults = [
            'q' => '',
            'agency' => '',
            'geo' => '',
            'type' => '',
            'product' => '',
            'additive' => '',
            'only_additives' => false,
            'date_from' => '',
            'date_to' => '',
            'per_page' => 50,
            'status' => '',
            'lang' => 'es',
        ];
        $filters = array_merge($defaults, $request->only(array_keys($defaults)));
        $filters['only_additives'] = (bool)$request->boolean('only_additives');

        $allowedPer = [25,50,100,200];
        $filters['per_page'] = in_array((int)$filters['per_page'], $allowedPer, true) ? (int)$filters['per_page'] : 50;

        $q = RegulationUpdate::from('regulation_updates as ru')
            ->leftJoin('regulatory_sources as rs','rs.id','=','ru.regulatory_source_id')
            ->where('rs.is_active',1);

        if ($filters['q'] !== '') {
            $needle = mb_strtolower($filters['q']);
            $q->where(function($qq) use ($needle){
                $qq->whereRaw('lower(ru.title) like ?', ['%'.$needle.'%'])
                   ->orWhereRaw('lower(ru.summary) like ?', ['%'.$needle.'%'])
                   ->orWhereRaw('lower(ru.url) like ?', ['%'.$needle.'%']);
            });
        }

        if ($filters['agency'] !== '') {
            $q->where('rs.authority',$filters['agency']);
        }

        if ($filters['geo'] !== '') {
            if (str_starts_with($filters['geo'],'c:')) {
                $cid = (int)substr($filters['geo'],2);
                $q->whereRaw('coalesce(ru.country_id, rs.country_id) = ?', [$cid]);
            } elseif (str_starts_with($filters['geo'],'r:')) {
                $rc = substr($filters['geo'],2);
                $q->where('rs.region',$rc);
            }
        }

        if ($filters['type'] !== '') {
            $q->where('ru.regulation_type',$filters['type']);
        }
        if ($filters['product'] !== '') {
            $q->where('ru.product_category',$filters['product']);
        }
        if ($filters['additive'] !== '') {
            $needle = mb_strtolower($filters['additive']);
            $q->where(function($qq) use ($needle){
                $qq->whereRaw('lower(ru.title) like ?', ['%'.$needle.'%'])
                   ->orWhereRaw('lower(ru.summary) like ?', ['%'.$needle.'%'])
                   ->orWhereRaw('lower(ru.url) like ?', ['%'.$needle.'%'])
                   ->orWhereRaw('lower(coalesce(ru.additives,"")) like ?', ['%'.$needle.'%']);
            });
        }
        if ($filters['only_additives']) {
            $q->whereNotNull('ru.additives')->where('ru.additives','!=','[]');
        }
        if ($filters['status'] !== '') {
            $q->where('ru.status',$filters['status']);
        }

        $from = $this->normalizeDate($filters['date_from']);
        $to   = $this->normalizeDate($filters['date_to'], true);
        if ($from) $q->where('ru.published_at','>=',$from->toDateTimeString());
        if ($to)   $q->where('ru.published_at','<=',$to->toDateTimeString());

        $q->select('ru.*','rs.region as region','rs.authority as src_authority','rs.country_id as src_country_id')
          ->orderByDesc('ru.published_at')->orderByDesc('ru.id');

        $updates = $q->paginate($filters['per_page'])->appends($filters);

        $agencies = RegulatorySource::where('is_active',1)->orderBy('authority')->pluck('authority')->filter()->values()->all();

        $countries = collect(config('countries.list', []));
        $regions   = collect(config('regions', []));

        $geoOptions = [];
        foreach ($countries as $id => $name) {
            $geoOptions['c:'.$id] = $name;
        }
        foreach ($regions as $code => $name) {
            $geoOptions['r:'.$code] = $name;
        }

        $types = ['recall','outbreak','labeling','guidance','mrl','enforcement','advisory','update'];
        $products = ['dairy','seafood','meat','produce','beverage','bakery','confectionery','supplement','egg','grain'];

        $statuses = RegulationUpdate::from('regulation_updates as ru')
            ->leftJoin('regulatory_sources as rs','rs.id','=','ru.regulatory_source_id')
            ->where('rs.is_active',1)
            ->distinct()
            ->pluck('ru.status')
            ->filter()
            ->values()
            ->all();

        $options = [
            'agencies' => $agencies,
            'geos' => $geoOptions,
            'types' => $types,
            'products' => $products,
            'statuses' => $statuses,
            'per_pages' => $allowedPer,
        ];

        return view('admin.regintel.index', compact('updates','filters','options'));
    }

    protected function normalizeDate(?string $s, bool $endOfDay = false): ?Carbon
    {
        $t = trim((string)$s);
        if ($t === '') return null;
        if (preg_match('~^\d{2}/\d{2}/\d{4}$~', $t)) {
            [$d,$m,$y] = explode('/',$t);
            $c = Carbon::createFromFormat('Y-m-d', sprintf('%04d-%02d-%02d',(int)$y,(int)$m,(int)$d));
        } elseif (preg_match('~^\d{4}-\d{2}-\d{2}$~',$t)) {
            $c = Carbon::createFromFormat('Y-m-d',$t);
        } else {
            try { $c = Carbon::parse($t); } catch (\Throwable $e) { return null; }
        }
        if (!$c) return null;
        return $endOfDay ? $c->endOfDay() : $c->startOfDay();
    }
}
