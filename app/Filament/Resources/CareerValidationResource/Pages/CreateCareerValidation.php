<?php

namespace App\Filament\Resources\CareerValidationResource\Pages;

use App\Filament\Resources\CareerValidationResource;
use App\Models\CareerValidation;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class CreateCareerValidation extends CreateRecord
{
    protected static string $resource = CareerValidationResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->record]);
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
                ->action(function (): void {
                    try {
                        // Validasi form & simpan file upload terlebih dahulu
                        $data = $this->form->getState();

                        /** @var CareerValidation $record */
                        $record = $this->handleRecordCreation($data);
                        $this->record = $record;

                        // Langsung jalankan analisis Gemini AI
                        CareerValidationResource::runGeminiProcess($record);

                        Notification::make()
                            ->title('Data disimpan & analisis Gemini AI selesai!')
                            ->success()
                            ->send();

                        // Langsung buka halaman hasil agar JSON & rekomendasi terlihat
                        $this->redirect($this->getResource()::getUrl('edit', ['record' => $record]));
                    } catch (ValidationException $e) {
                        throw $e;
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title('Gagal memproses AI')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Actions\Action::make('resetForm')
                ->label('Delete')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Bersihkan seluruh isian form?')
                ->modalDescription('Semua data yang sudah diketik pada halaman ini akan dikosongkan.')
                ->action(function (): void {
                    $this->form->fill();

                    Notification::make()
                        ->title('Isian form dibersihkan')
                        ->info()
                        ->send();
                }),
        ];
    }
}