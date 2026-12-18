<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>StudioSync · Reservasi studio musik</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body>
<header class="bg-white border-b border-slate-100"><div class="wrap flex items-center justify-between py-4">
<a href="/" class="flex items-center gap-2 font-extrabold text-lg sm:text-xl tracking-tight"><span class="bg-brand text-white p-2 rounded-xl"><i data-lucide="audio-lines"></i></span><span>Studio<span class="text-brand">Sync</span></span></a>
<nav class="flex items-center gap-1 sm:gap-3 text-xs sm:text-sm">
<a class="nav hidden md:flex" href="/#studio">Jelajahi studio</a>
@auth
<a href="/panel" class="soft">Dashboard</a>
<form method="post" action="/keluar">@csrf<button class="nav" title="Keluar" aria-label="Keluar"><i data-lucide="log-out"></i></button></form>
@else
<a href="/masuk" class="nav px-2">Masuk</a><a href="/daftar" class="btn">Daftar</a>
@endauth
</nav></div></header>
<main class="wrap py-7 md:py-10">
@if(session('ok'))<p role="status" class="mb-5 p-4 rounded-xl bg-emerald-100">{{session('ok')}}</p>@endif
@if($errors->any())<div role="alert" class="mb-5 p-4 rounded-xl bg-red-100">@foreach($errors->all() as $error)<p>{{$error}}</p>@endforeach</div>@endif
@yield('main')
</main>
</body></html>
