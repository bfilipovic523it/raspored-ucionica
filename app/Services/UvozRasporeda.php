<?php

namespace App\Services;

use App\Models\Raspored;
use App\Models\Termin;
use App\Models\Ucionica;
use App\Models\User;
use Illuminate\Support\Facades\DB;

abstract class UvozRasporeda
{
    protected array $greske = [];

    public function upisi(Raspored $raspored, array $termini, int $adminId): void
    {
        $sada = now();
        $nastavniciPoKljucu = [];

        foreach ($termini as $termin) {
            $nastavniciPoKljucu[$this->kljucTermina($termin)] = $termin['nastavnici'];
        }

        foreach (array_chunk($termini, 500) as $grupa) {
            Termin::insert(array_map(function ($termin) use ($raspored, $adminId, $sada) {
                unset($termin['nastavnici']);

                return $termin + [
                    'raspored_id' => $raspored->id,
                    'created_by' => $adminId,
                    'status' => 'potvrdjen',
                    'created_at' => $sada,
                    'updated_at' => $sada,
                ];
            }, $grupa));
        }

        $veze = [];
        $upisani = Termin::where('raspored_id', $raspored->id)
            ->get(['id', 'ucionica_id', 'datum', 'vreme_pocetka', 'vreme_kraja', 'naziv']);

        foreach ($upisani as $termin) {
            $kljuc = $this->kljucTermina([
                'ucionica_id' => $termin->ucionica_id,
                'datum' => $termin->datum->format('Y-m-d'),
                'vreme_pocetka' => substr($termin->vreme_pocetka, 0, 5),
                'vreme_kraja' => substr($termin->vreme_kraja, 0, 5),
                'naziv' => $termin->naziv,
            ]);

            foreach ($nastavniciPoKljucu[$kljuc] ?? [] as $nastavnikId) {
                $veze[] = ['termin_id' => $termin->id, 'user_id' => $nastavnikId];
            }
        }

        foreach (array_chunk($veze, 500) as $grupa) {
            DB::table('termin_user')->insert($grupa);
        }
    }

    protected function proveriDuplikate(array $termini): void
    {
        if (! $termini) {
            return;
        }

        $datumi = array_column($termini, 'datum');

        $postojeci = Termin::with('raspored')
            ->whereBetween('datum', [min($datumi), max($datumi)])
            ->whereIn('status', ['ceka', 'potvrdjen'])
            ->get(['ucionica_id', 'datum', 'vreme_pocetka', 'vreme_kraja', 'naziv', 'raspored_id'])
            ->keyBy(fn ($termin) => $this->kljucTermina([
                'ucionica_id' => $termin->ucionica_id,
                'datum' => $termin->datum->format('Y-m-d'),
                'vreme_pocetka' => substr($termin->vreme_pocetka, 0, 5),
                'vreme_kraja' => substr($termin->vreme_kraja, 0, 5),
                'naziv' => $termin->naziv,
            ]));

        $duplikati = array_filter($termini, fn ($termin) => isset($postojeci[$this->kljucTermina($termin)]));

        if (! $duplikati) {
            return;
        }

        $uvozi = collect($duplikati)
            ->map(fn ($termin) => $postojeci[$this->kljucTermina($termin)]->raspored?->naziv)
            ->filter()
            ->unique()
            ->map(fn ($naziv) => "„{$naziv}“")
            ->implode(', ');

        $this->greske[] = count($duplikati) . ' termina iz fajla već postoji u bazi (isti predmet, učionica, datum i vreme).'
            . ($uvozi ? " Verovatno je ovaj raspored već uvezen kao $uvozi." : '');

        foreach (array_slice($duplikati, 0, 5) as $termin) {
            $this->greske[] = 'Već postoji: ' . date('d.m.Y.', strtotime($termin['datum'])) . ' '
                . $termin['vreme_pocetka'] . '–' . $termin['vreme_kraja'] . ' „' . $termin['naziv'] . '“';
        }
    }

