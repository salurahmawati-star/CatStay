<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Models\Cat;
use App\Models\Room;
use App\Models\Booking;
use App\Models\Payment;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CatStayStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '30s';

    protected ?string $heading = 'Ringkasan CatStay';

    protected ?string $description =
        'Informasi pelanggan, pemesanan, dan aktivitas penitipan kucing.';

    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && ($user->isAdmin() || $user->isStaff());
    }

    protected function getStats(): array
    {
        $user = Filament::auth()->user();

        if (! ($user instanceof User)
            || (! $user->isAdmin() && ! $user->isStaff())) {
            abort(403);
        }

        $stats = [];

        // ==========================================
        // STATISTIK KHUSUS ADMIN
        // ==========================================

        if ($user->isAdmin()) {

            $stats[] = Stat::make(
                'Total Pelanggan',
                User::where('role', 'customer')->count()
            )
                ->description('Pelanggan terdaftar')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary');

            $stats[] = Stat::make(
                'Total Petugas',
                User::where('role', 'staff')->count()
            )
                ->description('Akun petugas CatStay')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info');

            $stats[] = Stat::make(
                'Total Pendapatan',
                'Rp ' . number_format(
                    Payment::where('status', 'verified')
                        ->sum('amount'),
                    0,
                    ',',
                    '.'
                )
            )
                ->description('Pembayaran terverifikasi')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success');
        }

        // ==========================================
        // STATISTIK ADMIN DAN PETUGAS
        // ==========================================

        $stats[] = Stat::make(
            'Total Kucing',
            Cat::count()
        )
            ->description('Kucing yang terdaftar')
            ->descriptionIcon('heroicon-m-heart')
            ->color('primary');

        $stats[] = Stat::make(
            'Jenis Kamar Aktif',
            Room::where('is_active', true)->count()
        )
            ->description('Jenis kamar yang dapat dipesan')
            ->descriptionIcon('heroicon-m-home-modern')
            ->color('info');

        $stats[] = Stat::make(
            'Total Pemesanan',
            Booking::count()
        )
            ->description('Seluruh riwayat pemesanan')
            ->descriptionIcon('heroicon-m-calendar-days')
            ->color('primary');

        $stats[] = Stat::make(
            'Menunggu Konfirmasi',
            Booking::where('status', 'pending')->count()
        )
            ->description('Pemesanan menunggu proses')
            ->descriptionIcon('heroicon-m-clock')
            ->color('warning');

        $stats[] = Stat::make(
            'Dikonfirmasi',
            Booking::where('status', 'confirmed')->count()
        )
            ->description('Pemesanan siap check-in')
            ->descriptionIcon('heroicon-m-check-badge')
            ->color('info');

        $stats[] = Stat::make(
            'Sedang Dititipkan',
            Booking::where('status', 'checked_in')->count()
        )
            ->description('Penitipan sedang berlangsung')
            ->descriptionIcon('heroicon-m-home')
            ->color('primary');

        $stats[] = Stat::make(
            'Penitipan Selesai',
            Booking::where('status', 'completed')->count()
        )
            ->description('Pemesanan telah selesai')
            ->descriptionIcon('heroicon-m-check-circle')
            ->color('success');

        $stats[] = Stat::make(
            'Pemesanan Dibatalkan',
            Booking::where('status', 'cancelled')->count()
        )
            ->description('Riwayat pembatalan')
            ->descriptionIcon('heroicon-m-x-circle')
            ->color('danger');

        $stats[] = Stat::make(
            'Menunggu Verifikasi',
            Payment::where('status', 'pending')->count()
        )
            ->description('Pembayaran perlu diperiksa')
            ->descriptionIcon('heroicon-m-credit-card')
            ->color('warning');

        return $stats;
    }
}
