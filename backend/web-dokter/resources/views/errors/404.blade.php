@extends('errors.tata-letak')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')
@section('icon_bg', 'bg-azra-mint text-azra-pine')

@section('icon')
    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
    </svg>
@endsection

@section('message', 'Tautan yang Anda tuju tidak ditemukan, sudah dipindahkan, atau datanya telah dihapus.')
