@extends('layout')
@section('main')
@php($new=request()->routeIs('register'))
<form method="post" action="/akun/{{$new?'daftar':'masuk'}}" class="box max-w-md mx-auto !p-8" x-data="{owner:@js((bool)old('owner'))}">@csrf
<p class="eyebrow">StudioSync</p><h1>{{$new?'Buat akun':'Selamat datang'}}</h1>
@if($new)<label>Nama lengkap<input name="name" required value="{{old('name')}}"></label>@endif
<label>Email<input type="email" name="email" required value="{{old('email')}}"></label>
<label>Kata sandi<input type="password" required name="password" minlength="8" placeholder="Minimal 8 karakter"></label>
@if($new)
<label class="!flex"><input type="checkbox" name="owner" value="1" x-model="owner"> Saya ingin mendaftarkan studio</label>
<fieldset :disabled="!owner" x-show="owner" x-cloak class="grid gap-3">
<label>Nama studio<input name="studio" required value="{{old('studio')}}"></label><label>Kota<input name="city" required value="{{old('city')}}"></label><label>Alamat<input name="address" required value="{{old('address')}}"></label>
<small>Studio akan tampil setelah verifikasi admin.</small></fieldset>
@endif
<button class="btn w-full">{{$new?'Daftar':'Masuk'}}<i data-lucide="arrow-right"></i></button>
<a class="block text-center text-brand" href="{{$new?'/masuk':'/daftar'}}">{{$new?'Sudah punya akun? Masuk':'Belum punya akun? Daftar'}}</a>
</form>
@endsection
