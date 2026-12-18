<h2>Total lunas · Rp{{number_format($paid->sum('total'),0,',','.')}}</h2>
<p>{{request('from')?:'Awal'}} — {{request('to')?:'Semua tanggal'}} · berdasarkan tanggal sesi</p>
<table style="width:100%;text-align:left;font-size:12px" cellpadding="7">
<thead><tr><th>Sesi</th><th>Ruangan</th><th>Jumlah</th></tr></thead><tbody>
@foreach($paid as $b)<tr><td>#{{$b->id}} · {{$b->day}}</td><td>{{$b->room->name}}</td><td>Rp{{number_format($b->total,0,',','.')}}</td></tr>@endforeach
</tbody></table>
