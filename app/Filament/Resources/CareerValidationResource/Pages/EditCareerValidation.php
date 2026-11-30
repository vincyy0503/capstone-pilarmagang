<?php

namespace App\Filament\Resources\CareerValidationResource\Pages;

use App\Filament\Resources\CareerValidationResource;
use App\Models\CareerValidation;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class EditCareerValidation extends EditRecord
{
    protected static string $resource = CareerValidationResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    public function getSubheading(): string | Htmlable | null
    {
        return new HtmlString(
            '<p>Catatan Etika &amp; Privasi (Human-in-the-Loop)</p>' .
            '<p>Hasil skor CV dan deteksi email adalah rekomendasi awal berbantuan AI. Gunakan data sintetis/anonim untuk uji coba dan tetap verifikasi langsung ke pihak perusahaan/HRD resmi.</p>'
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('prosesAi')
                ->label('Proses AI')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->action(function (CareerValidation $record): void {
                    try {
                        $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                        $record->refresh();

                        CareerValidationResource::runGeminiProcess($record);
                        $this->fillForm();

                        Notification::make()
                            ->title('Analisis Gemini AI selesai!')
                            ->success()
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal memproses AI')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Actions\DeleteAction::make(),
        ];
    }
}