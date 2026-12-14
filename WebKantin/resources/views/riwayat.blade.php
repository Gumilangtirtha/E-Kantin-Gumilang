@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-white fw-bold" style="font-family: 'Rajdhani', sans-serif;">HISTORY LOGS</h2>
        <button class="btn btn-outline-light rounded-pill px-4"><i class="fas fa-download me-2"></i>Export Data</button>
    </div>

    <div class="glass-card p-0 overflow-hidden">
        <table class="table table-borderless text-white align-middle mb-0">
            <thead style="background: rgba(255,255,255,0.05); border-bottom: 1px solid rgba(255,255,255,0.1);">
                <tr>
                    <th class="p-4 ps-5">Timestamp</th>
                    <th>User / Customer</th>
                    <th>Detail Pesanan</th>
                    <th>Total Transaksi</th>
                    <th>Status Akhir</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);" class="hover-row">
                    <td class="ps-5 text-white-50">
                        <i class="far fa-clock me-2 text-primary"></i>
                        {{ $order->created_at->format('d M Y, H:i') }}
                    </td>
                    <td>
                        <div class="fw-bold">{{ $order->nama_siswa }}</div>
                        <small class="text-secondary">Metode: {{ $order->metode_pembayaran }}</small>
                    </td>
                    <td>
                        <span class="text-warning">{{ $order->menu_pesanan }}</span>
                        <span class="badge bg-dark ms-2">x{{ $order->jumlah }}</span>
                    </td>
                    <td class="text-info fw-bold fs-5">Rp {{ number_format($order->jumlah * 15000) }}</td> <td>
                        @if($order->status == 'Selesai')
                            <span class="badge bg-success bg-opacity-25 text-success border border-success px-3 py-2 rounded-pill">
                                <i class="fas fa-check-circle me-1"></i> COMPLETED
                            </span>
                        @else
                            <span class="badge bg-danger bg-opacity-25 text-danger border border-danger px-3 py-2 rounded-pill">
                                <i class="fas fa-times-circle me-1"></i> REJECTED
                            </span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-5 text-muted">Belum ada riwayat transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<style>
    .hover-row:hover { background: rgba(255,255,255,0.02); }
</style>
@endsection