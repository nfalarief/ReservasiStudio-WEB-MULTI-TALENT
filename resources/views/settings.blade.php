@if($tab==='profil')
<form method="post" action="/kelola/profil" class="box gridform">@csrf
<label>Nama studio<input name="studio" required value="{{$t->name}}"></label>
<label>Kota<input name="city" required value="{{$t->city}}"></label>
<label class="sm:col-span-2">Alamat<input name="address" required value="{{$t->address}}"></label>
<label class="sm:col-span-2">Deskripsi<textarea name="description">{{$t->description}}</textarea></label>
<label class="sm:col-span-2">Petunjuk pembayaran atau kontak<input name="instructions" maxlength="255" value="{{$t->instructions}}"></label>
<label>Jam buka setiap hari (WIB)<input type="number" min="0" max="23" name="opens" required value="{{$t->opens}}"></label>
<label>Jam tutup (WIB)<input type="number" min="1" max="24" name="closes" required value="{{$t->closes}}"></label>
<button class="btn">Simpan profil</button></form>
@elseif(in_array($tab,['ruangan','alat']))
@php($room=$tab==='ruangan')
@php($kind=$room?'ruang':'alat')
@foreach(($room?$t->rooms:$t->facilities)->prepend(null) as $item)
<div class="box">
<h3>{{$item?->name??($room?'Tambah ruangan':'Tambah fasilitas atau alat')}}</h3>
<form method="post" class="gridform" action="/kelola/{{$kind}}{{$item?'/'.$item->id:''}}">@csrf
<label>Nama<input name="name" required value="{{$item?->name}}"></label>
@if($room)
<label>Tarif per jam (Rp)<input type="number" min="1000" name="price" required value="{{$item?->price}}"></label>
<label>Kapasitas orang<input type="number" min="1" name="capacity" required value="{{$item?->capacity}}"></label>
@else
<label>Jenis<select name="kind">@foreach(['Fasilitas','Alat musik'] as $option)<option @selected($item?->kind===$option)>{{$option}}</option>@endforeach</select></label>
@endif
<button class="btn">{{$item?'Simpan perubahan':'Tambah'}}</button>
</form>
@if($item)<form method="post" action="/kelola/hapus-{{$kind}}/{{$item->id}}" onsubmit="return confirm('Hapus data ini?')">@csrf<button class="text-red-600 font-bold">Hapus</button></form>@endif
</div>
@endforeach
@elseif($tab==='staf')
<form method="post" action="/kelola/staf" class="box gridform">@csrf
<label>Nama staf<input name="name" required></label><label>Email<input type="email" name="email" required></label><label>Kata sandi awal<input type="password" minlength="8" name="password" required></label><button class="btn">Tambah staf</button></form>
@foreach($t->team->where('role','staff') as $staff)
<form class="box row justify-between" method="post" action="/kelola/akses-staf/{{$staff->id}}">@csrf<div><h3>{{$staff->name}}</h3><small>{{$staff->email}}</small></div><button class="soft">{{$staff->active?'Nonaktifkan':'Aktifkan'}}</button></form>
@endforeach
@elseif($tab==='laporan')
<form class="box row !items-end"><input type="hidden" name="tab" value="laporan">
<label>Dari tanggal sesi<input type="date" name="from" value="{{request('from')}}"></label><label>Sampai<input type="date" name="to" value="{{request('to')}}"></label>
<button class="soft">Terapkan</button><button formaction="/laporan" class="btn">Unduh PDF</button></form>
<div class="box">@include('income')</div>
@endif