    protected function kljucTermina(array $termin): string
    {
        return implode('|', [
            $termin['ucionica_id'], $termin['datum'],
            $termin['vreme_pocetka'], $termin['vreme_kraja'], $termin['naziv'],
        ]);
    }

    public function preklapanja(Raspored $raspored): array
    {
        return DB::table('termins as novi')
            ->join('termins as postojeci', function ($spoj) {
                $spoj->on('postojeci.ucionica_id', '=', 'novi.ucionica_id')
                    ->on('postojeci.datum', '=', 'novi.datum')
                    ->on('postojeci.vreme_pocetka', '<', 'novi.vreme_kraja')
                    ->on('postojeci.vreme_kraja', '>', 'novi.vreme_pocetka');
            })
            ->join('ucionicas', 'ucionicas.id', '=', 'novi.ucionica_id')
            ->where('novi.raspored_id', $raspored->id)
            ->where(function ($q) use ($raspored) {
                $q->whereNull('postojeci.raspored_id')
                    ->orWhere('postojeci.raspored_id', '!=', $raspored->id);
            })
            ->whereIn('postojeci.status', ['ceka', 'potvrdjen'])
            ->orderBy('novi.datum')
            ->orderBy('novi.vreme_pocetka')
            ->get([
                'novi.naziv as novi_naziv', 'novi.datum', 'novi.vreme_pocetka', 'novi.vreme_kraja',
                'ucionicas.naziv as ucionica', 'postojeci.naziv as postojeci_naziv',
                'postojeci.vreme_pocetka as postojeci_pocetak', 'postojeci.vreme_kraja as postojeci_kraj',
            ])
            ->map(fn ($p) => date('d.m.Y.', strtotime($p->datum)) . ' ' . $p->ucionica . ' '
                . substr($p->vreme_pocetka, 0, 5) . '–' . substr($p->vreme_kraja, 0, 5) . ': „' . $p->novi_naziv
                . '“ se preklapa sa „' . $p->postojeci_naziv . '“ ('
                . substr($p->postojeci_pocetak, 0, 5) . '–' . substr($p->postojeci_kraj, 0, 5) . ')')
            ->all();
    }

    protected function procitajCsv(string $putanja, array $obavezneKolone, string $opisFajla): array
    {
        $fajl = fopen($putanja, 'r');
        if ($fajl === false) {
            $this->greske[] = "$opisFajla ne može da se otvori.";
            return [];
        }

        if (fread($fajl, 3) !== "\xEF\xBB\xBF") {
            rewind($fajl);
        }

        $zaglavlje = fgetcsv($fajl);
        if ($zaglavlje === false) {
            fclose($fajl);
            $this->greske[] = "$opisFajla je prazan.";
            return [];
        }

        $zaglavlje = array_map('trim', $zaglavlje);

        $nedostaju = array_diff($obavezneKolone, $zaglavlje);
        if ($nedostaju) {
            fclose($fajl);
            $this->greske[] = "$opisFajla nema kolone: " . implode(', ', $nedostaju) . '.';
            return [];
        }

        $redovi = [];
        $brojReda = 1;

        while (($vrednosti = fgetcsv($fajl)) !== false) {
            $brojReda++;

            if (count(array_filter($vrednosti, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $red = [];
            foreach ($zaglavlje as $i => $kolona) {
                $red[$kolona] = $vrednosti[$i] ?? '';
            }
            $redovi[$brojReda] = $red;
        }

        fclose($fajl);

        return $redovi;
    }

    protected function ucitajProfesore(): array
    {
        $profesori = [];
        foreach (User::all(['id', 'name']) as $korisnik) {
            $profesori[$this->normalizujIme($korisnik->name)] = $korisnik->id;
        }

        return $profesori;
    }

    protected function ucitajUcionice(): array
    {
        return Ucionica::pluck('id', 'naziv')->all();
    }

    protected function normalizujIme(string $ime): string
    {
        $ime = mb_strtolower(trim($ime));
        $ime = strtr($ime, ['đ' => 'dj', 'č' => 'c', 'ć' => 'c', 'š' => 's', 'ž' => 'z']);

        return preg_replace('/\s+/', ' ', $ime);
    }
}
