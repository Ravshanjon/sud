<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Filament\Forms\Form;
use Filament\Forms;
use Filament\Notifications\Notification;
use App\Services\JudgeInsights;

class Ask extends Page
{
    protected static ?string $navigationIcon  = 'heroicon-o-sparkles';
    protected static ?string $navigationLabel = 'AI tahlil';
    protected static ?string $title           = 'AI tahlil (FIO)';
    protected static ?string $slug            = 'ask-ai';
    protected static ?string $navigationGroup = 'Analitika';

    protected static string $view = 'components.ask-ai';

    public ?array $data = [];     // << form state
    public ?array $result = null; // << tahlil natijasi

    public function mount(): void
    {
        $this->form->fill(['fio' => '']);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Textarea::make('fio')
                    ->label('F.I.O')
                    ->placeholder('Masalan: Ismoilov Azizbek ...')
                    ->rows(2)
                    ->required(),
            ])
            ->statePath('data');
    }

    public function submit(): void
    {
        $fio = trim($this->data['fio'] ?? '');
        if ($fio === '') {
            Notification::make()->danger()->title('FIO kiritilmadi')->send();
            return;
        }

        try {
            $resp = app(JudgeInsights::class)->byFio($fio);

            if (!($resp['ok'] ?? false)) {
                Notification::make()->danger()
                    ->title('Xatolik')
                    ->body($resp['error'] ?? 'Noma’lum xato')
                    ->send();
                return;
            }

            if (($resp['judge']['full_name'] ?? '') === '') {
                Notification::make()->warning()->title('Sudya topilmadi')->body($fio)->send();
                return;
            }

            $this->result = $resp;
            Notification::make()->success()->title('Tahlil tayyor')->send();
        } catch (\Throwable $e) {
            Notification::make()->danger()->title('Exception')
                ->body($e->getMessage())->send();
        }
    }
}
