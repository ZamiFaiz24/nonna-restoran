@extends('layouts.admin')

@section('title', 'Dashboard')

@section('body')
    <header>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Ringkasan pesanan restoran.</p>
    </header>

    <section class="stats-grid" aria-label="Statistik pesanan">
        <article class="stat-card">
            <p class="stat-card__label">Total Pesanan</p>
            <p class="stat-card__value">{{ number_format($stats['total_orders'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card">
            <p class="stat-card__label">Pending</p>
            <p class="stat-card__value">{{ number_format($stats['pending_orders'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card">
            <p class="stat-card__label">Pesanan Aktif</p>
            <p class="stat-card__value">{{ number_format($stats['active_orders'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card">
            <p class="stat-card__label">Booking Pending</p>
            <p class="stat-card__value">{{ number_format($stats['pending_bookings'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card">
            <p class="stat-card__label">Lunas</p>
            <p class="stat-card__value">{{ number_format($stats['paid_orders'], 0, ',', '.') }}</p>
        </article>

        <article class="stat-card stat-card--brand">
            <p class="stat-card__label">Omzet Lunas</p>
            <p class="stat-card__value">Rp {{ number_format($stats['total_revenue'], 0, ',', '.') }}</p>
        </article>
    </section>
@endsection
