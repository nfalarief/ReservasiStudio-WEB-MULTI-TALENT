@extends('layout')
@section('main')
<div class="grid gap-6 lg:grid-cols-[1fr_2fr] items-start">
<aside class="box !p-0 overflow-hidden">
@include('art')
<div class="p-6 space-y-4"><h1>{{$t->name}}</h1>
<p class="row"><i data-lucide="map-pin"></i>{{$t->address}}, {{$t->city}}</p>
<p class="row"><i data-lucide="clock"></i>Setiap hari · {{$t->opens}}.00–{{$t->closes}}.00 WIB</p>
<p class="leading-6 text-slate-600">{{$t->description}}</p>
@foreach($t->facilities as $f)<span class="tag mb-1">{{$f->name}}</span> @endforeach
<h3>Ulasan {{$reviews->count()?'· '.number_format($reviews->avg('rating'),1).'/5':''}}</h3>
@forelse($reviews as $review)<p><b class="text-brand">★ {{$review->rating}}</b> {{$review->review}}</p>@empty<small>Belum ada ulasan</small>@endforelse
</div></aside>
<section class="space-y-5">
<div class="box"><form class="row justify-between" x-data><h2>Kalender reservasi</h2><label>Pilih tanggal<input type="date" name="day" min="{{today()->toDateString()}}" value="{{$day}}" @change="if($el.value) $el.form.requestSubmit()"></label></form>
<div class="grid grid-cols-7 gap-1">
@for($i=0;$i<7;$i++)
@php($date=\Carbon\Carbon::parse($day)->addDays($i))
<a href="?day={{$date->toDateString()}}" class="text-center py-3 rounded-xl {{$i?'bg-slate-50 hover:bg-pink-100':'bg-brand text-white'}}"><span class="text-xs">{{$date->translatedFormat('D')}}</span><strong class="block text-lg">{{$date->day}}</strong></a>
@endfor
</div><small>Jam berwarna abu-abu sudah terisi atau berlalu. Tarif dihitung per jam.</small></div>
@forelse($t->rooms as $r)
@php($busy=collect(range($t->opens,$t->closes-1))->filter(fn($h)=>now()->parse($day)->setTime($h,0)->isPast()||$slots[$r->id]->contains(fn($s)=>$s->start<=$h&&$s->end>$h))->values())
<form class="box" method="post" action="/pesan/{{$r->id}}" x-data="{start:null,duration:1,busy:@js($busy), get limit(){return Math.min({{$t->closes}},...this.busy.filter(h=>h>this.start))-this.start}}">@csrf
<input type="hidden" name="day" value="{{$day}}"><input type="hidden" name="start" :value="start"><input type="hidden" name="end" :value="start+Number(duration)">
<div class="row justify-between"><div><h2>{{$r->name}}</h2><small>Kapasitas {{$r->capacity}} orang</small></div><b class="text-brand">Rp{{number_format($r->price,0,',','.')}} / jam</b></div>
<div class="grid grid-cols-4 sm:grid-cols-6 gap-2">
@for($h=$t->opens;$h<$t->closes;$h++)
<button type="button" @disabled($busy->contains($h)) class="py-3 rounded-xl text-xs font-bold disabled:bg-slate-200 disabled:line-through" :class="start!==null && {{$h}}>=start && {{$h}}<start+Number(duration)?'bg-brand text-white':'bg-pink-50 text-brand'" @click="start={{$h}};duration=1">{{sprintf('%02d.00',$h)}}</button>
@endfor
</div>
<div x-show="start!==null" x-cloak class="space-y-4">
<div class="row justify-between"><label>Durasi<select x-model.number="duration"><template x-for="n in limit" :key="n"><option :value="n" x-text="n+' jam'"></option></template></select></label>
<b x-text="'Total Rp'+(duration*{{$r->price}}).toLocaleString('id-ID')"></b></div>
@guest<a class="btn" href="/masuk">Masuk untuk memesan</a>
@else
@if(auth()->user()->operator())
<label>Nama pelanggan offline<input name="guest" placeholder="Kosongkan jika memblokir jadwal"></label>
@if(auth()->user()->role==='owner')<label class="!flex"><input type="checkbox" name="block" value="1"> Tutup jadwal ini tanpa biaya</label>@endif
@endif
@if(auth()->user()->role!=='admin')<button class="btn">Simpan jadwal <i data-lucide="arrow-right"></i></button>@endif
@endguest
</div></form>
@empty<p>Belum ada ruangan.</p>@endforelse
</section></div>
@endsection
