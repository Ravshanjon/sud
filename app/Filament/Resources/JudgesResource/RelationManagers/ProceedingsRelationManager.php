<?php

namespace App\Filament\Resources\JudgesResource\RelationManagers;

use App\Models\AppealCassation;
use App\Models\Instance;
use App\Models\Judges;
use App\Models\Judges_Stages;
use App\Models\Presidency;
use App\Models\Proceeding;
use App\Models\Reason;
use App\Models\TaftishOne;
use App\Models\TaftishTwo;
use App\Models\TypeOfDecision;
use App\Services\ProceedingScoring;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Group;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\View;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProceedingsRelationManager extends RelationManager
{
    protected static string $relationship = 'proceedings';

    private const TYPE_LABELS = [
        'first' => 'Биринчи инстанция',
        'appeal' => 'Апелляция',
        'cassation' => 'Кассация',
        'taftish1' => 'Тафтиш-1',
        'taftish2' => 'Тафтиш-2',
        'taftish3' => 'Раёсат',
    ];
    public function getTableHeading(): string
    {
        return '';
    }

    /* ==============================
     *  Apellyatsiya / Kassatsiya UI
     * ============================== */
    private static function appealCassationSchema(): array
    {
        return [
            Grid::make(4)->schema([
                DatePicker::make('heard_at')
                    ->label(__('messages.Кўрилган сана'))
                    ->displayFormat('d.m.Y')
                    ->suffixIcon('heroicon-o-calendar')
                    ->displayFormat('d.m.Y')
                    ->maxDate(now())
                    ->native(false)
                    ->disabled(function ($record) {
                        if (!$record) return false;
                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                        if (!$ac) return false;
                        return TaftishOne::where('appeal_cassation_id', $ac->id)->exists();
                    }),

                Select::make('region_id')
                    ->label('Ҳудуд')
                    ->options(fn() => \App\Models\Regions::orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->preload()
                    ->disabled(function ($record) {
                        if (!$record) return false;
                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                        if (!$ac) return false;
                        return TaftishOne::where('appeal_cassation_id', $ac->id)->exists();
                    }),

                Select::make('judge_a_id')
                    ->label(__('messages.Маърузачи судья'))
                    ->options(fn() => Judges::orderBy('last_name')->get()->mapWithKeys(fn($j) => [$j->id => $j->full_name])->all())
                    ->searchable()
                    ->preload()
                    ->rules(['different:judge_b_id', 'different:judge_c_id'])
                    ->disabled(function ($record) {
                        if (!$record) return false;
                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                        if (!$ac) return false;
                        return TaftishOne::where('appeal_cassation_id', $ac->id)->exists();
                    }),

                Select::make('judge_b_id')
                    ->label(__('messages.Раислик этувчи'))
                    ->options(fn() => Judges::orderBy('last_name')->get()->mapWithKeys(fn($j) => [$j->id => $j->full_name])->all())
                    ->searchable()
                    ->preload()
                    ->rules(['different:judge_a_id', 'different:judge_c_id'])
                    ->disabled(function ($record) {
                        if (!$record) return false;
                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                        if (!$ac) return false;
                        return TaftishOne::where('appeal_cassation_id', $ac->id)->exists();
                    }),

                Select::make('judge_c_id')
                    ->label(__('messages.Хайъат судьяси'))
                    ->options(fn() => Judges::orderBy('last_name')->get()->mapWithKeys(fn($j) => [$j->id => $j->full_name])->all())
                    ->searchable()
                    ->preload()
                    ->rules(['different:judge_a_id', 'different:judge_b_id'])
                    ->disabled(function ($record) {
                        if (!$record) return false;
                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                        if (!$ac) return false;
                        return TaftishOne::where('appeal_cassation_id', $ac->id)->exists();
                    }),

                Select::make('instance_id')
                    ->label(__('messages.1-Инс.тақдири'))
                    ->options(fn() => Instance::orderBy('name')->pluck('name', 'id')->all())
                    ->reactive()
                    ->afterStateUpdated(fn($state, Set $set) => $set('reason_id', null))
                    ->disabled(function ($record) {
                        if (!$record) return false;
                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                        if (!$ac) return false;
                        return TaftishOne::where('appeal_cassation_id', $ac->id)->exists();
                    }),

                Select::make('reason_id')
                    ->label(__('messages.1-инс.Cабаб'))
                    ->options(function (Get $get) {
                        $inst = $get('instance_id');
                        if (!$inst) return [];
                        return Reason::where('instances_id', $inst)
                            ->orderBy('name')
                            ->get(['id', 'name', 'score'])
                            ->mapWithKeys(fn($r) => [$r->id => "{$r->name} — {$r->score} бал"])
                            ->all();
                    })
                    ->reactive()
                    ->afterStateUpdated(function ($state, Set $set) {
                        $score = (int)(Reason::whereKey($state)->value('score') ?? 0);
                        $set('applied_score', $score);
                    })
                    ->disabled(function ($record) {
                        if (!$record) return false;
                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                        if (!$ac) return false;
                        return TaftishOne::where('appeal_cassation_id', $ac->id)->exists();
                    }),
            ]),
        ];
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            /* -------- CREATE: 1-инстанция -------- */
            Section::make('1-Инстанция')
                ->visible(fn(string $operation) => $operation === 'create')
                ->schema([
                    Grid::make(3)->schema([
                        DatePicker::make('issued_at')
                            ->label(__('messages.Кўрилган сана'))
                            ->displayFormat('d.m.Y')
                            ->suffixIcon('heroicon-o-calendar')
                            ->displayFormat('d.m.Y')
                            ->required(),
                        DatePicker::make('inspection_qualification_dates')
                            ->label('Хизмат текшируви хулосаси тузилган сана')
                            ->icon('heroicon-o-calendar')
                            ->displayFormat('d.m.Y')
                            ->native(false),
                        TextInput::make('auto_judge_name')->label(__('messages.Судья'))->readOnly()->required()->dehydrated(true)
                            ->afterStateHydrated(function (TextInput $c): void {
                                $j = $c->getLivewire()->getOwnerRecord();
                                $full = trim(($j->middle_name ?? '') . ' ' . ($j->first_name ?? '') . ' ' . ($j->last_name ?? ''));
                                $c->state($full ?: '-');
                            }),

                        TextInput::make('auto_court_name')->label(__('messages.Суд номи'))->readOnly()->required()->dehydrated(true)
                            ->afterStateHydrated(function (TextInput $c): void {
                                $j = $c->getLivewire()->getOwnerRecord();
                                $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                $c->state($st?->court_names?->name ?? '-');
                            }),

                        TextInput::make('auto_court_specialty')->label('Суд ихтисослиги')->readOnly()->required()->dehydrated(true)
                            ->afterStateHydrated(function (TextInput $c): void {
                                $j = $c->getLivewire()->getOwnerRecord();
                                $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                $c->state($st?->court_specialty?->name ?? '-');
                            }),

                        TextInput::make('auto_court_type')->label('Суд тури')->readOnly()->required()->dehydrated(true)
                            ->afterStateHydrated(function (TextInput $c): void {
                                $j = $c->getLivewire()->getOwnerRecord();
                                $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                $c->state($st?->court_type?->name ?? '-');
                            }),

                        TextInput::make('auto_position_category')->label('Лавозими тоифаси')->readOnly()->required()->dehydrated(true)
                            ->afterStateHydrated(function (TextInput $c): void {
                                $j = $c->getLivewire()->getOwnerRecord();
                                $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                $c->state($st?->position_category?->name ?? '-');
                            }),

                        TextInput::make('auto_region')->label(__('messages.худуд'))->readOnly()->required()->dehydrated(true)
                            ->afterStateHydrated(function (TextInput $c): void {
                                $j = $c->getLivewire()->getOwnerRecord();
                                $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                $c->state($st?->region?->name ?? '-');
                            }),

                        TextInput::make('manual_number')->label(__('messages.Иш рақами'))->required(),

                        Select::make('job_category_id')->label(__('messages.Иш тоифаси'))
                            ->relationship('jobCategory', 'name')->searchable()->preload()->required()->reactive(),

                        Select::make('type_of_decision_id')->label(__('messages.Суд қарор тури'))
                            ->options(fn(Get $get) => TypeOfDecision::where('job_category_id', $get('job_category_id'))->orderBy('name')->pluck('name', 'id'))
                            ->disabled(fn(Get $get) => blank($get('job_category_id')))
                            ->required()
                            ->reactive(),

                        Grid::make(2)->schema([
                            Textarea::make('parties')->label(__('messages.Тарафлар'))->rows(3),
                            Textarea::make('summary')->label(__('messages.Иш мазмуни'))->rows(3),
                        ])->columnSpanFull(),

                        FileUpload::make('file')->label(__('messages.Файл бириктириш'))
                            ->disk('public')->directory('proceedings')
                            ->preserveFilenames()->maxSize(10240)
                            ->acceptedFileTypes(['application/judges', 'image/*'])
                            ->columnSpanFull(),
                    ]),
                ]),

            /* -------- EDIT: Tabs -------- */
            Tabs::make('Bosqichlar')
                ->visible(fn(string $operation) => $operation === 'edit')
                ->tabs([
                    /* 1-Инстанция */
                    Tab::make('Биринчи инстанция')->schema([
                        Grid::make(4)->schema([
                            DatePicker::make('issued_at')
                                ->label(__('messages.Кўрилган сана'))
                                ->icon('heroicon-o-calendar')
                                ->displayFormat('d.m.Y')
                                ->native(false)
                                ->required(),
                            TextInput::make('auto_judge_name')->label(__('messages.Судья'))->readOnly()->required(),
                            TextInput::make('auto_court_name')->label(__('messages.Суд номи'))->readOnly()->required(),
                            TextInput::make('auto_court_specialty')->label('Суд ихтисослиги')->readOnly()->required(),
                            TextInput::make('auto_court_type')->label('Суд тури')->readOnly()->required(),
                            TextInput::make('auto_position_category')->label('Лавозими тоифаси')->readOnly()->required(),
                            TextInput::make('auto_region')->label('Худуд')->readOnly()->required(),
                            TextInput::make('manual_number')->label('Иш рақами')->required(),
                            Select::make('job_category_id')->label('Иш тоифаси')
                                ->relationship('jobCategory', 'name')->searchable()->preload()->required()->reactive(),
                            Select::make('type_of_decision_id')->label('Суд қарор тури')
                                ->options(fn(Get $get) => TypeOfDecision::where('job_category_id', $get('job_category_id'))->orderBy('name')->pluck('name', 'id'))
                                ->disabled(fn(Get $get) => blank($get('job_category_id')))
                                ->required()
                                ->reactive(),
                            Grid::make(2)->schema([
                                Textarea::make('parties')->label('Тарафлар')->rows(3),
                                Textarea::make('summary')->label('Иш мазмуни')->rows(3),
                            ])->columnSpanFull(),
                            FileUpload::make('file')->label('Файл бириктириш')
                                ->disk('public')->directory('proceedings')
                                ->preserveFilenames()->maxSize(10240)
                                ->acceptedFileTypes(['application/judges', 'image/*'])
                                ->columnSpanFull(),
                        ]),
                    ]),

                    /* Апелляция */
                    Tab::make('Апелляция')->schema([
                        Group::make()
                            ->statePath('appeal')
                            ->schema(self::appealCassationSchema())
                            ->disabled(function ($state, Get $get, ?Proceeding $record) {
                                if (!$record) return false;
                                return AppealCassation::where('proceeding_id', $record->id)->where('kind', 'cassation')->exists();
                            })
                            ->afterStateHydrated(function ($state, Set $set, Get $get, ?Proceeding $record) {
                                if (!$record) return;
                                $ac = AppealCassation::where('proceeding_id', $record->id)->where('kind', 'appeal')->first();
                                if ($ac) {
                                    foreach ([
                                                 'heard_at',
                                                 'region_id',
                                                 'instance_id',
                                                 'reason_id',
                                                 'judge_a_id',
                                                 'judge_b_id',
                                                 'judge_c_id',
                                                 'rapporteur_judge_id',
                                                 'applied_score',
                                             ] as $f) {
                                        $set($f, $ac->$f);
                                    }
                                }
                            }),

                        \Filament\Forms\Components\View::make('components.first-instance')
                            ->viewData(function (Get $get, ?Proceeding $record) {
                                if (!$record) {
                                    return ['record' => null, 'judges' => null, 'appeal' => null, 'audit1' => null];
                                }
                                $record->loadMissing([
                                    'jobCategory',
                                    'typeOfDecision',
                                    'judges.judges_stages.court_type',
                                    'judges.judges_stages.position',
                                    'appeal.region',
                                    'appeal.reason',
                                    'appeal.instance',
                                ]);

                                return [
                                    'record' => $record,
                                    'judges' => $record->judges ?? null,
                                    'appeal' => $record->appelationData ?? null,
                                    'audit1' => $record->auditFirstData ?? null,
                                ];
                            }),
                    ]),

                    /* Кассация */
                    Tab::make('Кассация')

                        ->schema([

                        Group::make()
                            ->statePath('cassation')
                            ->schema(self::appealCassationSchema())
                            ->disabled(function ($state, Get $get, ?Proceeding $record) {
                                if (!$record) return false;
                                return AppealCassation::where('proceeding_id', $record->id)->where('kind', 'appeal')->exists();
                            })
                            ->afterStateHydrated(function ($state, Set $set, Get $get, ?Proceeding $record) {
                                if (!$record) return;
                                $ac = AppealCassation::where('proceeding_id', $record->id)->where('kind', 'cassation')->first();
                                if ($ac) {
                                    foreach ([
                                                 'heard_at',
                                                 'region_id',
                                                 'instance_id',
                                                 'reason_id',
                                                 'judge_a_id',
                                                 'judge_b_id',
                                                 'judge_c_id',
                                                 'rapporteur_judge_id',
                                                 'applied_score',
                                             ] as $f) {
                                        $set($f, $ac->$f);
                                    }
                                }
                            }),
                    ]),

                    /* Тафтиш-1 */
                    Tab::make('Тафтиш (Вилоят)')->schema([
                        Section::make()->schema([
                            Grid::make(4)->schema([
                                DatePicker::make('t1_decided_at')
                                    ->native(false)
                                    ->maxDate(now())
                                    ->displayFormat('d.m.Y')
                                    ->suffixIcon('heroicon-o-calendar')
                                    ->disabled(function ($record) {
                                        if (!$record) return false;
                                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                                        if (!$ac) return false;
                                        return TaftishTwo::where('appeal_cassation_id', $ac->id)->exists();
                                    })
                                    ->label(__('messages.Кўрилган сана')),

                                Select::make('ac_judge_a_id')
                                    ->label(__('messages.Маърузачи судья'))
                                    ->options(fn() => Judges::orderBy('last_name')
                                        ->get()
                                        ->mapWithKeys(fn($j) => [$j->id => $j->full_name])
                                        ->all()
                                    )
                                    ->searchable()
                                    ->preload()
                                    // 🔥 MANA SHU JOY MUHIM (EDIT PAYTI UCHUN)
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $t1 = \App\Models\TaftishOne::where('proceeding_id', $record->id)->first();

                                        if ($t1 && $t1->ac_judge_a_id) {
                                            $component->state($t1->ac_judge_a_id);
                                        }
                                    })
                                    ->rules(['different:t1_judge_b_id', 'different:t1_judge_c_id']),

                                Select::make('ac_judge_b_id')
                                    ->label(__('messages.Раислик этувчи'))
                                    ->dehydrated(true)
                                    ->options(fn() => Judges::orderBy('last_name')->get()->mapWithKeys(fn($j) => [$j->id => $j->full_name])->all())
                                    ->searchable()->preload()
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $t1 = \App\Models\TaftishOne::where('proceeding_id', $record->id)->first();

                                        if ($t1 && $t1->ac_judge_a_id) {
                                            $component->state($t1->ac_judge_b_id);
                                        }
                                    })
                                    ->rules(['different:t1_judge_a_id', 'different:t1_judge_c_id']),

                                Select::make('ac_judge_c_id')
                                    ->label(__('messages.Хайъат судьяси'))
                                    ->dehydrated(true)
                                    ->options(fn() => Judges::orderBy('last_name')->get()->mapWithKeys(fn($j) => [$j->id => $j->full_name])->all())
                                    ->searchable()->preload()
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $t1 = \App\Models\TaftishOne::where('proceeding_id', $record->id)->first();

                                        if ($t1 && $t1->ac_judge_a_id) {
                                            $component->state($t1->ac_judge_c_id);
                                        }
                                    })
                                    ->rules(['different:t1_judge_a_id', 'different:t1_judge_b_id']),


                                Select::make('t1_fi_instance_id')
                                    ->label(__('messages.1-Инс.тақдири'))
                                    ->hidden(fn($record) => !in_array($record?->appealCassation?->kind, ['appeal', 'cassation'])
                                    )
                                    ->dehydrated(true)
                                    ->options(
                                        \App\Models\Instance::orderBy('name')->pluck('name', 'id')
                                    )
                                    ->live()
                                    ->afterStateUpdated(fn($state, $set) => $set('t1_fi_reason_id', null)
                                    ),

                                Select::make('t1_fi_reason_id')
                                    ->label(__('messages.1-инс.Cабаб'))
                                    ->hidden(fn($record) => !in_array($record?->appealCassation?->kind, ['appeal', 'cassation'])
                                    )
                                    ->dehydrated(true)
                                    ->options(fn(Get $get) => $get('t1_fi_instance_id')
                                        ? \App\Models\Reason::where(
                                            'instances_id',
                                            $get('t1_fi_instance_id')
                                        )
                                            ->orderBy('name')
                                            ->get(['id', 'name', 'score'])
                                            ->mapWithKeys(fn($r) => [
                                                $r->id => "{$r->name} — {$r->score}"
                                            ])
                                            ->all()
                                        : []
                                    )
                                    ->live(),
                                Select::make('t1_ac_instance_id')
                                    ->label('Appeal / Cassation instansiyasi')
                                    ->hidden(fn($record) => !in_array($record?->appealCassation?->kind, ['appeal', 'cassation'])
                                    )
                                    ->dehydrated(true)
                                    ->options(
                                        \App\Models\Instance::orderBy('name')->pluck('name', 'id')
                                    )
                                    ->live()
                                    ->afterStateUpdated(fn($state, $set) => $set('t1_ac_reason_id', null)
                                    ),

                                Select::make('t1_ac_reason_id')
                                    ->label('Appeal / Cassation sababi')
                                    ->hidden(fn($record) => !in_array($record?->appealCassation?->kind, ['appeal', 'cassation'])
                                    )
                                    ->dehydrated(true)
                                    ->options(fn(Get $get) => $get('t1_ac_instance_id')
                                        ? \App\Models\Reason::where(
                                            'instances_id',
                                            $get('t1_ac_instance_id')
                                        )
                                            ->orderBy('name')
                                            ->get(['id', 'name', 'score'])
                                            ->mapWithKeys(fn($r) => [
                                                $r->id => "{$r->name} — {$r->score}"
                                            ])
                                            ->all()
                                        : []
                                    )
                                    ->live(),
                                FileUpload::make('t1_file_path')
                                    ->label('Файл бириктириш')
                                    ->disk('public')->directory('taftish1')
                                    ->disabled(function ($record) {
                                        if (!$record) return false;
                                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                                        if (!$ac) return false;
                                        return TaftishTwo::where('appeal_cassation_id', $ac->id)->exists();
                                    })
                                    ->preserveFilenames()
                                    ->columnSpanFull(),
                            ]),
                        ])
                            ->disabled(fn(?Model $record) => !in_array($record?->appealCassation?->kind, ['appeal', 'cassation'])
                            ),
                        View::make('components.first-instance')
                            ->viewData(function (Get $get, ?Proceeding $record) {
                                if (!$record) {
                                    return ['record' => null, 'judges' => null, 'appeal' => null, 'audit1' => null];
                                }
                                $record->loadMissing([
                                    'jobCategory',
                                    'typeOfDecision',
                                    'judges.judges_stages.court_type',
                                    'judges.judges_stages.position',
                                    'appeal.region',
                                    'appeal.reason',
                                    'appeal.instance',
                                ]);

                                return [
                                    'record' => $record,
                                    'judges' => $record->judges ?? null,
                                    'appeal' => $record->appelationData ?? null,
                                    'audit1' => $record->auditFirstData ?? null,
                                ];
                            }),

                    ]),

                    /* Тафтиш-2 */
                    Tab::make('Тафтиш (Олий-суд)')->schema([
                        Section::make()->schema([
                            Grid::make(4)->schema([
                                DatePicker::make('decided_at')
                                    ->label(__('messages.Кўрилган сана'))
                                    ->native(false)
                                    ->format('Y-m-d')
                                    ->displayFormat('d.m.Y')
                                    ->dehydrated(true),

                                Select::make('t2_judge_a_id')
                                    ->label(__('messages.Маърузачи судья'))
                                    ->options(fn() => Judges::orderBy('last_name')->get()->mapWithKeys(fn($j) => [$j->id => $j->full_name])->all())
                                    ->searchable()
                                    ->preload(),


                                Select::make('t2_judge_b_id')
                                    ->label(__('messages.Раислик этувчи'))
                                    ->options(fn() => Judges::orderBy('last_name')->get()->mapWithKeys(fn($j) => [$j->id => $j->full_name])->all())
                                    ->searchable()
                                    ->preload(),

                                Select::make('t2_judge_c_id')
                                    ->label(__('messages.Хайъат судьяси'))
                                    ->options(fn() => Judges::orderBy('last_name')->get()->mapWithKeys(fn($j) => [$j->id => $j->full_name])->all())
                                    ->searchable()
                                    ->preload(),
                                Select::make('t2_fi_instance_id')
                                    ->label(__('messages.1-Инс.тақдири'))
                                    ->dehydrated(true)
                                    ->options(fn() => Instance::orderBy('name')->pluck('name', 'id')->all())
                                    ->reactive()
                                    ->afterStateUpdated(fn($state, Set $set) => $set('t2_fi_reason_id', null)),

                                Select::make('t2_fi_reason_id')
                                    ->label(__('messages.1-инс.Cабаб'))
                                    ->dehydrated(true)
                                    ->options(function (Get $get) {
                                        $inst = $get('t2_fi_instance_id');
                                        if (!$inst) return [];

                                        return Reason::where('instances_id', $inst)
                                            ->orderBy('name')
                                            ->get(['id', 'name', 'score'])
                                            ->mapWithKeys(fn($r) => [
                                                $r->id => "{$r->name} — {$r->score} бал",
                                            ])
                                            ->all();
                                    })
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, Set $set) {
                                        $score = (int)(Reason::whereKey($state)->value('score') ?? 0);
                                        $set('t2_fi_applied_score', $score);
                                    }),
                                Select::make('ac_panel_instance_id')
                                    ->label('Апп.Тақдири')
                                    ->options(fn() => Instance::orderBy('name')->pluck('name', 'id')->all())
                                    ->reactive()
                                    ->afterStateUpdated(fn($state, Set $set) => $set('ac_panel_reason_id', null)),

                                Select::make('ac_panel_reason_id')
                                    ->label('Апп.Сабаб')
                                    ->options(function (Get $get) {
                                        $inst = $get('ac_panel_instance_id');
                                        if (!$inst) return [];

                                        return Reason::where('instances_id', $inst)
                                            ->orderBy('name')
                                            ->get(['id', 'name', 'score'])
                                            ->mapWithKeys(fn($r) => [
                                                $r->id => "{$r->name} — {$r->score} бал",
                                            ])
                                            ->all();
                                    })
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, Set $set) {
                                        $score = (int)(Reason::whereKey($state)->value('score') ?? 0);
                                        $set('ac_panel_applied_score', $score);
                                    }),
                                Select::make('t1_panel_instance_id')
                                    ->label('Таф-1.Тақдири')
                                    ->options(fn() => Instance::orderBy('name')->pluck('name', 'id')->all())
                                    ->reactive()
                                    ->dehydrateStateUsing(fn($state) => $state !== null ? (int)$state : null
                                    )
                                    ->afterStateUpdated(fn($state, Set $set) => $set('t1_panel_reason_id', null)
                                    ),

                                Select::make('t1_panel_reason_id')
                                    ->label('Таф-1.Сабаб')
                                    ->options(function (Get $get) {
                                        $inst = (int)($get('t1_panel_instance_id') ?? 0);
                                        if (!$inst) return [];

                                        return Reason::where('instances_id', $inst)
                                            ->orderBy('name')
                                            ->get(['id', 'name', 'score'])
                                            ->mapWithKeys(fn($r) => [
                                                $r->id => "{$r->name} — {$r->score} бал",
                                            ])
                                            ->all();
                                    })
                                    ->reactive()
                                    ->dehydrateStateUsing(fn($state) => $state !== null ? (int)$state : null
                                    )
                                    ->afterStateUpdated(function ($state, Set $set) {
                                        $score = (int)(Reason::whereKey($state)->value('score') ?? 0);
                                        $set('t1_panel_applied_score', $score);
                                    }),
                            ]),
                            FileUpload::make('t2_file_path')
                                ->label('Файл бириктириш')
                                ->disk('public')->directory('taftish2')
                                ->preserveFilenames()
                                ->maxSize(10240)
                                ->columnSpanFull(),
                        ]),
                        View::make('components.first-instance')
                            ->viewData(function (Get $get, ?Proceeding $record) {
                                if (!$record) {
                                    return ['record' => null, 'judges' => null, 'appeal' => null, 'audit1' => null];
                                }
                                $record->loadMissing([
                                    'jobCategory',
                                    'typeOfDecision',
                                    'judges.judges_stages.court_type',
                                    'judges.judges_stages.position',
                                    'appeal.region',
                                    'appeal.reason',
                                    'appeal.instance',
                                ]);

                                return [
                                    'record' => $record,
                                    'judges' => $record->judges ?? null,
                                    'appeal' => $record->appelationData ?? null,
                                    'audit1' => $record->auditFirstData ?? null,
                                ];
                            }),

                    ]),

                    /* Раёсат */
                    Tab::make('Раёсат')->schema([
                        Section::make()->schema([
                            Grid::make(3)->schema([
                                DatePicker::make('presidencies_decided_at')
                                    ->label(__('messages.Кўрилган сана'))
                                    ->displayFormat('d.m.Y')
                                    ->suffixIcon('heroicon-o-calendar')
                                    ->maxDate(now())
                                    ->native(false)
                                    ->afterStateHydrated(function (DatePicker $component, $state, ?Model $record) {
                                        if (!$record) return;
                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres && $pres->presidencies_decided_at) {
                                            $component->state(
                                                \Carbon\Carbon::parse($pres->presidencies_decided_at)
                                            );
                                        }
                                    }),

                                Select::make('pres_judge_id')
                                    ->label(__('messages.Судья'))
                                    ->options(fn() => Judges::orderBy('last_name')
                                        ->get()
                                        ->mapWithKeys(fn($j) => [$j->id => $j->full_name])
                                        ->all()
                                    )
                                    ->columnSpan(2)
                                    ->searchable()
                                    ->preload()
                                    ->dehydrated(true)
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();

                                        if ($pres && $pres->judge_id) {
                                            $component->state($pres->judge_id);
                                        }
                                    }),
                            ]),
                            Grid::make(4)->schema([

                                /* =========================================================
                                 * 1️⃣ PRES → AC INSTANCE
                                 * ========================================================= */
                                Select::make('pres_ac_instance_id')
                                    ->label(__('messages.1-Инс.тақдири'))
                                    ->options(fn() => Instance::pluck('name', 'id')->all())
                                    ->live()
                                    ->dehydrated(true)
                                    ->afterStateUpdated(fn($state, Set $set) => $set('pres_ac_reason_id', null))
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres?->ac_instance_id) {
                                            $component->state($pres->ac_instance_id);
                                        }
                                    }),

                                /* =========================================================
                                 * 2️⃣ PRES → AC REASON
                                 * ========================================================= */
                                Select::make('pres_ac_reason_id')
                                    ->label('Сабаб')
                                    ->options(function (Get $get) {
                                        $inst = $get('pres_ac_instance_id');
                                        if (!$inst) return [];

                                        return Reason::where('instances_id', $inst)
                                            ->orderBy('name')
                                            ->get(['id', 'name', 'score'])
                                            ->mapWithKeys(fn($r) => [
                                                $r->id => "{$r->name} — {$r->score} бал"
                                            ])
                                            ->all();
                                    })
                                    ->live()
                                    ->dehydrated(true)
                                    ->afterStateUpdated(fn($state, Set $set) => $set('pres_ac_applied_score', (int)(Reason::whereKey($state)->value('score') ?? 0))
                                    )
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres?->ac_reason_id) {
                                            $component->state($pres->ac_reason_id);
                                        }
                                    }),
                                Select::make('fi_instance_id')
                                    ->label('Aппеляция тақдири')
                                    ->options(fn () => Instance::pluck('name', 'id')->all())
                                    ->reactive()
                                    ->dehydrated(true)
                                    ->afterStateUpdated(fn ($state, Set $set) => $set('fi_reason_id', null))
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres?->fi_instance_id) {
                                            $component->state($pres->fi_instance_id);
                                        }
                                    }),
                                Select::make('fi_reason_id')
                                    ->label('Aппеляция сабаби')
                                    ->options(function (Get $get) {
                                        $inst = $get('fi_instance_id');
                                        if (!$inst) return [];

                                        return Reason::where('instances_id', $inst)
                                            ->orderBy('name')
                                            ->get(['id', 'name', 'score'])
                                            ->mapWithKeys(fn ($r) => [
                                                $r->id => "{$r->name} — {$r->score} бал"
                                            ])
                                            ->all();
                                    })
                                    ->reactive()
                                    ->dehydrated(true)
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres?->fi_reason_id) {
                                            $component->state($pres->fi_reason_id);
                                        }
                                    }),
                                /* =========================================================
                                 * 3️⃣ T1 INSTANCE
                                 * ========================================================= */
                                Select::make('t1_instance_id')
                                    ->label(__('Тафтиш-1 тақдири'))
                                    ->options(fn() => Instance::pluck('name', 'id')->all())
                                    ->reactive()
                                    ->dehydrated(true)
                                    ->afterStateUpdated(fn($state, Set $set) => $set('t1_reason_id', null))
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres?->t1_instance_id) {
                                            $component->state($pres->t1_instance_id);
                                        }
                                    }),

                                /* =========================================================
                                 * 4️⃣ T1 REASON
                                 * ========================================================= */
                                Select::make('t1_reason_id')
                                    ->label('Тафтиш-1 сабаби')
                                    ->options(function (Get $get) {
                                        $inst = $get('t1_instance_id');
                                        if (!$inst) return [];

                                        return Reason::where('instances_id', $inst)
                                            ->orderBy('name')
                                            ->get(['id', 'name', 'score'])
                                            ->mapWithKeys(fn($r) => [
                                                $r->id => "{$r->name} — {$r->score} бал"
                                            ])
                                            ->all();
                                    })
                                    ->reactive()
                                    ->dehydrated(true)
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres?->t1_reason_id) {
                                            $component->state($pres->t1_reason_id);
                                        }
                                    }),

                                /* =========================================================
                                 * 5️⃣ T2 INSTANCE
                                 * ========================================================= */
                                Select::make('t2_instance_id')
                                    ->label(__('Тафтиш-2 тақдири'))
                                    ->options(fn() => Instance::pluck('name', 'id')->all())
                                    ->reactive()
                                    ->dehydrated(true)
                                    ->afterStateUpdated(fn($state, Set $set) => $set('t2_reason_id', null))
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres?->t2_instance_id) {
                                            $component->state($pres->t2_instance_id);
                                        }
                                    }),

                                /* =========================================================
                                 * 6️⃣ T2 REASON
                                 * ========================================================= */
                                Select::make('t2_reason_id')
                                    ->label('Тафтиш-2 сабаби')
                                    ->options(function (Get $get) {
                                        $inst = $get('t2_instance_id');
                                        if (!$inst) return [];

                                        return Reason::where('instances_id', $inst)
                                            ->orderBy('name')
                                            ->get(['id', 'name', 'score'])
                                            ->mapWithKeys(fn($r) => [
                                                $r->id => "{$r->name} — {$r->score} бал"
                                            ])
                                            ->all();
                                    })
                                    ->reactive()
                                    ->dehydrated(true)
                                    ->afterStateHydrated(function (Select $component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres?->t2_reason_id) {
                                            $component->state($pres->t2_reason_id);
                                        }
                                    }),

                                /* =========================================================
                                 * 7️⃣ FILE
                                 * ========================================================= */
                                FileUpload::make('pres_file_path')
                                    ->label('Файл бириктириш')
                                    ->disk('public')
                                    ->directory('presidencies')
                                    ->preserveFilenames()
                                    ->maxSize(10240)
                                    ->dehydrated(true)
                                    ->afterStateHydrated(function ($component, $state, ?Model $record) {
                                        if (!$record) return;

                                        $pres = \App\Models\Presidency::where('proceeding_id', $record->id)->first();
                                        if ($pres?->file_path) {
                                            $component->state($pres->file_path);
                                        }
                                    })
                                    ->columnSpanFull(),
                            ])

                        ]),
                    ]),
                ])
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        $judgeId = $this->ownerRecord->id;
        return $table
            ->query(function () use ($judgeId) {
                return \App\Models\Proceeding::query()
                    ->where(function ($q) use ($judgeId) {

                        // --- 1-Instansiya ---
                        $q->orWhere('judge_id', $judgeId);

                        // --- Appeal / Cassation ---
                        $q->orWhereIn('id', function ($sub) use ($judgeId) {
                            $sub->select('proceeding_id')
                                ->from('appeal_cassations')
                                ->where('judge_a_id', $judgeId)
                                ->orWhere('judge_b_id', $judgeId)
                                ->orWhere('judge_c_id', $judgeId)
                                ->orWhere('rapporteur_judge_id', $judgeId);
                        });

                        // --- Taftish-1 ---
                        $q->orWhereIn('id', function ($sub) use ($judgeId) {
                            $sub->select('proceeding_id')
                                ->from('taftish_ones')
                                ->where('judge_a_id', $judgeId)
                                ->orWhere('judge_b_id', $judgeId)
                                ->orWhere('judge_c_id', $judgeId)
                                ->orWhere('rapporteur_judge_id', $judgeId);
                        });

                        // --- Taftish-2 ---
                        $q->orWhereIn('id', function ($sub) use ($judgeId) {
                            $sub->select('proceeding_id')
                                ->from('taftish_two')
                                ->where('t2_judge_a_id', $judgeId)
                                ->orWhere('t2_judge_b_id', $judgeId)
                                ->orWhere('t2_judge_c_id', $judgeId);

                        });

                        // --- Presidium ---
                        $q->orWhereIn('id', function ($sub) use ($judgeId) {
                            $sub->select('proceeding_id')
                                ->from('taftish_presidencies')
                                ->where('judge_id', $judgeId);
                        });
                    });
            })
            ->recordAction(null)
            ->defaultSort('issued_at', 'desc')
            ->columns([
                TextColumn::make('issued_at')->label(__('messages.Кўрилган сана'))->date('d.m.Y'),
                TextColumn::make('manual_number')->label('Иш рақами')->searchable()->toggleable(),
                TextColumn::make('jobCategory.name')->label('Иш тоифаси')->badge()->toggleable()->limit(40),
                TextColumn::make('typeOfDecision.name')->label('Қарор тури')->badge()->toggleable()->limit(40),
                TextColumn::make('stage')
                    ->label('Босқич')
                    ->formatStateUsing(function ($state, $record) {

                        if (!$record) return '—';

                        // PRESIDENCY birinchi tekshirilsin — zanjirdagi eng yuqori bosqich
                        $pres = Presidency::where('proceeding_id', $record->id)->first();
                        if ($pres) return 'Раёсат';

                        // T2
                        $t2 = TaftishTwo::where('proceeding_id', $record->id)->first();
                        if ($t2) return 'Тафтиш-2';

                        // AC → T1
                        $ac = AppealCassation::where('proceeding_id', $record->id)->first();
                        if ($ac) {
                            $t1 = TaftishOne::where('appeal_cassation_id', $ac->id)->first();
                            if ($t1) return 'Тафтиш-1';

                            return $ac->kind === 'appeal'
                                ? 'Апелляция'
                                : 'Кассация';
                        }

                        return 'Биринчи инстанция';
                    })
                    ->badge()
                    ->color(function ($state, $record) {
                        $label = \Illuminate\Support\Str::lower(($record->stage ?? ''));
                        return match (true) {
                            str_contains($label, 'райосат') => 'danger',
                            str_contains($label, 'тафтиш-2') => 'danger',
                            str_contains($label, 'тафтиш-1') => 'warning',
                            str_contains($label, 'апел') || str_contains($label, 'касса') => 'info',
                            default => 'success',
                        };
                    })
                    ->toggleable(),

            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label(__('messages.Қарор қўшиш'))
                    ->color('primary')
                    ->size('sm')
                    ->icon('heroicon-o-plus-circle')
                    ->outlined()
                    ->modalWidth('7xl')
                    ->modalHeading(function ($livewire) {
                        $judge = $livewire->ownerRecord;

                        if (!$judge) {
                            return ' маълумоти топилмади';
                        }

                        $fullName = e($judge->middle_name . ' ' . $judge->first_name . ' ' . $judge->last_name);
                        $position = optional(optional($judge->establishment)->position)->name ?? 'Лавозим номаълум';

                        $imageUrl = $judge->image
                            ? asset('storage/' . $judge->image)
                            : asset('image/default-avatar.png');

                        return new \Illuminate\Support\HtmlString(<<<HTML
                <div class="flex items-center space-x-4 mt-2 mb-2">
                    <img src="{$imageUrl}" class="w-16 h-16 rounded-full border object-cover" alt="Sudya rasmi">
                    <div>
                        <div class="text-lg font-semibold ml-2">{$fullName}</div>
                        <div class="text-sm text-gray-500 ml-2">{$position}</div>
                    </div>
                </div>
            HTML
                        );
                    })
                    ->form(function (RelationManager $livewire) {
                        $j = $livewire->getOwnerRecord();

                        return [
                            Grid::make(4)->schema([
                                TextInput::make('issued_at')
                                    ->label(__('messages.Хужжат кўрилган сана'))
                                    ->placeholder('15.11.2023')
                                    ->mask('99.99.9999')               // 🔥 sana ko‘rinishi
                                    ->suffixIcon('heroicon-o-calendar')// 📅 datega o‘xshaydi
                                    ->rule('date_format:d.m.Y')
                                    ->dehydrateStateUsing(function ($state) {
                                        if (!$state) return null;
                                        return \Carbon\Carbon::createFromFormat('d.m.Y', $state)->format('Y-m-d');
                                    })
                                    ->formatStateUsing(function ($state) {
                                        if (!$state) return null;
                                        return Carbon::parse($state)->format('d.m.Y');
                                    })
                                    ->required(),

                                TextInput::make('auto_judge_name')->label(__('messages.Судья'))->readOnly()->dehydrated(true)
                                    ->afterStateHydrated(function (TextInput $c) use ($j) {
                                        $full = trim(($j->middle_name ?? '') . ' ' . ($j->first_name ?? '') . ' ' . ($j->last_name ?? ''));
                                        $c->state($full ?: '-');
                                    })->required(),

                                TextInput::make('auto_court_name')->label(__('messages.Суд номи'))->readOnly()->dehydrated(true)
                                    ->afterStateHydrated(function (TextInput $c) use ($j) {
                                        $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                        $c->state($st?->court_names?->name ?? '-');
                                    })->required(),

                                TextInput::make('auto_court_specialty')->label(__('messages.Суд ихтисослиги'))->readOnly()->dehydrated(true)
                                    ->afterStateHydrated(function (TextInput $c) use ($j) {
                                        $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                        $c->state($st?->court_specialty?->name ?? '-');
                                    })->required(),

                                TextInput::make('auto_court_type')->label(__('messages.Суд тури'))->readOnly()->dehydrated(true)
                                    ->afterStateHydrated(function (TextInput $c) use ($j) {
                                        $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                        $c->state($st?->court_type?->name ?? '-');
                                    })->required(),

                                TextInput::make('auto_position_category')->label(__('messages.Лавозим тоифаси'))->readOnly()->dehydrated(true)
                                    ->afterStateHydrated(function (TextInput $c) use ($j) {
                                        $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                        $c->state($st?->position_category?->name ?? '-');
                                    })->required(),

                                TextInput::make('auto_region')->label('Худуд')->readOnly()->dehydrated(true)
                                    ->afterStateHydrated(function (TextInput $c) use ($j) {
                                        $st = Judges_Stages::where('judge_id', $j->id)->where('is_judge_stage', 1)->latest('start_date')->first();
                                        $c->state($st?->region?->name ?? '-');
                                    })->required(),

                                TextInput::make('manual_number')->label(__('messages.Иш рақами'))->required(),

                                Select::make('job_category_id')->label('Иш тоифаси')
                                    ->relationship('jobCategory', 'name')->searchable()->preload()->required()->reactive(),

                                Select::make('type_of_decision_id')->label(__('messages.Суд қарор тури'))
                                    ->options(fn(Get $get) => TypeOfDecision::where('job_category_id', $get('job_category_id'))->orderBy('name')->pluck('name', 'id'))
                                    ->disabled(fn(Get $get) => blank($get('job_category_id')))
                                    ->required()
                                    ->reactive(),

                                Grid::make(2)->schema([
                                    Textarea::make('parties')->label(__('messagesТарафлар'))->rows(3)
                                        ->required(),
                                    Textarea::make('summary')->label(__('messages.Иш мазмуни'))->rows(3),
                                ])->columnSpanFull(),

                                FileUpload::make('file')->label('Fayl briktirish')
                                    ->disk('public')->directory('proceedings')
                                    ->required()
                                    ->preserveFilenames()->maxSize(10240)
                                    ->acceptedFileTypes(['application/judges', 'image/*'])
                                    ->columnSpanFull(),
                            ]),
                        ];
                    })
                    ->mutateFormDataUsing(function (array $data, RelationManager $livewire) {
                        $judge = $livewire->getOwnerRecord();
                        $st = Judges_Stages::where('judge_id', $judge->id)->where('is_judge_stage', 1)->latest('start_date')->first();

                        $data['id'] = (string)Str::uuid();
                        $data['judge_id'] = $judge->id;
                        $data['stage'] = 'first';
                        $data['auto_judge_name'] = $data['auto_judge_name'] ?? trim(($judge->middle_name ?? '') . ' ' . ($judge->first_name ?? '') . ' ' . ($judge->last_name ?? '')) ?: '-';
                        $data['auto_court_name'] = $data['auto_court_name'] ?? ($st?->court_names?->name ?? '-');
                        $data['auto_court_specialty'] = $data['auto_court_specialty'] ?? ($st?->court_specialty?->name ?? '-');
                        $data['auto_court_type'] = $data['auto_court_type'] ?? ($st?->court_type?->name ?? '-');
                        $data['auto_position_category'] = $data['auto_position_category'] ?? ($st?->position_category?->name ?? '-');
                        $data['auto_region'] = $data['auto_region'] ?? ($st?->region?->name ?? '-');
                        $data['parties'] = $data['parties'] ?? '';
                        $data['summary'] = $data['summary'] ?? '';

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label('1-исн. Кўриш')
                    ->visible(fn(Proceeding $record, $livewire) => $record->judge_id === $livewire->getOwnerRecord()->id
                    )
                    ->button()->outlined()->size('xs')
                    ->modalWidth('7xl')
                    ->modalHeading(function ($livewire) {
                        $judge = $livewire->ownerRecord;

                        if (!$judge) {
                            return 'Sudya ma\'lumoti topilmadi';
                        }

                        $fullName = e($judge->middle_name . ' ' . $judge->first_name . ' ' . $judge->last_name);
                        $position = optional(optional($judge->establishment)->position)->name ?? 'Lavozim noma\'lum';

                        $imageUrl = $judge->image
                            ? asset('storage/' . $judge->image)
                            : asset('image/default-avatar.png');

                        return new \Illuminate\Support\HtmlString(<<<HTML
                <div class="flex items-center space-x-4 mt-2 mb-2">
                    <img src="{$imageUrl}" class="w-16 h-16 rounded-full border object-cover" alt="Sudya rasmi">
                    <div>
                        <div class="text-lg font-semibold ml-2">{$fullName}</div>
                        <div class="text-sm text-gray-500 ml-2">{$position}</div>
                    </div>
                </div>
            HTML
                        );
                    })
                    ->mutateRecordDataUsing(function (array $data, Proceeding $record) {
                        // T2 preload
                        if ($acForT2 = AppealCassation::where('proceeding_id', $record->id)->first()) {
                            if ($t2 = TaftishTwo::where('appeal_cassation_id', $acForT2->id)->first()) {

                                $data['decided_at'] = optional($t2->decided_at)?->format('Y-m-d');

                                $data['t2_judge_a_id'] = $t2->t2_judge_a_id;
                                $data['t2_judge_b_id'] = $t2->t2_judge_b_id;
                                $data['t2_judge_c_id'] = $t2->t2_judge_c_id;

                                $data['t2_fi_instance_id'] = $t2->fi_instance_id;
                                $data['t2_fi_reason_id'] = $t2->fi_reason_id;

                                $data['ac_panel_instance_id'] = $t2->ac_instance_id;
                                $data['ac_panel_reason_id'] = $t2->ac_reason_id;

                                // 🔥 MANA SHU YETISHMAYOTGAN EDI
                                $data['t1_panel_instance_id'] = $t2->t1_instance_id;
                                $data['t1_panel_reason_id'] = $t2->t1_reason_id;

                                $data['t2_file_path'] = $t2->file_path;
                            }
                        }

                        // Appeal preload
                        if ($ap = AppealCassation::where('proceeding_id', $record->id)->where('kind', 'appeal')->first()) {
                            $data['appeal'] = [
                                'heard_at' => optional($ap->heard_at)?->format('Y-m-d'),
                                'region_id' => $ap->region_id,
                                'instance_id' => $ap->instance_id,
                                'reason_id' => $ap->reason_id,
                                'judge_a_id' => $ap->judge_a_id,
                                'judge_b_id' => $ap->judge_b_id,
                                'judge_c_id' => $ap->judge_c_id,
                                'rapporteur_judge_id' => $ap->rapporteur_judge_id,
                                'applied_score' => (int)$ap->applied_score,
                            ];
                        }

                        // Cassation preload
                        if ($cs = AppealCassation::where('proceeding_id', $record->id)->where('kind', 'cassation')->first()) {
                            $data['cassation'] = [
                                'heard_at' => optional($cs->heard_at)?->format('Y-m-d'),
                                'region_id' => $cs->region_id,
                                'instance_id' => $cs->instance_id,
                                'reason_id' => $cs->reason_id,
                                'judge_a_id' => $cs->judge_a_id,
                                'judge_b_id' => $cs->judge_b_id,
                                'judge_c_id' => $cs->judge_c_id,
                                'rapporteur_judge_id' => $cs->rapporteur_judge_id,
                                'applied_score' => (int)$cs->applied_score,
                            ];
                        }

                        // T1 preload
                        if ($t1 = TaftishOne::where('proceeding_id', $record->id)->first()) {
                            $data['t1_decided_at'] = optional($t1->decided_at)?->format('Y-m-d');
                            $data['t1_judge_a_id'] = $t1->judge_a_id;
                            $data['t1_judge_b_id'] = $t1->judge_b_id;
                            $data['t1_judge_c_id'] = $t1->judge_c_id;
                            $data['t1_applied_score_preview'] = $t1->t1_applied_score_preview;
                            $data['t1_fi_instance_id'] = $t1->fi_instance_id;
                            $data['t1_fi_reason_id'] = $t1->fi_reason_id;
                            $data['t1_ac_instance_id'] = $t1->ac_instance_id;
                            $data['t1_ac_reason_id'] = $t1->ac_reason_id;
                            $data['t1_file_path'] = $t1->file_path;
                        }
                        return $data;


                    })
                    ->after(function (Tables\Actions\EditAction $action, Proceeding $record, array $data) {
                        // 1) AC: Appeal / Cassation
                        $appeal = data_get($data, 'appeal', []);
                        $cassation = data_get($data, 'cassation', []);

                        $filledAppeal = filled($appeal['reason_id'] ?? null) || filled($appeal['heard_at'] ?? null);
                        $filledCassation = filled($cassation['reason_id'] ?? null) || filled($cassation['heard_at'] ?? null);

                        if ($filledAppeal && $filledCassation) {
                            throw \Illuminate\Validation\ValidationException::withMessages([
                                'appeal.reason_id' => 'Апелляция ёки Кассациядан фақат бири тўлдорилсин.',
                                'cassation.reason_id' => 'Апелляция ёки Кассациядан фақат бири тўлдорилсин.',
                            ]);
                        }

                        if ($filledAppeal) {
                            $hasCassation = AppealCassation::where('proceeding_id', $record->id)->where('kind', 'cassation')->exists();
                            if ($hasCassation) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'appeal.reason_id' => 'Бу иш бўйича Кассация аллақачон бор — Апелляция киритиб бўлмайди.',
                                ]);
                            }
                            ProceedingScoring::saveAC($record, 'appeal', $appeal);
                        }

                        if ($filledCassation) {
                            $hasAppeal = AppealCassation::where('proceeding_id', $record->id)->where('kind', 'appeal')->exists();
                            if ($hasAppeal) {
                                throw \Illuminate\Validation\ValidationException::withMessages([
                                    'cassation.reason_id' => 'Бу иш бўйича Апелляция аллақачон бор — Кассация киритиб бўлмайди.',
                                ]);
                            }
                            ProceedingScoring::saveAC($record, 'cassation', $cassation);
                        }

                        // 2) Taftish-1
                        $t1Payload = [
                            'decided_at' => $data['t1_decided_at'] ?? null,

                            'judge_a_id' => $data['t1_judge_a_id'] ?? null,
                            'judge_b_id' => $data['t1_judge_b_id'] ?? null,
                            'judge_c_id' => $data['t1_judge_c_id'] ?? null,

                            'ac_judge_a_id' => $data['ac_judge_a_id'] ?? null,
                            'ac_judge_b_id' => $data['ac_judge_b_id'] ?? null,
                            'ac_judge_c_id' => $data['ac_judge_c_id'] ?? null,

                            'fi_instance_id' => $data['t1_fi_instance_id'] ?? null,
                            'fi_reason_id' => $data['t1_fi_reason_id'] ?? null,
                            'ac_instance_id' => $data['t1_ac_instance_id'] ?? null,
                            'ac_reason_id' => $data['t1_ac_reason_id'] ?? null,
                            'file_path' => $data['t1_file_path'] ?? null,
                        ];
                        $hasAnyT1 = collect($t1Payload)->filter(fn($v) => !is_null($v) && $v !== '')->isNotEmpty();
                        if ($hasAnyT1) {
                            ProceedingScoring::saveT1($record, $t1Payload);
                        }

                        // 3) Taftish-2
                        $t2Payload = [
                            // umumiy
                            'decided_at' => $data['decided_at'] ?? null,

                            // ========= 1-INSTANSIYA (T2 orqali qayta baholash) =========
                            'fi_instance_id' => $data['t2_fi_instance_id'] ?? null,
                            'fi_reason_id' => $data['t2_fi_reason_id'] ?? null,

                            // ========= APELLATION / CASSATION PANEL =========
                            'ac_instance_id' => $data['ac_panel_instance_id'] ?? null,
                            'ac_reason_id' => $data['ac_panel_reason_id'] ?? null,

                            // ========= TAFTISH-1 PANEL (refund uchun) =========
                            't1_instance_id' => $data['t1_panel_instance_id'] ?? null,
                            't1_reason_id' => $data['t1_panel_reason_id'] ?? null,

                            // ========= TAFTISH-2 PANEL JUDGES =========
                            'judge_a_id' => $data['t2_judge_a_id'] ?? null,
                            'judge_b_id' => $data['t2_judge_b_id'] ?? null,
                            'judge_c_id' => $data['t2_judge_c_id'] ?? null,

                            // ========= FILE =========
                            'file_path' => $data['t2_file_path'] ?? null,
                        ];
                        $hasAnyT2 = collect($t2Payload)->filter(fn($v) => $v !== null && $v !== '')->isNotEmpty();
                        if ($hasAnyT2) {
                            ProceedingScoring::saveT2($record, $t2Payload);
                        }

                        // 4) Rayosat (yakuniy bosqich)
                        $pres = [
                            'presidencies_decided_at' => $data['presidencies_decided_at'] ?? null,
                            'pres_ac_instance_id' => $data['pres_ac_instance_id'] ?? null,
                            'pres_ac_reason_id' => $data['pres_ac_reason_id'] ?? null,
                            'pres_file_path' => $data['pres_file_path'] ?? null,
                        ];
                        $hasPres = collect($pres)->filter(fn($v) => !is_null($v) && $v !== '')->isNotEmpty();
                        if ($hasPres) {
                            ProceedingScoring::savePresidency($record, $data);
                        }
                    }),


                Tables\Actions\DeleteAction::make()
                    ->label('Ўчириш')
                    ->visible(fn(Proceeding $record, $livewire) => $record->judge_id === $livewire->getOwnerRecord()->id
                    )
                    ->button()->outlined()->size('xs')
                    ->requiresConfirmation()
                    ->modalHeading('Охирги натижани қайтариб, бутун ишни ўчириш')
                    ->action(function (\App\Models\Proceeding $record) {
                        \App\Services\ProceedingScoring::deleteProceeding($record);

                        \Filament\Notifications\Notification::make()
                            ->title('Иш тўлиқ ўчирилди ва барча баллар қайтарилди')
                            ->success()
                            ->send();
                    })
            ])
            ->filters([
                Filter::make('participation')
                    ->form([
                        \Filament\Forms\Components\Select::make('type')
                            ->options([
                                'own' => 'Ўз ишлари',
                                'participant' => 'Қатнашган ишлар',
                            ])
                            ->default('own'),
                    ])
                    ->query(function ($query, array $data) {
                        $judgeId = $this->ownerRecord->id;

                        if (($data['type'] ?? 'own') === 'participant') {
                            $query
                                ->where('judge_id', '!=', $judgeId)
                                ->whereIn('id', function ($sub) use ($judgeId) {
                                    $sub->select('proceeding_id')
                                        ->from('appeal_cassations')
                                        ->where('judge_a_id', $judgeId)
                                        ->orWhere('judge_b_id', $judgeId)
                                        ->orWhere('judge_c_id', $judgeId)
                                        ->orWhere('rapporteur_judge_id', $judgeId);
                                });
                        } else {
                            $query->where('judge_id', $judgeId);
                        }
                    }),
            ]);

    }

    private function hasStage(string $type): bool
    {
        $judgeId = $this->ownerRecord->id;

        return match ($type) {
            'appeal' => AppealCassation::where('kind', 'appeal')
                ->where(fn($q) => $q
                    ->where('judge_a_id', $judgeId)
                    ->orWhere('judge_b_id', $judgeId)
                    ->orWhere('judge_c_id', $judgeId)
                    ->orWhere('rapporteur_judge_id', $judgeId)
                )->exists(),

            'cassation' => AppealCassation::where('kind', 'cassation')
                ->where(fn($q) => $q
                    ->where('judge_a_id', $judgeId)
                    ->orWhere('judge_b_id', $judgeId)
                    ->orWhere('judge_c_id', $judgeId)
                    ->orWhere('rapporteur_judge_id', $judgeId)
                )->exists(),

            'taftish1' => TaftishOne::where(fn($q) => $q
                ->where('judge_a_id', $judgeId)
                ->orWhere('judge_b_id', $judgeId)
                ->orWhere('judge_c_id', $judgeId)
            )->exists(),

            'taftish2' => TaftishOne::where(fn($q) => $q
                ->where('judge_a_id', $judgeId)
                ->orWhere('judge_b_id', $judgeId)
                ->orWhere('judge_c_id', $judgeId)
            )->exists(),

            'taftish3' => Presidency::where(fn($q) => $q
                ->where('judge_a_id', $judgeId)
                ->orWhere('judge_b_id', $judgeId)
                ->orWhere('judge_c_id', $judgeId)
            )->exists(),

            default => false,
        };
    }

    public static function getRelations(): array
    {
        return [
            BonusRelationManager::class,  // bu o‘zining ishlari
        ];
    }
}
