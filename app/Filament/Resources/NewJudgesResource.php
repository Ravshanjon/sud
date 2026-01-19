<?php

namespace App\Filament\Resources;

use App\Filament\Imports\JudgesImporter;
use App\Filament\Resources\JudgesResource\Pages;
use App\Filament\Resources\JudgesResource\RelationManagers\BonusRelationManager;
use App\Filament\Resources\JudgesResource\RelationManagers\ProceedingsRelationManager;
use App\Models\AppliedPenalty;
use App\Models\Establishment;
use App\Models\JudgeRatingHistory;
use App\Models\Judges_Stages;
use App\Models\RatingSetting;
use Carbon\Carbon;
use Closure;
use Filament\Forms\Components\Placeholder;
use Filament\Infolists;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\ViewEntry;
use Filament\Infolists\Infolist;
use App\Models\Judges;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Tabs\Tab;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Infolists\Components\Fieldset;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use League\CommonMark\Extension\Table\TableSection;
use PhpOffice\PhpWord\Shared\Text;
use PrintFilament\Print\Infolists\Components\PrintComponent;
use Spatie\SimpleExcel\SimpleExcelReader;

class NewJudgesResource extends Resource
{

    protected static ?string $model = Judges::class;
    protected static ?string $pluralModelLabel = "Sudyalar";

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string $view = 'filament.pages.all-judges';
    protected static ?string $slug = 'all-judges';
    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        if (request()->routeIs('filament.admin.resources.judges.edit')) {
            return parent::getEloquentQuery();
        }
        $regionId = $user->regions_id;
        $courtTypeId = $user->judge?->establishment?->court_type_id;
        $positionCategoryId = $user->judge?->establishment?->position_category_id;
        $courtSpecialtyId = $user->judge?->establishment?->court_specialty_id;
        $typeOfUserId = $user->type_of_users_id;
        $judgeId = $user->judge_id;


        $latestJudgeStage = DB::table('judges_stages as s')
            ->select('s.judge_id', DB::raw('MAX(s.start_date) as max_start'))
            ->where('s.is_judge_stage', 1)
            ->groupBy('s.judge_id');
        // HAR DOIM JOINLAR BO‘LSIN


        $query = parent::getEloquentQuery()
            ->leftJoinSub($latestJudgeStage, 'ls', function ($join) {
                $join->on('ls.judge_id', '=', 'judges.id');
            })
            ->leftJoin('judges_stages as js', function ($join) {
                $join->on('js.judge_id', '=', 'judges.id')
                    ->on('js.start_date', '=', 'ls.max_start');
            })
            ->where(function ($q) {
                $q
                    // 🔹 sudyalik stage YO‘Q → qolsin
                    ->whereNull('ls.judge_id')

                    // 🔹 yoki sudyalik stage bor, lekin muddati tugamagan
                    ->orWhere(function ($q2) {
                        $q2->whereNull('js.end_date')
                            ->orWhere('js.end_date', '>', now());
                    });
            })
            ->leftJoin('establishments', 'judges.establishment_id', '=', 'establishments.id')
            ->select('judges.*', 'establishments.number_state as est_number')
            ->orderByRaw('COALESCE(establishments.number_state, 999999) ASC');

