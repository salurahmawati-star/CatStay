<?php

namespace App\Filament\Resources\DailyReports\Pages;

use App\Filament\Resources\DailyReports\DailyReportResource;
use App\Http\Controllers\Api\UploadController;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ViewDailyReport extends ViewRecord
{
    protected static string $resource =
        DailyReportResource::class;

    public function getTitle(): string
    {
        return 'Detail Laporan Harian';
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Edit Laporan')
                ->visible(
                    fn (): bool =>
                        DailyReportResource::canEdit(
                            $this->record
                        )
                ),

            Action::make('uploadPhoto')
                ->label(
                    fn (): string =>
                        $this->record->photo
                            ? 'Ganti Foto'
                            : 'Upload Foto'
                )
                ->icon('heroicon-o-camera')
                ->color('primary')
                ->visible(
                    fn (): bool =>
                        DailyReportResource::canEdit(
                            $this->record
                        )
                )
                ->schema([
                    FileUpload::make('file')
                        ->label('Foto Kondisi Kucing')
                        ->image()
                        ->acceptedFileTypes([
                            'image/jpeg',
                            'image/png',
                        ])
                        ->maxSize(5120)
                        ->disk('local')
                        ->visibility('private')
                        ->storeFiles(false)
                        ->required()
                        ->helperText(
                            'Format JPG, JPEG atau PNG. Maksimal 5 MB.'
                        ),
                ])
                ->modalHeading('Upload Foto Kucing')
                ->modalSubmitActionLabel('Simpan Foto')
                ->action(
                    fn (array $data) =>
                        $this->uploadReportPhoto($data)
                ),

            Action::make('viewPhoto')
                ->label('Lihat Foto')
                ->icon('heroicon-o-photo')
                ->color('gray')
                ->visible(
                    fn (): bool =>
                        DailyReportResource::canAccess()
                        && !empty($this->record->photo)
                        && Storage::disk('local')
                            ->exists($this->record->photo)
                )
                ->url(
                    fn (): string =>
                        route(
                            'catstay.admin.report-photo',
                            [
                                'bookingId' =>
                                    $this->record->booking_id,
                                'reportId' =>
                                    $this->record->id,
                            ]
                        )
                )
                ->openUrlInNewTab(),
        ];
    }

    private function uploadReportPhoto(
        array $data
    ): void {
        abort_unless(
            DailyReportResource::canEdit($this->record),
            403
        );

        $file = $data['file'] ?? null;

        if (!$file instanceof TemporaryUploadedFile) {
            Notification::make()
                ->title('Foto tidak valid')
                ->danger()
                ->send();

            return;
        }

        $request = Request::create(
            '/api/report-photo',
            'POST',
            [],
            [],
            ['file' => $file]
        );

        $request->setUserResolver(
            fn () => Filament::auth()->user()
        );

        try {
            $response = DB::transaction(function () use ($request) {
                $booking = Booking::query()
                    ->lockForUpdate()
                    ->findOrFail($this->record->booking_id);

                abort_unless(
                    $booking->status === 'checked_in',
                    409,
                    'Penitipan sudah tidak aktif.'
                );

                return app(UploadController::class)
                    ->uploadReport(
                        $request,
                        $booking->id,
                        $this->record->id
                    );
            });

        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Upload foto gagal')
                ->body($exception->validator->errors()->first())
                ->danger()
                ->send();

            return;
        }

        $result = $response->getData(true);

        if (
            $response->getStatusCode() >= 400
            || !($result['success'] ?? false)
        ) {
            Notification::make()
                ->title('Upload foto gagal')
                ->body(
                    $result['message']
                    ?? 'Terjadi kesalahan.'
                )
                ->danger()
                ->send();

            return;
        }

        Notification::make()
            ->title('Foto berhasil disimpan')
            ->success()
            ->send();

        $this->redirect(
            DailyReportResource::getUrl(
                'view',
                ['record' => $this->record->getKey()]
            )
        );
    }
}
