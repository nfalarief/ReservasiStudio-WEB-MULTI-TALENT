@extends('layout')
@section('main')
@php
$owner=$u->role==='owner';
$tabs=['ringkasan'=>['Ringkasan','layout-dashboard'],'reservasi'=>['Reservasi','calendar-days']];
if($admin){$tabs+=['studio'=>['Kelola studio','disc-3'],'pengguna'=>['Pengguna','users']];}
if($owner){$tabs+=['profil'=>['Profil & jam buka','settings-2'],'ruangan'=>['Ruangan & tarif','headphones'],'alat'=>['Fasilitas & alat','music-2'],'staf'=>['Tim studio','users'],'laporan'=>['Pendapatan','wallet']];}
$tabs['notifikasi']=['Notifikasi ('.$u->unreadNotifications()->count().')','bell'];
$tab=array_key_exists(request('tab','ringkasan'),$tabs)?request('tab','ringkasan'):'ringkasan';
$roles=['admin'=>'Super Admin','owner'=>'Pemilik','staff'=>'Staf','customer'=>'Pelanggan'];
$live=$bookings->whereNotIn('status',['Batal','Diblokir']);
@endphp
<div class="grid lg:grid-cols-[235px_minmax(0,1fr)] gap-6 items-start">
<aside class="studio-sidebar bg-ink text-white rounded-2xl p-4 space-y-5 min-w-0">
<div class="p-2"><small class="!text-pink-300">{{$roles[$u->role]}}</small><h3>{{$t?->name??$u->name}}</h3><p class="text-xs text-slate-300 truncate">{{$u->email}}</p></div>
<nav class="flex lg:grid gap-1 overflow-x-auto">
@foreach($tabs as $key=>[$label,$icon])
<a href="?tab={{$key}}" class="nav !justify-start whitespace-nowrap {{$tab===$key?'bg-brand hover:!text-white':'hover:!text-pink-300'}}"><i data-lucide="{{$icon}}"></i>{{$label}}</a>
@endforeach
</nav></aside>
<section class="space-y-5 min-w-0">
<div class="row justify-between"><h1>{{$tabs[$tab][0]}}</h1>
@if($t?->verified)<a class="btn" href="/studio/{{$t->id}}"><i data-lucide="calendar-days"></i>Atur jadwal</a>
@elseif($t)<span class="tag">Studio belum terverifikasi</span>
@elseif(!$admin)<a class="btn" href="/">Cari studio</a>@endif</div>
@if($tab==='ringkasan')
<div class="grid gap-3 sm:grid-cols-3">
@foreach([($admin?'Studio aktif':'Sesi hari ini')=>$admin?$tenants->where('verified',true)->count():$live->where('day',today()->toDateString())->count(),'Menunggu konfirmasi'=>$live->where('status','Menunggu')->count(),($owner||$admin?'Pendapatan lunas':'Sesi selesai')=>$owner||$admin?'Rp'.number_format($paid->sum('total'),0,',','.'):$live->where('status','Selesai')->count()] as $label=>$value)
<div class="box"><small>{{$label}}</small><h2 class="text-brand break-all">{{$value}}</h2></div>@endforeach
</div>
@if($owner||$admin)
<div class="box"><h3>Pendapatan per bulan · tahun {{now()->year}}</h3>
@php($months=$paid->groupBy(fn($b)=>substr($b->day,0,7))->map->sum('total'))
<div class="flex gap-1.5 sm:gap-3 items-end">
@for($i=1;$i<=12;$i++)
@php($month=today()->startOfYear()->addMonths($i-1))
@php($sum=$months->get($month->format('Y-m'),0))
<div class="flex-1 text-center min-w-0" title="Rp{{number_format($sum,0,',','.')}}"><div class="bg-linear-to-t from-brand to-pink-300 rounded-t-md mb-2" style="height:{{4+105*$sum/max(1,$months->max())}}px"></div><span class="text-[10px]">{{$month->translatedFormat('M')}}</span></div>
@endfor
</div></div>
@endif
<div class="row justify-between"><h2>Jadwal mendatang</h2><a class="text-brand font-bold" href="?tab=reservasi">Lihat semua →</a></div>
@php($bookings=$bookings->where('day','>=',today()->toDateString())->whereNotIn('status',['Selesai','Batal'])->sortBy([['day','asc'],['start','asc']])->take(6))
@endif
@if(in_array($tab,['ringkasan','reservasi']))
@if($tab==='reservasi')
<form class="row"><input type="hidden" name="tab" value="reservasi"><label>Tanggal sesi<input name="tanggal" type="date" value="{{request('tanggal')}}"></label><button class="soft">Terapkan</button><a href="?tab=reservasi">Semua tanggal</a></form>
@if(request('tanggal')) @php($bookings=$bookings->where('day',request('tanggal'))) @endif
@endif
@forelse($bookings as $b) @include('booking') @empty<div class="box">Belum ada jadwal di sini.</div>@endforelse
@elseif($tab==='notifikasi')
<form method="post" action="/baca">@csrf<button class="soft">Tandai semua sudah dibaca</button></form>
@forelse($u->notifications as $n)<article class="box"><small>{{$n->created_at->translatedFormat('d M Y, H.i')}} {{$n->read_at?'':'· Baru'}}</small><p>{{$n->data['message']}}</p></article>@empty<p>Belum ada notifikasi.</p>@endforelse
@elseif($admin)
@foreach($tab==='studio'?$tenants:$users as $item)
<form method="post" action="/admin/{{$tab==='studio'?'verifikasi':'akses'}}/{{$item->id}}" class="box row justify-between">@csrf
<div><h3>{{$item->name}}</h3>
@if($tab==='studio')<p>{{$item->address}}, {{$item->city}}</p><small>{{$item->verified?'Terverifikasi':'Belum aktif'}}</small></div><button class="soft">{{$item->verified?'Tangguhkan':'Verifikasi'}}</button>
@else<small>{{$item->email}} · {{$roles[$item->role]}} · {{$item->active?'Aktif':'Nonaktif'}}</small></div>
@if($item->role!=='admin')<button class="soft">{{$item->active?'Nonaktifkan':'Aktifkan'}}</button>@endif
@endif</form>
@endforeach
@elseif($owner)
@include('settings')
@endif
</section></div>
@endsection
