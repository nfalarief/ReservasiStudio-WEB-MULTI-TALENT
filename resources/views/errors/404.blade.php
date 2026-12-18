@extends('layout')
@section('main')
<section class="box text-center"><h1>{{match($exception->getStatusCode()){403=>'Akses tidak diizinkan',404=>'Halaman tidak ditemukan',419=>'Sesi berakhir. Silakan masuk kembali.',429=>'Terlalu banyak percobaan. Coba lagi nanti.',default=>'Terjadi kendala pada server.'} }}</h1><a class="btn" href="/">Kembali ke beranda</a></section>
@endsection
