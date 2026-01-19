<?php

namespace App\Models;

use App\Filament\Resources\JudgesResource\RelationManagers\ProceedingRelationManagerRelationManager;
use App\Services\JudgeRatingCalculator;
use Filament\Forms\Form;
use Illuminate\Database\Eloquent\Model;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use function Symfony\Component\Translation\t;

class Judges extends Model
{
    use Notifiable;

    protected $table = 'judges';
    protected $casts = [
        'quality_score' => 'float',
    ];
    public $incrementing = false; // Disable auto-increment
    protected $keyType = 'string'; // UUID is stored as string

    protected static function booted(): void
    {
        static::creating(function ($judge) {

            if (empty($judge->id)) {

                $judge->id = Str::uuid();
                $settings = RatingSetting::first();
                $judge->quality_score = $settings?->quality_score ?? 0;
                $judge->etiquette_score = $settings?->etiquette_score ?? 0;
                $judge->ethics_score = $settings?->ethics_score ?? 0;
                $judge->foreign_language_bonus = $settings?->foreign_language_bonus ?? 0;
                $judge->adding_rating = $settings?->adding_rating ?? 0;

                $judge->rating = $judge->quality_score
                    + $judge->etiquette_score
                    + $judge->ethics_score
                    + $judge->foreign_language_bonus
                    + $judge->adding_rating;
            }
        });
        static::created(function ($judge) {
            JudgeRatingHistory::create([
                'judge_id' => $judge->id,
                'rating' => $judge->rating,
            ]);
        });
        static::saved(function ($judge) {

            // 1️⃣ History — faqat rating o‘zgargan bo‘lsa
            if ($judge->wasChanged('rating')) {
                JudgeRatingHistory::create([
                    'judge_id' => $judge->id,
                    'rating' => $judge->rating,
                ]);
            }

            // 2️⃣ Faqat ODDIY SUDYA o‘zgarganda → refresh
            if (
                $judge->establishment?->position_category_id === 4 &&
                $judge->wasChanged([
                    'quality_score',
                    'etiquette_score',
                    'ethics_score',
                    'foreign_language_bonus',
                    'adding_rating',
                    'rating',
                ])
            ) {
                \App\Services\JudgeRatingCalculator::calculate();
            }
        });

    }

    protected $fillable = [
        'quality_score', 'etiquette_score', 'ethics_score', 'foreign_language_bonus', 'adding_rating',
        'rating',
        'ethics_score',
        'bonuses_id',
        'establishment_id',
        'number_state',
        'image',
        'responsive',
        'inspection',
        'region_id',
        'court_type_id',
        'provinces_district',
        'district_type',
        'court_specialty_id',
        'court_name_id',
        'position_id',
        'age',
        'duration_id',
        'inspection_basis',
        'inspection_cases',
        'threety_region_id',
        'position_category_id',
        'provinces_district_id',
        'vacancy_start',
        'vacancy_status',
        'eligibility_submission_date',
        'documents_submitted',
        'codes',
        'last_name',
        'first_name',
        'middle_name',
        'pinfl',
        'passport_name',
        'birth_date',
        'birth_place_id',
        'birth_place',
        'address',
        'gender',
        'nationality_id',
        'appointment_date',
        'document_date',
        'document_type_id',
        'document_number',
        'previous_appointment',
        'previous_duration',
        'legal_experience',
        'judicial_experience',
        'age_extension_date',
        'university_id',
        'discipline',
        'graduation_year',
        'special_education',
        'leadership_experience',
        'leadership_reserve',
    ];


    public function court_type()
    {
        return $this->belongsTo(CourtType::class, 'court_type_id');
    }

    public function district_type()
    {
        return $this->belongsTo(DistrictType::class);
    }

    public function inspectionCase()
    {
        // e’tibor: sizning FK — inspection_cases_id (plural). Shuni belongsTo'ga yozing!
        return $this->belongsTo(inspection_cases::class, 'inspection_cases_id');
    }

    public function provinces_district()
    {
        return $this->belongsTo(ProvincesDistrict::class);
    }

    public function court_specialty()
    {
        return $this->belongsTo(CourtSpeciality::class);
    }

    public function familiesParents7()
    {
        return $this->hasMany(\App\Models\Family::class, 'judge_id', 'id')
            ->where('parents_id', 7); // faqat parents_id = 7
    }

    public function court_names()
    {
        return $this->belongsTo(CourtName::class, 'court_name_id');
    }

    public function position()
    {
        return $this->belongsTo(Positions::class);
    }

    public function position_category()
    {
        return $this->belongsTo(PositionCategories::class);
    }


    public function birth_place()
    {
        return $this->belongsTo(Regions::class);
    }

    public function region()
    {
        return $this->belongsTo(Regions::class);
    }

    public function nationality()
    {
        return $this->belongsTo(Nationality::class);
    }

    public function document_type()
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function duration_id()
    {
        return $this->belongsTo(Duration::class);

    }

