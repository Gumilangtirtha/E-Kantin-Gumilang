@extends('layouts.admin')

@section('title', 'Laporan')
@section('page-title', 'Laporan Keuangan')
@section('page-subtitle', 'Monitoring pendapatan dan performa transaksi')

@section('content')
<div class="space-y-6">
    <div class="grid gap-4 md:grid-cols-2">
        <div class="rounded-2xl border border-amber-200 bg-gradient-to-br from-amber-400 to-orange-500 p-6 text-white shadow-sm">
            <p class="text-sm font-medium text-amber-50/90">Pemasukan Hari Ini</p>
            <h2 class="mt-3 text-3xl font-bold">Rp 450.000</h2>
        </div>
        <div class="rounded-2xl border border-blue-200 bg-gradient-to-br from-blue-400 to-blue-500 p-6 text-white shadow-sm">
            <p class="text-sm font-medium text-blue-50/90">Total Pesanan</p>
            <h2 class="mt-3 text-3xl font-bold">25 Transaksi</h2>
        </div>
    </div>
</div>
@endsection