        if ($user->hasRole('malaka')) {
            return $query->where('establishments.region_id', $regionId);
        }
        // 👨‍⚖️ Faqat sudyalar uchun
        if ($user->hasRole('judges')) {
            $judgeId = $user->judge_id;                            // 🔑 faqat o'zini ko'rsatish uchun
            $typeOfUserId = $user->type_of_users_id ?? null;
            $courtTypeId = $user->judge?->establishment?->court_type_id;
            $courtSpecialtyId = $user->judge?->establishment?->court_specialty_id;
            $positionCategoryId = $user->position_categories_id;
            $regionId = $user->regions_id;

            // 1) OLIY SUD RAISI – butun Oliy sud bo‘yicha (court_type_id = 1)
            if (is_null($regionId) && $courtTypeId == 1 && $positionCategoryId === 1) {
                return $query->where('establishments.court_type_id', 1);
            }

            // 2) OLIY SUD RAIS O‘RINBOSARI – yo‘nalish bo‘yicha (Жиноят, Фуқаролик...)
            if (is_null($regionId) && $courtTypeId == 1 && $positionCategoryId === 3 && $courtSpecialtyId) {
                return $query
                    ->where('establishments.court_type_id', 1)
                    ->where('establishments.court_specialty_id', $courtSpecialtyId);
            }

            // 3) Viloyat / tuman RAIS (type_of_users_id == 2 deb faraz qildik)
            if ($positionCategoryId === 1 && $typeOfUserId == 2 && $regionId) {
                return $query
                    ->where('establishments.region_id', $regionId);
            }

            // 4) Viloyat / tuman RAIS O‘RINBOSARI
            if ($positionCategoryId === 3 && $regionId) {
                $query->where('establishments.region_id', $regionId);

                if ($courtSpecialtyId) {
                    $query->where('establishments.court_specialty_id', $courtSpecialtyId);
                }

                return $query;
            }

            // 5) Oddiy sudya – faqat o'zini ko‘radi
            if ($judgeId) {
                return $query->where('judges.id', $judgeId);
            }

            // 6) Fallback – hech narsa ko‘rsatmaslik (istasa)
            return $query->whereRaw('1 = 0');
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('Умумий маълумотлари')
                    ->tabs([

                        Tab::make(__('messages.judge_info'))->schema([
                            Grid::make(4)->schema([
                                FileUpload::make('image')
                                    ->disk('public')
                                    ->imageEditor()
                                    ->directory('judges')
                                    ->visibility('public')
                                    ->image(),

                                TextInput::make('middle_name')
                                    ->dehydrated()
                                    ->label(__('messages.Фамилияси')),

                                TextInput::make('first_name')
                                    ->dehydrated()
                                    ->label(__('messages.Исми')),

                                TextInput::make('last_name')
                                    ->dehydrated()
                                    ->label(__('messages.Отасининг исми')),

                                TextInput::make('codes')
                                    ->label('Code')
                                    ->unique(ignoreRecord: true)
                                    ->maxLength(4)
                                    ->live()
                                    ->dehydrated()
                                    ->rule('digits:4'),

                                Forms\Components\TextInput::make('pinfl')
                                    ->label(__('messages.ПИНФЛ'))
                                    ->numeric()
                                    ->required()
                                    ->dehydrated()
                                    ->live()
                                    ->rule('digits:14')
                                    ->unique(ignoreRecord: true)
                                    ->maxWidth(14),

                                Select::make('birth_place')
                                    ->relationship('region', 'name')
                                    ->label(__('messages.Туғилган жойи'))
                                    ->preload()
                                    ->dehydrated()
                                    ->searchable(),

                                TextInput::make('passport_name')
                                    ->label(__('messages.Паспорт бўйича'))
                                    ->dehydrated()
                                    ->extraInputAttributes(['onChange' => 'this.value = this.value.toUpperCase()'])
                                    ->extraAttributes(['class' => 'uppercase']),

                                DatePicker::make('birth_date')
                                    ->label(__('messages.Туғилган сана'))
                                    ->format('Y-m-d')
                                    ->dehydrated()
                                    ->icon('heroicon-o-calendar')
                                    ->native(false)
                                    ->displayFormat('d.m.Y')
                                    ->reactive() // ⚠️
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        if ($state) {
                                            try {
                                                $birthDate = Carbon::parse($state);
                                                $age = $birthDate->diffInYears(now());
                                                $set('age', intval($age));
                                            } catch (\Exception $e) {
                                                $set('age', 0);
                                            }
                                        } else {
                                            $set('age', 0);
                                        }
                                    }),

                                TextInput::make('age')
                                    ->label(__('messages.Ёши'))
                                    ->numeric()
                                    ->readOnly() // foydalanuvchi o‘zgartirmasin
                                    ->dehydrated(true) // saqlanishi uchun shart
                                    ->default(0),

                                TextInput::make('address')
                                    ->label(__('messages.Адрес')),

                                //                            Select::make('threety_region_id')
                                //                                ->relationship('threetyRegion', 'name')
                                //                                ->label('Доимий яшаш жойи')
                                //                                ->preload()
                                //                                ->searchable(),

                                Select::make('gender')
                                    ->label(__('messages.Жинси'))
                                    ->options([
                                        1 => 'Эркак',
                                        2 => 'Аёл',
                                    ])
                                    ->required()
                                    ->dehydrated()
                                    ->default(true),

                                Select::make('nationality_id')
                                    ->label(__('messages.Миллати'))
                                    ->required()
                                    ->dehydrated()
                                    ->relationship('nationality', 'name'),

                                TextInput::make('legal_experience')
                                    ->dehydrated()
                                    ->label(__('messages.Маълумоти')),

                                Select::make('university_id')
                                    ->searchable()
                                    ->required()
                                    ->preload()
                                    ->dehydrated()
                                    ->label(__('messages.Битирган олийгохи'))
                                    ->relationship('university', 'name'),


                                DatePicker::make('graduation_year')
                                    ->label(__('messages.Қачон битирган (йили)'))
                                    ->format('d.m.Y')
                                    ->suffixIcon('heroicon-o-calendar')
                                    ->maxDate(now())
                                    ->locale('uz_UZ')
                                    ->native(false)
                                    ->dehydrated()
                                    ->displayFormat('d.m.Y'),

                                TextInput::make('special_education')
                                    ->dehydrated()
                                    ->label(__('messages.Махсус ўқув юртлари')),

                                Select::make('leadership_experience')
                                    ->dehydrated()
                                    ->label(__('messages.Лидерлик тажрибаси'))
                                    ->options([
                                        1 => 'Ҳа',
                                        0 => 'Йўқ',
                                    ])
                                    ->default(0),

                                Select::make('leadership_reserve')
                                    ->label(__('messages.Лидерлик захираси'))
                                    ->dehydrated()
                                    ->options([
                                        1 => 'Ҳа',
                                        0 => 'Йўқ',
                                    ])
                                    ->default(0),


                            ]),
                        ])->icon('heroicon-o-user-circle'),
                        Tab::make(__('messages.Меҳнат фаолияти'))->schema([
                            Placeholder::make('judges-stages')
                                ->label('')
                                ->content(function ($record) {
                                    if (!$record || !$record->exists) {
                                        return new HtmlString('
                <div class="rounded-lg border bg-primary-500 border-red-700 text-white px-4 py-4 text-sm shadow-sm flex items-start space-x-3">
                    <div>
                        <div class="font-semibold text-base mb-1">Илтимос, аввал судьяни сақланг.</div>
                        <p>Бу бўлимни фаол қилиш учун, аввал <strong>“Судья маълумотлари”</strong> тўлдиринг ва сақланг.</p>
                    </div>
                </div>
            ');
                                    }

                                    return view('components.judges-stages-tab', ['record' => $record]);
                                }),

//                            Placeholder::make('judges-stages')
//                                ->content(fn($record) => view('components.judges-stages-tab', ['record' => $record])),

                            Placeholder::make('activity_heatmap')
                                ->label('')
                                ->content(fn($record) => view('components.judges-stages-chart', ['record' => $record]))

                        ])
                            ->icon('heroicon-o-square-3-stack-3d'),
                        Tab::make(__('messages.Оилавий Ҳолати'))->schema([
                            Placeholder::make('family')
                                ->label('')
                                ->content(fn($record) => view('components.family', ['record' => $record])),
                        ])
                            ->icon('heroicon-o-identification'),
                        Tab::make(__('messages.Малака даражаси'))->schema([
                            Placeholder::make('judges-stages')
                                ->label('')
                                ->content(fn($record) => view('components.qualification-table', ['record' => $record])),
                        ])->icon('heroicon-o-briefcase'),

                        Tab::make(__('messages.Малака оширганлиги'))->schema([
                            Placeholder::make('judges-qualifications')
                                ->content(fn($record) => view('components.academicQualification', ['record' => $record]))
                                ->label('')
                        ])->icon('heroicon-o-document-chart-bar'),

                        Tab::make(__('messages.Рейтинг'))->schema([
                            Tabs::make(__())
                                ->tabs([
                                    Tab::make('Сифати')
                                        ->schema([
                                            Placeholder::make('judges-stages')
                                                ->label('')
                                                ->content(fn($record) => view('components.appeal', ['record' => $record])),
                                        ])
                                        ->icon('heroicon-o-book-open')

//                                        ->badge(function ($record) {
//                                            // badge: aktiv penaltylar soni
//                                            return AppliedPenalty::where('judge_id', $record->id)->active()->count();
//                                        })
                                        ->label(__('messages.Суд қарорларининг сифати')),

                                    Tab::make(__('messages.Хизмат текшируви'))->schema([
                                        Placeholder::make('judges-stages')
                                            ->label('')
                                            ->content(fn($record) => view('components.service-inspection-tab', ['record' => $record]))
                                    ])->badge(function ($record) {


                                    })
                                        ->icon('heroicon-o-fire'),

                                    Tab::make(__('messages.Фаоллиги'))
                                        ->schema([
                                            Placeholder::make('bonus')
                                                ->label('')
                                                ->content(fn($record) => view('components.judges-activity-input', ['record' => $record])),
                                        ])
                                        ->icon('heroicon-o-arrow-trending-up'),

                                    Tab::make('bonus-tab')
                                        ->label(__('messages.Қўшимча баллар'))
//                                        ->badge(fn($record) => $record->bonuses->count())
                                        ->badgeColor('warning')
                                        ->icon('heroicon-o-plus')
                                        ->schema([
                                            Placeholder::make('bonus')
                                                ->label('')
                                                ->content(fn($record) => view('components.bonus-inspection-tab', ['record' => $record])),
                                        ]),

                                    Tab::make(__('messages.Хусусий ажрим'))->schema([
                                        Placeholder::make('private_awards')
                                            ->label('')
                                            ->content(fn($record) => view('components.private_awards', ['record' => $record])),

                                    ])
                                        ->icon('heroicon-o-clipboard-document'),


                                ])
                        ])->visible(function ($record) {
                            if (!$record?->establishment?->position_category?->name) {
                                return true;
                            }

                            return !in_array(
                                $record->establishment->position_category->name,
                                [
                                    'Sud raisi',
                                    'Sud raisi o\'rinbosari',
                                    'Sud raisi o\'rinbosari', // agar shunaqa nom bo‘lsa
                                ]
                            );
                        })
                            ->icon('heroicon-o-chart-pie'),
                    ])
                    ->columnSpan(['lg' => 2])
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $filters = [];

