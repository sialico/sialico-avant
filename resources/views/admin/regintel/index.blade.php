<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>RegIntel — Actualizaciones</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-900">
<div class="max-w-7xl mx-auto px-4 py-8">
    <div class="mb-6">
        <h1 class="text-3xl font-semibold">RegIntel — Actualizaciones</h1>
        <p class="text-sm text-slate-500 mt-1">Filtra por texto, agencia, país/región, tipo, producto, aditivos y fechas.</p>
    </div>

    <form id="filtersForm" method="GET" action="{{ route('admin.regintel.index') }}" class="bg-white border rounded-xl p-4 mb-6 grid grid-cols-1 md:grid-cols-6 gap-4">
        <div class="md:col-span-2">
            <label class="block text-xs font-medium text-slate-600 mb-1">Buscar texto</label>
            <input type="text" name="q" value="{{ $filters['q'] }}" placeholder="Título, resumen, URL" class="w-full border rounded-lg px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Tipo</label>
            <select name="type" class="w-full border rounded-lg px-3 py-2">
                <option value="">Todos</option>
                @foreach($options['types'] as $t)
                    <option value="{{ $t }}" @selected($filters['type']===$t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Producto</label>
            <select name="product" class="w-full border rounded-lg px-3 py-2">
                <option value="">Todos</option>
                @foreach($options['products'] as $p)
                    <option value="{{ $p }}" @selected($filters['product']===$p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Aditivo/Colorante</label>
            <input type="text" name="additive" value="{{ $filters['additive'] }}" placeholder="p.ej. red 40, E160a" class="w-full border rounded-lg px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Agencia</label>
            <select name="agency" class="w-full border rounded-lg px-3 py-2">
                <option value="">Todas</option>
                @foreach($options['agencies'] as $a)
                    <option value="{{ $a }}" @selected($filters['agency']===$a)>{{ $a }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">País / Región</label>
            <select name="geo" class="w-full border rounded-lg px-3 py-2">
                <option value="">Todos</option>
                @foreach($options['geos'] as $val => $label)
                    <option value="{{ $val }}" @selected($filters['geo']===$val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Desde</label>
            <input type="text" inputmode="numeric" name="date_from" id="date_from" value="{{ $filters['date_from'] }}" placeholder="dd/mm/aaaa" class="w-full border rounded-lg px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Hasta</label>
            <input type="text" inputmode="numeric" name="date_to" id="date_to" value="{{ $filters['date_to'] }}" placeholder="dd/mm/aaaa" class="w-full border rounded-lg px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Estatus</label>
            <select name="status" class="w-full border rounded-lg px-3 py-2">
                <option value="">Todos</option>
                @foreach($options['statuses'] as $s)
                    <option value="{{ $s }}" @selected($filters['status']===$s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Mostrar</label>
            <select name="per_page" class="w-full border rounded-lg px-3 py-2">
                @foreach($options['per_pages'] as $pp)
                    <option value="{{ $pp }}" @selected((int)$filters['per_page']===$pp)>{{ $pp }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Idioma</label>
            <select name="lang" class="w-full border rounded-lg px-3 py-2">
                <option value="es" @selected($filters['lang']==='es')>Español</option>
                <option value="original" @selected($filters['lang']==='original')>Original</option>
            </select>
        </div>
        <div class="flex items-center gap-2">
            <input id="only_additives" type="checkbox" name="only_additives" value="1" @checked($filters['only_additives']) class="rounded border-slate-300">
            <label for="only_additives" class="text-sm">Solo entradas con aditivos</label>
        </div>
        <div class="md:col-span-2 flex items-end gap-2">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white">Buscar</button>
            <a href="{{ route('admin.regintel.index') }}" class="px-4 py-2 rounded-lg border">Limpiar</a>
        </div>
    </form>

    <div class="bg-white border rounded-xl overflow-hidden">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="px-3 py-2 text-left w-16">ID</th>
                    <th class="px-3 py-2 text-left">Autoridad</th>
                    <th class="px-3 py-2 text-left w-28">Tipo</th>
                    <th class="px-3 py-2 text-left w-28">Producto</th>
                    <th class="px-3 py-2 text-left w-28">Fecha</th>
                    <th class="px-3 py-2 text-left">Título</th>
                    <th class="px-3 py-2 text-left w-20">URL</th>
                    <th class="px-3 py-2 text-left w-32">Aditivos</th>
                    <th class="px-3 py-2 text-left w-40">País / Región</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach($updates as $u)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2">{{ $u->id }}</td>
                        <td class="px-3 py-2">{{ $u->authority ?? $u->src_authority }}</td>
                        <td class="px-3 py-2">
                            @if($u->regulation_type)
                                <span class="px-2 py-1 rounded-full bg-slate-100 border">{{ $u->regulation_type }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @if($u->product_category)
                                <span class="px-2 py-1 rounded-full bg-slate-100 border">{{ $u->product_category }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @if($u->published_at)
                                {{ \Carbon\Carbon::parse($u->published_at)->format('d/m/Y') }}
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <a href="{{ $u->url }}" target="_blank" class="text-blue-700 hover:underline">{{ \Illuminate\Support\Str::limit($u->title, 120) }}</a>
                        </td>
                        <td class="px-3 py-2"><a href="{{ $u->url }}" target="_blank" class="text-blue-600 hover:underline">Abrir</a></td>
                        <td class="px-3 py-2">
                            @php
                                $adds = is_array($u->additives) ? $u->additives : (json_decode($u->additives ?? '[]', true) ?: []);
                            @endphp
                            @if(!empty($adds))
                                <div class="flex flex-wrap gap-1">
                                    @foreach($adds as $ad)
                                        <span class="px-2 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700">{{ $ad }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            @php
                                $cid = $u->country_id ?: $u->src_country_id;
                                $cname = $cid ? (config('countries.list')[$cid] ?? null) : null;
                                $rname = $u->region ? (config('regions')[$u->region] ?? null) : null;
                            @endphp
                            {{ $cname ?? $rname ?? '' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="px-3 py-3">
            {{ $updates->withQueryString()->links() }}
        </div>
    </div>
</div>

<script>
function toIso(val){
    if(!val) return '';
    const t = val.trim();
    const m = t.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
    if(m) return `${m[3]}-${m[2]}-${m[1]}`;
    return t;
}
document.getElementById('filtersForm').addEventListener('submit', function(ev){
    const df = document.getElementById('date_from');
    const dt = document.getElementById('date_to');
    if(df) df.value = toIso(df.value);
    if(dt) dt.value = toIso(dt.value);
});
</script>
</body>
</html>
