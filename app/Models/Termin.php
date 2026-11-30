<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Termin extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::created(function (Termin $termin) {
            $termin->nastavnici()->syncWithoutDetaching([$termin->user_id]);
        });
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'ucionica_id',
        'user_id',
        'raspored_id',
        'serija',
        'created_by',
        'updated_by',
        'naziv',
        'opis',
        'datum',
        'vreme_pocetka',
        'vreme_kraja',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'ucionica_id' => 'integer',
            'user_id' => 'integer',
            'raspored_id' => 'integer',
            'serija' => 'integer',
            'created_by' => 'integer',
            'updated_by' => 'integer',
            'datum' => 'date',
        ];
    }

    public function ucionica(): BelongsTo
    {
        return $this->belongsTo(Ucionica::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function raspored(): BelongsTo
    {
        return $this->belongsTo(Raspored::class);
    }

    public function nastavnici(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
    }

    public function scopeOvajISledeci($upit, Termin $termin)
    {
        if ($termin->serija === null) {
            return $upit->whereKey($termin->id);
        }

        return $upit->where('raspored_id', $termin->raspored_id)
            ->where('serija', $termin->serija)
            ->where('datum', '>=', $termin->datum->format('Y-m-d'));
    }

    public function scopeNastavnika($upit, int $nastavnikId)
    {
        return $upit->whereHas('nastavnici', function ($q) use ($nastavnikId) {
            $q->where('users.id', $nastavnikId);
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeVidljiviZa($upit, User $korisnik)
    {
        if ($korisnik->jeAdmin()) {
            return $upit;
        }

        return $upit->whereIn('status', ['potvrdjen', 'ceka']);
    }
}
