<article class="box">
<div class="row justify-between"><h3>#{{$b->id}} · {{$b->tenant->name}} / {{$b->room->name}}</h3><span class="tag">{{$b->status}}</span></div>
<div class="row justify-between">
<div><p class="font-semibold">{{$b->guest}}</p><small>{{\Carbon\Carbon::parse($b->day)->translatedFormat('d M Y')}} · {{$b->start}}.00–{{$b->end}}.00 WIB</small></div>
<div><b>Rp{{number_format($b->total,0,',','.')}}</b> · {{$b->payment}}</div>
</div>
@if($b->proof)<a class="text-brand font-bold" target="_blank" href="/bukti/{{$b->id}}">Lihat bukti pembayaran ↗</a>@endif
@if($b->rating)<p>★ {{$b->rating}} · {{$b->review}}</p>@endif
@can('own',$b)
@if($b->status==='Menunggu')
<p>{{$b->tenant->instructions?:'Hubungi pengelola studio untuk informasi pembayaran.'}}</p>
<form enctype="multipart/form-data" class="row" method="post" action="/reservasi/{{$b->id}}/bukti">@csrf<label>Bukti pembayaran (JPG/PNG, maksimal 3 MB)<input type="file" name="proof" accept="image/jpeg,image/png" required></label><button class="btn">Unggah bukti</button></form>
@elseif($b->status==='Selesai'&&!$b->rating)
<form class="gridform" method="post" action="/reservasi/{{$b->id}}/ulasan">@csrf<label>Penilaian<select name="rating">@foreach(range(5,1) as $n)<option value="{{$n}}">{{$n}} bintang</option>@endforeach</select></label><label>Ulasan<input name="review" required maxlength="800"></label><button class="btn">Kirim ulasan</button></form>
@endif
@endcan
<div class="row">
@php
$actions=[];
if($u->can('manage',$b)){
$actions=match($b->status){
'Menunggu'=>($b->payment==='Ditinjau'?['lunas'=>'Konfirmasi lunas','tolak'=>'Tolak bukti']:(!$b->user_id?['lunas'=>'Konfirmasi lunas']:[]))+['batal'=>'Batalkan'],
'Dikonfirmasi'=>($b->day===today()->toDateString()?['masuk'=>'Check-in']:[])+['batal'=>'Batalkan'],
'Sedang berlangsung'=>['keluar'=>'Check-out'],
'Batal'=>$b->payment==='Perlu pengembalian'?['kembali'=>'Tandai dana sudah dikembalikan']:[],
'Diblokir'=>['batal'=>'Buka jadwal'],
default=>[]};
}elseif($u->can('own',$b)&&$b->status==='Menunggu'){$actions=['batal'=>'Batalkan reservasi'];}
@endphp
@foreach($actions as $key=>$label)
<form method="post" action="/reservasi/{{$b->id}}/{{$key}}" @if($key==='batal') onsubmit="return confirm('Batalkan jadwal ini?')" @endif>@csrf<button class="{{$key==='batal'?'soft':'btn'}}">{{$label}}</button></form>
@endforeach
</div></article>
