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

    public function scopeIsteSerije($upit, Termin $termin)
    {
        $upit->where('ucionica_id', $termin->ucionica_id)
            ->where('vreme_pocetka', $termin->vreme_pocetka)
            ->where('vreme_kraja', $termin->vreme_kraja)
            ->where('naziv', $termin->naziv)
            ->whereRaw('DAYOFWEEK(datum) = ?', [$termin->datum->dayOfWeek + 1]);

        return $termin->raspored_id === null
            ? $upit->whereNull('raspored_id')
            : $upit->where('raspored_id', $termin->raspored_id);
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