        if ($user->hasRole('judges')) {
            $judge = Judges::where('pinfl', $user->pinfl)->first();

            if ($judge && $judge->position_category_id === 3) {
                $filters[] = Tables\Filters\SelectFilter::make('gender')
                    ->label('Жинс бўйича фильтр')
                    ->options([
                        0 => 'Аёл',
                        1 => 'Эркак',
                    ]);
            }
        }
        return $table
            ->paginated([25])
            ->columns([
                TextColumn::make('establishment.number_state')
                    ->label('№'),
                TextColumn::make('codes')
                    ->label('ID')
                    ->badge()
                    ->searchable(),

                ImageColumn::make('image')
                    ->label('Расм')
                    ->circular()
                    ->alignment('center')
                    ->defaultImageUrl(asset('image/default-avatar.png'))
                    ->disk('public'),

                TextColumn::make('middle_name')->label(__('messages.Фамилияси'))->searchable(),
                TextColumn::make('first_name')->label(__('messages.Исми'))->searchable(),
                TextColumn::make('last_name')->label(__('messages.Отасининг исми'))->searchable(),

                TextColumn::make('faol_ish_joyi')
                    ->wrap(10)
                    ->label(__('messages.Лавозими'))
                    ->getStateUsing(function ($record) {

                        // 1️⃣ Sudya qachon birinchi marta tayinlangan
                        $appointedAt = Judges_Stages::query()
                            ->where('judge_id', $record->id)
                            ->where('is_judge_stage', 1)
                            ->orderBy('start_date')   // ENG BIRINCHI
                            ->value('start_date');

                        if (!$appointedAt) {
                            return '—';
                        }

                        // 2️⃣ Faqat tayinlangandan keyingi OXIRGI lavozim
                        $stage = Judges_Stages::query()
                            ->where('judge_id', $record->id)
                            ->where('is_judge_stage', 1)
                            ->whereDate('start_date', '>=', $appointedAt) // 🔥 MUHIM
                            ->latest('created_at')
                            ->first();

                        return $stage?->working_place ?? '—';
                    }),

                TextColumn::make('judges_stages')
                    ->label(__('messages.Ваколати'))
                    ->html()
                    ->getStateUsing(function ($record) {

                        $now = Carbon::now();

                        $stage = $record->judges_stages
                            ->where('is_judge_stage', 1)

                            // 🔥 start_date kelajakda bo‘lmasin
                            ->filter(fn($s) => Carbon::parse($s->start_date)->lte($now))

                            // 🔥 end_date tugamagan bo‘lsin
                            ->filter(fn($s) => is_null($s->end_date) ||
                                Carbon::parse($s->end_date)->gte($now)
                            )

                            // 🔥 eng oxirgi amaldagi
                            ->sortByDesc('start_date')
                            ->first();

                        if (!$stage) {
                            return '—';
                        }

                        $from = Carbon::parse($stage->start_date)->format('d.m.Y');
                        $to = $stage->end_date
                            ? Carbon::parse($stage->end_date)->format('d.m.Y')
                            : 'ҳозиргача';

                        return "дан: {$from}<br>гача: {$to}";
                    }),


                Tables\Columns\TextColumn::make('birth_date')
                    ->label(__('messages.Туғилган сана'))
                    ->alignCenter('center')
                    ->searchable()
                    ->sortable()
                    ->getStateUsing(function ($record) {
                        if (!$record->birth_date) {
                            return '';
                        }

                        $date = \Carbon\Carbon::parse($record->birth_date);
                        $formattedDate = $date->format('d.m.Y');

                        // 🎂 faqat tug‘ilgan kun bugungi kunga to‘g‘ri kelsa chiqadi
                        $icon = $date->isBirthday() ? ' 🎁' : '';

                        $regionName = $record->region ? $record->region->name : '';

                        return "{$formattedDate}{$icon} <br> <span class='text-gray-500 text-sm'>{$regionName}</span>";
                    })
                    ->html()
                    ->extraAttributes(['class' => 'text-center'])
                    ->columnSpanFull(),

                TextColumn::make('rating')
                    ->label(__('messages.Рейтинг'))
                    ->icon('heroicon-o-chart-bar')
                    ->sortable(),

//                TextColumn::make('judges_stages.counter')
//                    ->label('Судьялик стажи')

            ])
            ->filters([
                SelectFilter::make('by_rating')
                    ->label(__('messages.by_staff'))
                    ->options([
                        'best' => 'Eng yaxshi ko\'rsatgich',
                        'worst' => 'Eng past ko\'rsatgich',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        return match ($value) {
                            'best' => $query->where('rating', '>=', 95),
                            'worst' => $query->where('rating', '<=', 56),
                            default => $query,
                        };
                    }),
                Tables\Filters\SelectFilter::make('regions_id')
                    ->relationship('region', 'name')
                    ->label(__('messages.Туғилган жойи бўйича'))
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->visible(fn() => auth()->user()?->hasRole('super_admin'))
                    ->placeholder(__('messages.Туғилган жойи бўйича')),


                Tables\Filters\SelectFilter::make('nationality_id')
                    ->relationship('nationality', 'name')
                    ->label(__('messages.Миллати'))
                    ->placeholder(__('messages.Миллати'))
                    ->visible(fn() => auth()->user()?->hasRole('super_admin')),

                Tables\Filters\SelectFilter::make('university_id')
                    ->relationship('university', 'name')
                    ->label(__('messages.Тамомлаган олийгоҳи'))
                    ->searchable()
                    ->preload()
                    ->placeholder(__('messages.Тамомлаган олийгоҳи'))
                    ->visible(fn() => auth()->user()?->hasRole('super_admin')),

                Tables\Filters\SelectFilter::make('position_id')
                    ->label(__('messages.Лавозими'))
                    ->relationship('position', 'name')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->placeholder(__('messages.Лавозими'))
                    ->visible(fn() => auth()->user()?->hasRole('super_admin')),

                SelectFilter::make('establishment.region_id')
                    ->columnSpan(2)
                    ->relationship('establishment.region', 'name')
                    ->label(__('messages.Ҳудуд бўйича (жойлашув)'))
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->placeholder(__('messages.Ҳудуд бўйича (жойлашув)'))
                    ->visible(fn() => auth()->user()?->hasRole('super_admin')),


                SelectFilter::make('gender')
                    ->label(__('messages.Жинси'))
                    ->options([
                        'male' => 'Erkak',
                        'female' => 'Ayol',
                    ])
                    ->searchable()
                    ->preload()
                    ->visible(fn() => auth()->user()?->hasRole('super_admin'))
                    ->columnSpan(2)
                    ->placeholder(__('messages.Жинси')),

            ], layout: Tables\Enums\FiltersLayout::AboveContent)->searchable()
            ->actions([
                Action::make('download')
                    ->label('')
                    ->icon('heroicon-o-arrow-down-on-square-stack')
                    ->color('danger')
                    ->url(fn($record) => route('judges.download-judges', $record)) // Dynamic route
                    ->openUrlInNewTab(),
                Action::make('view_cv')
                    ->label('Объективка ')
                    ->icon('heroicon-o-paper-clip')
                    ->color('primary')
                    ->modalContent(function ($record) {
                        $judges_stages = DB::table('judges_stages')
                            ->where('judge_id', $record->id)
                            ->get();

                        // Get unique position and document type IDs from the stages
                        $positionIds = $judges_stages->pluck('position_id')->filter()->unique()->toArray();
                        $documentTypeIds = $judges_stages->pluck('document_type_id')->filter()->unique()->toArray();

                        // Fetch [id => name] pairs
                        $positions = \App\Models\Positions::whereIn('id', $positionIds)->pluck('name', 'id');
                        $documentTypes = \App\Models\DocumentType::whereIn('id', $documentTypeIds)->pluck('name', 'id');

                        // Find the first stage where end_date is in the future
                        $currentStage = $judges_stages->first(function ($stage) {
                            return $stage->end_date && \Carbon\Carbon::parse($stage->end_date)->isFuture();
                        });

                        // Get active position name (if applicable)
                        $activePositionName = $currentStage && isset($positions[$currentStage->position_id])
                            ? $positions[$currentStage->position_id]
                            : null;

                        // Get document type name from current stage
                        $documentTypeName = $currentStage && isset($documentTypes[$currentStage->document_type_id])
                            ? $documentTypes[$currentStage->document_type_id]
                            : null;
                        $family = optional($record->family);
                        return view('filament.resources.judges.view_cv', [
                            'judge' => $record,
                            'judges_stages' => $judges_stages,
                            'positions' => $positions,
                            'document_types' => $documentTypes,
                            'is_judge_stage' => $judges_stages->isNotEmpty() ? 1 : 0,
                            'active_position_name' => $activePositionName,
                            'active_document_type_name' => $documentTypeName,
                            'family' => $family,
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCloseButton(false)
                    ->modalCancelAction(false)
                    ->modalHeading(false)
                    ->modalCancelActionLabel(function () {
                        return null;
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make()->label('Таҳрирлаш')->slideOver(),
                    Tables\Actions\ViewAction::make()->label('Кўриш'),
                ])
            ])
            ->headerActions([
                Tables\Actions\Action::make('Import Applications')
                    ->label('Импорт')
                    ->color('warning')
                    ->icon('heroicon-o-arrow-down-on-square-stack')
                    ->form([
                        FileUpload::make('xlsxFile')
                            ->label('XLSX File')
                            ->required()
                            ->directory('imports')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', '.xlsx']),
                    ])
                    ->visible(fn() => auth()->user()?->name === 'admin')
                    ->action(function (array $data) {
                        $relativePath = $data['xlsxFile'];
                        $fullPath = storage_path("app/public/{$relativePath}"); // Note "public" here

                        // Check if the file exists
                        if (!file_exists($fullPath)) {
                            Notification::make()
                                ->title("File not found: {$fullPath}")
                                ->danger()
                                ->send();
                            return;
                        }


                        try {
                            $rows = SimpleExcelReader::create($fullPath)->getRows()->toArray();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title("Error reading the file: {$e->getMessage()}")
                                ->danger()
                                ->send();
                            return;
                        }

                        $chunks = array_chunk($rows, 500);
                        $totalChunks = count($chunks);

                        foreach ($chunks as $index => $chunk) {
                            try {
                                JudgesImporter::dispatch($chunk, $relativePath);
                                $chunkIndex = $index + 1; // Human-readable chunk number
                                Notification::make()
                                    ->title("Chunk " . $chunkIndex . " of " . $totalChunks . " import started.") // Concatenate using .
                                    ->success()
                                    ->send();
                            } catch (\Exception $e) {
                                Notification::make()
                                    ->title("Error dispatching chunk " . ($index + 1) . ": " . $e->getMessage()) // Concatenate using .
                                    ->danger()
                                    ->send();
                            }
                        }

                        Notification::make()
                            ->title('Import Process Started')
                            ->success()
                            ->send();
                    })
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()->label('Танланганлари ўчириш'),
                ])->label('Ўчириш'),
            ]);


    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Grid::make(3)->schema([
                    Section::make()->schema([

                        Infolists\Components\Tabs::make()->schema([
                            Infolists\Components\Tabs\Tab::make('Судья хақида маьлумотлар')->schema([
                                Infolists\Components\Grid::make(6)->schema([
                                    Fieldset::make('Маьлумот')->schema([
                                        Infolists\Components\Grid::make(1)->schema([
                                            ImageEntry::make('image')
                                                ->label('')
                                                ->width(150)
                                                ->height(150)
                                                ->circular()
                                                ->alignCenter()
                                                ->getStateUsing(fn($record) => $record->image
                                                    ? asset('storage/' . $record->image)
                                                    : asset('image/default-avatar.png')
                                                ),


                                            TextEntry::make('full_name_and_details')
                                                ->label('')
                                                ->getStateUsing(function ($record) {
                                                    return "<b class='text-gray-600 text-md'>{$record->middle_name} {$record->first_name} {$record->last_name}</b> ";
                                                })
                                                ->html()
                                                ->alignCenter()
                                                ->columnSpanFull(),

                                            TextEntry::make('faol_ish_joyi')
                                                ->label('')
                                                ->getStateUsing(function ($record) {
                                                    $stage = $record->judges_stages()
                                                        ->where(function ($query) {
                                                            $query->whereNull('end_date')
                                                                ->orWhere('end_date', '>', now());
                                                        })
                                                        ->latest('start_date')
                                                        ->first();

                                                    if (!$stage) {
                                                        return '—';
                                                    }

                                                    $start = \Carbon\Carbon::parse($stage->start_date)->format('d.m.Y');
                                                    $end = $stage->end_date
                                                        ? \Carbon\Carbon::parse($stage->end_date)->format('d.m.Y')
                                                        : 'ҳозиргача';

                                                    return "{$stage->working_place} ({$start} – {$end})";


                                                }),

                                            ViewEntry::make('lavozim_tugashi')
                                                ->label('Lavozim tugashiga qolgan vaqt')
                                                ->view('components.countdown', [
                                                    'start' => $infolist->record->latestStage()?->start_date,
                                                    'end' => $infolist->record->latestStage()?->end_date,
                                                ])
                                                ->columnSpanFull(),

                                        ])->extraAttributes(['class' => 'text-center']),

                                    ])->columnSpan(1),

                                    Fieldset::make('Умумий маълумотлар')->schema([
                                        ViewEntry::make('chart')
                                            ->view('components.common-date')
                                            ->viewData(fn($record) => [
                                                'record' => $record,   // 🔥 HAMMA NARSA
                                            ])
                                            ->columnSpanFull(),

                                    ])->columnSpan(3),
                                    Fieldset::make('Рейтинг')->schema([
                                        ViewEntry::make('chart')
                                            ->view('components.rating', [
                                                'rating' => $infolist->record->rating,
                                            ])->columnSpanFull(),

                                    ])->columnSpan(2),
                                ])
                            ])->icon('heroicon-o-user-circle'),
                            Infolists\Components\Tabs\Tab::make('Меҳнат фаолияти')->schema([
                                Infolists\Components\Grid::make(5)->schema([
                                    ViewEntry::make('qrcode')
                                        ->view('components.qrcode',
                                            ['qrcode' => $infolist->record->qrcode]),
                                    TextEntry::make('full_name')
                                        ->label('')
                                        ->getStateUsing(function ($record) {
                                            return "<span class='text-3xl '>{$record->middle_name} {$record->first_name}  {$record->last_name} </span>";
                                        })
                                        ->columnStart(2)
                                        ->columnSpan(1)
                                        ->html(),
                                    TextEntry::make('overall_duration')
                                        ->label('Юридик стаж тўғрисида маълумот')
                                        ->getStateUsing(function ($record) {
                                            $judgeId = $record->id;

                                            // Initialize variables for the total durations of both Judge and Legal stages
                                            $totalJudgeYears = 0;
                                            $totalJudgeMonths = 0;
                                            $totalJudgeDays = 0;

                                            // Get all durations for Judge Stages (is_judge_stage = 1) for this judge
                                            $allDurationsJudgeStage = Judges_Stages::where('judge_id', $judgeId)
                                                ->where('is_judge_stage', 1)
                                                ->pluck('counter')
                                                ->toArray();

                                            foreach ($allDurationsJudgeStage as $durationString) {
                                                if (is_string($durationString)) {
                                                    // Extract years, months, and days from the duration string using regex
                                                    preg_match('/(\d+)\s+йил/', $durationString, $yearsMatch);
                                                    preg_match('/(\d+)\s+ой/', $durationString, $monthsMatch);
                                                    preg_match('/(\d+)\s+кун/', $durationString, $daysMatch);

                                                    // Add extracted years, months, and days to the total for Judge Stages
                                                    $totalJudgeYears += (int)($yearsMatch[1] ?? 0);
                                                    $totalJudgeMonths += (int)($monthsMatch[1] ?? 0);
                                                    $totalJudgeDays += (int)($daysMatch[1] ?? 0);
                                                }
                                            }

                                            // Normalize months and days for Judge Stages
                                            $totalJudgeYears += floor($totalJudgeMonths / 12);
                                            $totalJudgeMonths %= 12;
                                            $totalJudgeYears += floor($totalJudgeDays / 365);  // Approximate days to years (adjust if needed)
                                            $totalJudgeDays %= 365;

                                            // Variables for total durations for Legal Stages (is_judge_stage = 0)
                                            $totalLegalYears = 0;
                                            $totalLegalMonths = 0;
                                            $totalLegalDays = 0;

                                            // Get all durations for Legal Stages (is_judge_stage = 0) for this judge
                                            $allDurationsLegalStage = Judges_Stages::where('judge_id', $judgeId)
                                                ->where('is_judge_stage', 0)
                                                ->pluck('counter')
                                                ->toArray();

                                            foreach ($allDurationsLegalStage as $durationString) {
                                                if (is_string($durationString)) {
                                                    // Extract years, months, and days from the duration string using regex
                                                    preg_match('/(\d+)\s+йил/', $durationString, $yearsMatch);
                                                    preg_match('/(\d+)\s+ой/', $durationString, $monthsMatch);
                                                    preg_match('/(\d+)\s+кун/', $durationString, $daysMatch);

                                                    // Add extracted years, months, and days to the total for Legal Stages
                                                    $totalLegalYears += (int)($yearsMatch[1] ?? 0);
                                                    $totalLegalMonths += (int)($monthsMatch[1] ?? 0);
                                                    $totalLegalDays += (int)($daysMatch[1] ?? 0);
                                                }
                                            }

                                            // Normalize months and days for Legal Stages
                                            $totalLegalYears += floor($totalLegalMonths / 12);
                                            $totalLegalMonths %= 12;
                                            $totalLegalYears += floor($totalLegalDays / 365);  // Approximate days to years (adjust if needed)
                                            $totalLegalDays %= 365;

                                            // Calculate the overall duration (sum of Judge and Legal stages)
                                            $overallYears = $totalJudgeYears + $totalLegalYears;
                                            $overallMonths = $totalJudgeMonths + $totalLegalMonths;
                                            $overallDays = $totalJudgeDays + $totalLegalDays;

                                            // Normalize the overall total months and days
                                            $overallYears += floor($overallMonths / 12);
                                            $overallMonths %= 12;

                                            // Adjust days into months if they exceed 30
                                            $additionalMonths = floor($overallDays / 30);
                                            $overallMonths += $additionalMonths;
                                            $overallDays %= 30;

                                            // Format the results with "йил", "ой", "кун"
                                            $formattedOverall = '';
                                            if ($overallYears > 0) {
                                                $formattedOverall .= sprintf('%d йил ', $overallYears);
                                            }
                                            if ($overallMonths > 0) {
                                                $formattedOverall .= sprintf('%d ой ', $overallMonths);
                                            }
                                            $formattedOverall .= sprintf('%d кун', $overallDays);

                                            // Format Judge Stage duration
                                            $formattedJudge = '';
                                            if ($totalJudgeYears > 0) {
                                                $formattedJudge .= sprintf('%d йил ', $totalJudgeYears);
                                            }
                                            if ($totalJudgeMonths > 0) {
                                                $formattedJudge .= sprintf('%d ой ', $totalJudgeMonths);
                                            }
                                            $formattedJudge .= sprintf('%d кун', $totalJudgeDays);

                                            // Format Legal Stage duration
                                            $formattedLegal = '';
                                            if ($totalLegalYears > 0) {
                                                $formattedLegal .= sprintf('%d йил ', $totalLegalYears);
                                            }
                                            if ($totalLegalMonths > 0) {
                                                $formattedLegal .= sprintf('%d ой ', $totalLegalMonths);
                                            }
                                            $formattedLegal .= sprintf('%d кун', $totalLegalDays);

                                            // Return the formatted output for both Judge and Legal stages
                                            return sprintf(
                                                '<span class="">Умумий юридик стажи:<span/> %s<br>' .
                                                '<span class="">Судьялик стажи:<span/> %s<br>',
                                                $formattedOverall,
                                                $formattedJudge,
                                            );
                                        })
                                        ->html()
                                        ->columnSpan(2),

                                    TextEntry::make('download_pdf')
                                        ->label('')
                                        ->icon('heroicon-o-arrow-down-circle')
                                        ->getStateUsing(function ($record) {
                                            $url = route('judges.profile-judges', $record->id);
                                            return "<a href='{$url}' target='_blank' class='text-blue-500'>Юклаш PDF</a>";
                                        })
                                        ->badge()
                                        ->alignRight()
                                        ->html()
                                        ->columns(1),


                                    Infolists\Components\ViewEntry::make('get_login_link')
                                        ->view('components.experienceFor-table',
                                            ['judges_stages' => $infolist->record->judges_stages])
                                        ->columnSpanFull(),

                                ])
                            ]),
                            Infolists\Components\Tabs\Tab::make('Оилавий ҳолати')->schema([
                                Infolists\Components\Grid::make(4)->schema([

                                ]),

                                ViewEntry::make('family')
                                    ->view('components.family', fn($record) => [
                                        'family' => $record->family,
                                        'record' => $record,
                                    ])
                                    ->columnSpanFull()

                            ]),
                            Infolists\Components\Tabs\Tab::make('Рейтинг')->schema([
                                ViewEntry::make('rating-view')
                                    ->view('components.rating-page')
                                    ->viewData([
                                        'record' => $infolist->record->load([
                                            'judges_stages',
                                            'judge_activity_entries',
                                            'proceedings'
                                        ]),
                                        'ratingSetting' => RatingSetting::first(),
                                    ]),

                                ViewEntry::make('rating_chart')
                                    ->label('Рейтинг графиги')
                                    ->view('components.profile-ratings')
                                    ->viewData(function ($record) {
                                        $ratings = JudgeRatingHistory::where('judge_id', $record->id)
                                            ->orderBy('created_at')
                                            ->get(['recorded_at', 'created_at', 'rating']); // ⚠️ created_at ham kerak

                                        return [
                                            'ratings' => $ratings,
                                        ];
                                    })
                            ]),
                        ]),

                    ])
                ])
            ]);
    }

    public static function getRelations(): array
    {
        return [
//            ServiceinspectionRelationManager::class,
//            JudgesStagesRelationManager::class
//            BonusRelationManager::class


        ];

    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListJudges::route('/'),
            'create' => Pages\ListJudges::route('/create'),
            'view' => Pages\ViewJudges::route('/{record}'),
            'edit' => Pages\EditJudges::route('/{record}/edit'),
        ];
    }

    public static function calculateExperience(callable $get, callable $set): void
    {
        $startDate = $get('start_date');
        $endDate = $get('end_date');

        if (!$startDate) {
            $set('counter', null);
            return;
        }

        try {
            $start = Carbon::parse($startDate);
            $end = $endDate ? Carbon::parse($endDate) : now();

            // if end date is in the future or null → use now()
            if (!$endDate || $end->isFuture()) {
                $end = now();
            }

            if ($start->greaterThan($end)) {
                $set('counter', 'Хатолик: бошланиш санаси тугаш санасидан кейин.');
                return;
            }

            $diff = $start->diff($end);
            $years = $diff->y;
            $months = $diff->m;
            $days = $diff->d;

            $set('counter', "{$years} йил, {$months} ой, {$days} кун");

        } catch (\Exception $e) {
            $set('counter', 'Хато');
        }

    }


    public static function mutateFormDataBeforeSave(array $data): array
    {
        Log::info('📤 Form data:', $data);
        return $data;
    }
}
