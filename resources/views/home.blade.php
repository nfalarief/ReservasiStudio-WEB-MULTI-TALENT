@extends('layout')
@section('main')
<section class="hero relative rounded-[28px] text-ink overflow-hidden px-7 md:px-14 pt-12 md:pt-16 pb-24">
<div aria-hidden="true" class="vinyl"></div>
<svg class="glints" aria-hidden="true" viewBox="0 0 520 310" fill="white">
<defs><path id="shine" d="M0 -24 Q2 -2 19 0 Q2 2 0 24 Q-2 2 -19 0 Q-2 -2 0 -24"/></defs>
<use href="#shine" transform="translate(68 60)"/><use href="#shine" transform="translate(94 35) scale(.46)"/>
<use href="#shine" transform="translate(470 220) scale(1.4)"/><use href="#shine" transform="translate(495 184) scale(.55)"/>
</svg>
<div class="relative max-w-lg space-y-5">
<p class="eyebrow !text-pink-900 flex gap-2 items-center"><i data-lucide="audio-lines"></i> Reservasi studio musik</p>
<h1 class="text-[clamp(1.65rem,9vw,2.8rem)] lg:text-[62px] leading-[1.08] tracking-[-.055em]">Temukan ruang<br>untuk <span class="text-[#ad1255]">musikmu.</span></h1>
<p class="text-base text-[#50374f] max-w-sm leading-7">Cari studio, pilih jam latihan, dan pesan ruangan untuk sesi berikutnya.</p>
</div></section>
<form action="/#studio" class="relative bg-white shadow-xl shadow-pink-950/10 rounded-2xl p-4 grid grid-cols-2 md:grid-cols-[1fr_1fr_1fr_1fr_auto] items-end gap-3 mx-3 md:mx-7 -mt-13">
<label>Nama studio<input name="name" placeholder="Semua studio" value="{{request('name')}}"></label>
<label>Lokasi<input name="city" placeholder="Kota" value="{{request('city')}}"></label>
<label>Tarif maksimal / jam<input name="price" type="number" min="0" placeholder="Rp" value="{{request('price')}}"></label>
<label>Fasilitas atau alat<input name="facility" placeholder="Mis. drum" value="{{request('facility')}}"></label>
<button class="btn col-span-2 md:col-span-1"><i data-lucide="search"></i>Cari studio</button></form>
<section id="studio" class="pt-10"><div class="row justify-between mb-5"><h2 class="text-2xl">Jelajahi studio</h2><a href="/" class="text-brand font-bold">{{request()->hasAny(['name','city','price','facility'])?'Hapus filter':$studios->count().' studio'}}</a></div>
<div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
@forelse($studios as $t)
<a href="/studio/{{$t->id}}" class="rounded-2xl overflow-hidden bg-white border border-slate-200 hover:shadow-lg transition">
@include('art')
<div class="p-5 space-y-3"><div class="row justify-between"><h2>{{$t->name}}</h2><i data-lucide="arrow-up-right"></i></div>
<p class="row text-slate-500"><i data-lucide="map-pin"></i>{{$t->city}} · {{$t->rooms->count()}} ruangan</p>
<div class="flex gap-2 flex-wrap">@foreach($t->facilities->take(3) as $f)<span class="tag">{{$f->name}}</span>@endforeach</div>
<p class="border-t border-slate-100 pt-4">@if($t->rooms_min_price)Mulai <b class="text-brand text-lg">Rp{{number_format($t->rooms_min_price,0,',','.')}}</b> / jam @else Belum ada ruangan @endif</p></div></a>
@empty<p>Studio tidak ditemukan. Coba ubah filter pencarian.</p>@endforelse
</div></section>
@endsection
