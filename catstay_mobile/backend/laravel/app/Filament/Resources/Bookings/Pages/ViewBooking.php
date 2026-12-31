<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\StaffController;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function getTitle(): string
    {
        return 'Detail Pemesanan';
    }

    protected function getHeaderActions(): array
    {
        return [
            // ==============================
            // LIHAT BUKTI PEMBAYARAN
            // ==============================

            Action::make('paymentProof')
                ->label('Bukti Pembayaran')
                ->icon('heroicon-o-document-text')
                ->color('gray')
                ->visible(
                    fn (): bool =>
                        BookingResource::canAccess()
                        && $this->hasPaymentProof()
                )
                ->url(
                    fn (): string =>
                        route('catstay.admin.payment-proof', [
                            'bookingId' => $this->record->id,
                        ])
                )
                ->openUrlInNewTab(),

            // ==============================
            // VERIFIKASI PEMBAYARAN
            // ==============================

            Action::make('verifyPayment')
                ->label('Verifikasi Pembayaran')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(
                    fn (): bool =>
                        BookingResource::canAccess()
                        && $this->hasPendingPayment()
                )
                ->disabled(
                    fn (): bool =>
                        $this->record->payment?->payment_method
                            !== 'cash'
                        && !$this->hasPaymentProof()
                )
                ->requiresConfirmation()
                ->modalHeading('Verifikasi Pembayaran')
                ->modalDescription(
                    'Pastikan pembayaran benar-benar telah diterima sebelum melakukan verifikasi.'
                )
                ->modalSubmitActionLabel('Verifikasi')
                ->action(
                    fn () => $this->processPayment('verified')
                ),

            // ==============================
            // TOLAK PEMBAYARAN
            // ==============================

            Action::make('rejectPayment')
                ->label('Tolak Pembayaran')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(
                    fn (): bool =>
                        BookingResource::canAccess()
                        && $this->hasPendingPayment()
                )
                ->schema([
                    Textarea::make('notes')
                        ->label('Alasan Penolakan')
                        ->required()
                        ->maxLength(1000)
                        ->rows(4),
                ])
                ->modalHeading('Tolak Pembayaran')
                ->modalSubmitActionLabel('Tolak Pembayaran')
                ->action(
                    fn (array $data) =>
                        $this->processPayment(
                            'rejected',
                            $data['notes']
                        )
                ),

            // ==============================
            // CHECK-IN KUCING
            // ==============================

            Action::make('checkIn')
                ->label('Check-in Kucing')
                ->icon('heroicon-o-arrow-right-end-on-rectangle')
                ->color('primary')
                ->visible(
                    fn (): bool =>
                        BookingResource::canAccess()
                        && $this->record->status === 'confirmed'
                        && $this->record->payment?->status
                            === 'verified'
                )
                ->disabled(
                    fn (): bool =>
                        today()->lt($this->record->check_in)
                        || today()->gte($this->record->check_out)
                )
                ->requiresConfirmation()
                ->modalHeading('Check-in Kucing')
                ->modalDescription(
                    'Pastikan kucing sudah tiba di tempat penitipan CatStay.'
                )
                ->modalSubmitActionLabel('Check-in')
                ->action(
                    fn () => $this->processCheckIn()
                ),

            // ==============================
            // CHECK-OUT KUCING
            // ==============================

            Action::make('checkOut')
                ->label('Check-out Kucing')
                ->icon('heroicon-o-arrow-left-start-on-rectangle')
                ->color('success')
                ->visible(
                    fn (): bool =>
                        BookingResource::canAccess()
                        && $this->record->status === 'checked_in'
                )
                ->requiresConfirmation()
                ->modalHeading('Check-out Kucing')
                ->modalDescription(
                    'Pastikan kucing sudah diserahkan kembali kepada pelanggan. Penitipan akan dinyatakan selesai.'
                )
                ->modalSubmitActionLabel('Check-out')
                ->action(
                    fn () => $this->processCheckOut()
                ),
        ];
    }

    // ==============================
    // PEMERIKSAAN PEMBAYARAN
    // ==============================

    private function hasPendingPayment(): bool
    {
        return $this->record->status === 'pending'
            && $this->record->payment?->status === 'pending';
    }

    private function hasPaymentProof(): bool
    {
        $path = $this->record->payment?->payment_proof;

        return !empty($path)
            && Storage::disk('local')->exists($path);
    }

    // ==============================
    // PROSES VERIFIKASI PEMBAYARAN
    // ==============================

    private function processPayment(
        string $status,
        ?string $notes = null
    ): void {
        abort_unless(
            BookingResource::canAccess(),
            403
        );

        $request = Request::create(
            '/api/bookings/' . $this->record->id
                . '/payment/verify',
            'PUT',
            [
                'status' => $status,
                'notes' => $notes,
            ]
        );

        $request->setUserResolver(
            fn () => Filament::auth()->user()
        );

        $response = app(PaymentController::class)
            ->verify(
                $request,
                $this->record->id
            );

        $this->handleApiResponse(
            $response,
            $status === 'verified'
                ? 'Pembayaran berhasil diverifikasi'
                : 'Pembayaran berhasil ditolak'
        );
    }

    // ==============================
    // PROSES CHECK-IN
    // ==============================

    private function processCheckIn(): void
    {
        abort_unless(
            BookingResource::canAccess(),
            403
        );

        $response = app(StaffController::class)
            ->checkIn($this->record->id);

        $this->handleApiResponse(
            $response,
            'Check-in berhasil'
        );
    }

    // ==============================
    // PROSES CHECK-OUT
    // ==============================

    private function processCheckOut(): void
    {
        abort_unless(
            BookingResource::canAccess(),
            403
        );

        $response = app(StaffController::class)
            ->checkOut($this->record->id);

        $this->handleApiResponse(
            $response,
            'Check-out berhasil'
        );
    }

    // ==============================
    // MENANGANI HASIL API
    // ==============================

    private function handleApiResponse(
        JsonResponse $response,
        string $title
    ): void {
        $data = $response->getData(true);

        if (
            $response->getStatusCode() >= 400
            || !($data['success'] ?? false)
        ) {
            Notification::make()
                ->title('Proses Gagal')
                ->body(
                    $data['message']
                    ?? 'Terjadi kesalahan.'
                )
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title($title)
            ->body($data['message'] ?? '')
            ->success()
            ->send();

        $this->redirect(
            BookingResource::getUrl('view', [
                'record' => $this->record->getKey(),
            ])
        );
    }
}
