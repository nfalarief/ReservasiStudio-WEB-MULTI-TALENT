<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StudioRequest extends FormRequest
{
    public function rules(): array
    {
        $name = ['name' => 'required|string|max:100'];
        $credentials = ['email' => 'required|email|max:190', 'password' => 'required|string|max:200'];
        $profile = ['studio' => 'required|string|max:100', 'address' => 'required|string|max:240', 'city' => 'required|string|max:80'];

        return match ($this->route('action')) {
            'masuk' => $this->user() ? [] : $credentials,
            'daftar','staf' => $name + ['email' => 'required|email|max:190|unique:users', 'password' => 'required|string|min:8|max:200'] + ($this->route('action') === 'daftar' && $this->boolean('owner') ? $profile : []),
            'profil' => $profile + ['instructions' => 'nullable|string|max:255', 'description' => 'nullable|string|max:1000', 'opens' => 'required|integer|between:0,23', 'closes' => 'required|integer|between:1,24|gt:opens'],
            'ruang' => $name + ['capacity' => 'required|integer|between:1,500', 'price' => 'required|integer|between:1000,100000000'],
            'alat' => $name + ['kind' => 'required|in:Alat musik,Fasilitas'],
            'bukti' => ['proof' => 'required|image|mimes:jpg,jpeg,png|max:3072'],
            'ulasan' => ['rating' => 'required|integer|between:1,5', 'review' => 'required|string|max:800'],
            default => $this->routeIs('book') ? ['day' => 'required|date_format:Y-m-d|after_or_equal:today', 'start' => 'required|integer|between:0,23', 'end' => 'required|integer|gt:start|max:24', 'guest' => $this->user()->operator() && ! $this->boolean('block') ? 'required|string|max:120' : 'nullable|string|max:120'] : []
        };
    }

    public function messages(): array
    {
        return ['required' => 'Kolom :attribute wajib diisi.', 'unique' => 'Email sudah digunakan.', 'email' => 'Alamat email tidak valid.', 'min' => 'Nilai :attribute terlalu pendek atau kecil.', 'max' => 'Batas maksimum :attribute terlampaui.', 'gt' => 'Waktu selesai harus setelah waktu mulai.', 'between' => 'Nilai :attribute di luar batas.', 'after_or_equal' => 'Tanggal sudah berlalu.', 'image' => 'Unggah gambar JPG atau PNG.', 'mimes' => 'Format berkas tidak didukung.', 'integer' => 'Masukkan angka bulat.'];
    }
}
