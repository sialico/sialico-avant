<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title','Sialico RegIntel')</title>
<style>
:root{--bg:#0b1220;--card:#111b2d;--muted:#8aa0c8;--text:#e9eefb;--accent:#3b82f6;--accent-2:#22c55e;--danger:#ef4444;--border:#22304b}
*{box-sizing:border-box}
html,body{margin:0;padding:0;background:#0b1220;color:#e9eefb;font:14px/1.4 system-ui,-apple-system,Segoe UI,Roboto,Inter,Helvetica,Arial}
.container{max-width:1200px;margin:0 auto;padding:24px}
.h1{font-size:28px;font-weight:800;margin:8px 0 18px}
.card{background:var(--card);border:1px solid var(--border);border-radius:14px;padding:18px}
.grid{display:grid;gap:12px}
.grid-6{grid-template-columns:repeat(6,1fr)}
.grid-5{grid-template-columns:repeat(5,1fr)}
.grid-4{grid-template-columns:repeat(4,1fr)}
.grid-3{grid-template-columns:repeat(3,1fr)}
.grid-2{grid-template-columns:repeat(2,1fr)}
@media(max-width:1100px){.grid-6,.grid-5{grid-template-columns:repeat(3,1fr)}}
@media(max-width:780px){.grid-6,.grid-5,.grid-4{grid-template-columns:repeat(2,1fr)}}
@media(max-width:520px){.grid-6,.grid-5,.grid-4,.grid-3{grid-template-columns:1fr}}
.label{font-size:12px;color:var(--muted);margin-bottom:6px}
.input,select{width:100%;background:#0e1627;border:1px solid var(--border);border-radius:10px;padding:10px 12px;color:var(--text);outline:none}
.input::placeholder{color:#6f84ad}
.btn{appearance:none;border:0;padding:10px 14px;border-radius:10px;font-weight:700;cursor:pointer}
.btn-primary{background:var(--accent);color:white}
.btn-secondary{background:#1f2a44;color:#e9eefb;border:1px solid var(--border)}
.btn-danger{background:var(--danger);color:#fff}
.btn:disabled{opacity:.6;cursor:not-allowed}
.row{display:flex;gap:10px;flex-wrap:wrap}
.table{width:100%;border-collapse:separate;border-spacing:0 8px}
.th,.td{font-size:13px;text-align:left;padding:12px 12px}
.tr{background:#0e1729;border:1px solid var(--border);border-radius:10px}
.tr .td:first-child{border-top-left-radius:10px;border-bottom-left-radius:10px}
.tr .td:last-child{border-top-right-radius:10px;border-bottom-right-radius:10px}
.badge{display:inline-flex;align-items:center;gap:6px;background:#152138;border:1px solid var(--border);color:#c8d6f4;padding:4px 8px;border-radius:999px;font-size:12px}
.badge.green{border-color:#224a37;background:#0f2a1f;color:#b8f3d2}
.badge.gray{border-color:#33445f}
.kpi{display:flex;gap:10px;align-items:center}
.kpi .n{font-size:18px;font-weight:800}
.link{color:#9cc3ff;text-decoration:none}
.link:hover{text-decoration:underline}
.sep{height:1px;background:var(--border);margin:14px 0}
.small{font-size:12px;color:#9bb0d6}
.header{display:flex;align-items:center;justify-content:space-between;margin-bottom:12px}
.brand{font-weight:800;letter-spacing:.3px}
</style>
@yield('head')
</head>
<body>
<div class="container">
    <div class="header">
        <div class="brand">Sialico RegIntel</div>
        <div class="small">@yield('header_right')</div>
    </div>
    @yield('content')
</div>
@yield('scripts')
</body>
</html>