    public function previous_duration()
    {
        return $this->belongsTo(Duration::class, 'old_duration_id');

    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function judges_stages()
    {
        return $this->hasMany(Judges_Stages::class, 'judge_id');
    }

    public function family()
    {
        return $this->hasMany(Family::class, 'judge_id');
    }

    public function establishment()
    {
        return $this->belongsTo(Establishment::class, 'establishment_id');
    }

    public function activity()
    {
        return $this->hasMany(JudgeActivity::class, 'judge_id');
    }

    public function getCurrentOrFuturePositionNameAttribute(): ?string
    {
        $judges_stages = $this->judges_stages()
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>', now());
            })
            ->orderBy('start_date', 'desc')
            ->first();

        return $judges_stages?->position?->name;
    }

    public function serviceinspection()
    {
        return $this->hasMany(service_inspection::class, 'judge_id');
    }

//    public function responsibilityScore()
//    {
//        return $this->hasOne(responsible_score::class, 'judge_id');
//    }

    public function getOverallScoreAttribute(): int
    {
        $ethics = $this->ethics_score ?? 0;
        $quality = $this->quality_score ?? 0;
        $etiquette = $this->etiquette_score ?? 0;
        $foreignLang = $this->foreign_language_bonus ?? 0;
        $adding = $this->adding_rating ?? 0;

        // 🟥 Jazolarni (kamchiliklar) yig'indisini hisoblash
        $penalties = $this->serviceinspection
            ? $this->serviceinspection->sum(fn($i) => $i->prision_type?->score ?? 0)
            : 0;

        // ✅ Umumiy bahoni hisoblash
        return max(0, $ethics + $quality + $etiquette + $foreignLang + $adding - $penalties);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return $query->where('judges.id', $value);
    }

    public function reason()
    {
        return $this->belongsTo(Reason::class);
    }

    public function latestStage()
    {
        return $this->hasMany(Judges_Stages::class, 'judge_id', 'id')
            ->orderByDesc('end_date')
            ->first();
    }

    public function bonuses()
    {
        return $this->belongsToMany(Bonus::class, 'bonus_judge', 'judge_id', 'bonus_id');
    }

    public function bonusAssignments()
    {
        return $this->hasMany(BonusJudges::class, 'judge_id');
    }

    public function TypeOfDecision()
    {

        return $this->belongsTo(TypeOfDecision::class);
    }

    public function getLatestStageInfoAttribute(): ?string
    {
        $stage = $this->judges_stages()
            ->orderByDesc('end_date')
            ->first();

        if (!$stage) return null;

        return $stage->position?->name . ' (' . $stage->start_date?->format('d.m.Y') . ' - ' . $stage->end_date?->format('d.m.Y') . ')';
    }

    public function private_awards()
    {
        return $this->hasMany(PrivateAward::class, 'judges_id');
    }

    public function ratingHistories()
    {
        return $this->hasMany(JudgeRatingHistory::class, 'judge_id');
    }

    public function candidates()
    {
        return $this->hasMany(Candidates_document::class, 'judge_id');
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->middle_name} {$this->first_name} {$this->last_name}");
    }

    public function getFirstStageAttribute()
    {
        return $this->judges_stages->sortBy('start_date')->first()?->position ?? '—';
    }

    protected $appends = ['full_name'];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image
            ? Storage::disk('public')->url($this->image)
            : null; // ❗ null guard, aks holda Storage::url(null) bo‘ladi
    }


    public function judge_activity_entries()
    {
        return $this->hasOne(JudgeActivityEntry::class, 'judge_id');
    }

    public function appealCassations(): BelongsToMany
    {
        return $this->belongsToMany(AppealCassation::class, 'appeal_cassation_judge', 'judge_id', 'appeal_cassation_id')
            ->withPivot(['applied_score', 'role', 'weight'])
            ->withTimestamps();
    }

    public function getRatingAttribute(): float
    {
        // adding_rating ga qo‘shamiz (faqat entry bor bo‘lsa)
        $adding = (float)($this->adding_rating ?? 0);
        if ($this->judge_activity_entries()->exists()) {
            $adding += 5.0;
        }

        return
            (float)($this->quality_score ?? 0)
            + (float)($this->etiquette_score ?? 0)
            + (float)($this->ethics_score ?? 0)
            + (float)($this->foreign_language_bonus ?? 0)
            + $adding;
    }

    public function proceedings()
    {
        return $this->hasMany(\App\Models\Proceeding::class, 'judge_id', 'id');
    }

    public function qualification()
    {
        return $this->hasMany(Qualification::class, 'judge_id');
    }

    public function academicQualification()
    {
        return $this->hasMany(AcademicQualification::class, 'judge_id');
    }

    public function penaltiesApplied()
    {
        return $this->hasMany(\App\Models\AppliedPenalty::class, 'judge_id');
    }

    public function scoreActivities()
    {
        return $this->hasMany(ScoreActivity::class);
    }

    public function getInspectionExpireAtAttribute(): ?Carbon
    {
        if (!$this->inspection_qualification_dates) {
            return null;
        }

        return Carbon::parse($this->inspection_qualification_dates)->addYear();
    }

}

