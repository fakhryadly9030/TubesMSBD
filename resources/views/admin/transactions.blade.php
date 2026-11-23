@extends('layouts.admin')
@section('title', 'Transaksi')
@section('heading', 'Transaksi')
@section('subheading', 'Semua pemesanan tiket dan status pembayarannya.')

@section('content')
<div class="bg-white/80 backdrop-blur-md rounded-2xl border-2 border-white shadow-md overflow-hidden">
    @include('admin._transactions-table')
</div>
@endsection
