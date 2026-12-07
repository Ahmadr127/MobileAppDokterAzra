@extends('errors.tata-letak')

@section('code', '403')
@section('title', 'Akses Ditolak')
@section('icon_bg', 'bg-rose-50 text-rose-600')

@section('icon')
    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
    </svg>
@endsection

@section('message')
    {{ ($exception && $exception->getMessage()) ? $exception->getMessage() : 'Akun Anda tidak memiliki izin (permission) untuk mengakses halaman atau tindakan ini.' }}
@endsection
