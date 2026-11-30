<?php

namespace App\Services;

class UvozRasporedaNastave extends UvozRasporeda
{
    private const DANI = ['PON', 'UTO', 'SRE', 'ČET', 'PET', 'SUB', 'NED'];

    private const KOLONE = ['Predmet', 'Profesor', 'Grupe', 'Učionica', 'Termin'];

    public function pripremi(string $putanjaRasporeda, string $putanjaDana): array
    {
        $this->greske = [];

        $datumiPoDanu = $this->procitajDane($putanjaDana);
        $termini = $this->procitajRaspored($putanjaRasporeda, $datumiPoDanu);

        if (! $this->greske) {
            $this->proveriDuplikate($termini);
        }

        return [
            'termini' => $this->greske ? [] : $termini,
            'greske' => $this->greske,
        ];
    }

    private function procitajDane(string $putanja): array
    {
        $redovi = $this->procitajCsv($putanja, ['datum', 'dan'], 'Fajl sa danima');
        $datumiPoDanu = [];
        $vidjeniDatumi = [];

        foreach ($redovi as $brojReda => $red) {
            $datum = trim($red['datum']);
            $dan = mb_strtoupper(trim($red['dan']));

            if (! $this->ispravanDatum($datum)) {
                $this->greske[] = "Fajl sa danima, red $brojReda: neispravan datum „{$datum}“ (očekuje se npr. 2026-09-28).";
                continue;
            }

            if (! in_array($dan, self::DANI, true)) {
                $this->greske[] = "Fajl sa danima, red $brojReda: nepoznat dan „{$dan}“ (dozvoljeno: " . implode(', ', self::DANI) . ').';
                continue;
            }

            if (isset($vidjeniDatumi[$datum])) {
                $this->greske[] = "Fajl sa danima, red $brojReda: datum $datum se ponavlja (prvi put u redu {$vidjeniDatumi[$datum]}).";
                continue;
            }

            $vidjeniDatumi[$datum] = $brojReda;
            $datumiPoDanu[$dan][] = $datum;
        }

        return $datumiPoDanu;
    }

    private function procitajRaspored(string $putanja, array $datumiPoDanu): array
    {
        $redovi = $this->procitajCsv($putanja, self::KOLONE, 'Fajl sa rasporedom');

        $ucionice = $this->ucitajUcionice();
        $profesori = $this->ucitajProfesore();

        $termini = [];

        foreach ($redovi as $brojReda => $red) {
            $nazivUcionice = trim($red['Učionica']);
            $imeProfesora = trim($red['Profesor']);
            $termin = trim($red['Termin']);
            $ispravanRed = true;

            if (! isset($ucionice[$nazivUcionice])) {
                $this->greske[] = "Red $brojReda: nepoznata učionica „{$nazivUcionice}“.";
                $ispravanRed = false;
            }

            $profesorId = $profesori[$this->normalizujIme($imeProfesora)] ?? null;
            if ($profesorId === null) {
                $this->greske[] = "Red $brojReda: nepoznat profesor „{$imeProfesora}“.";
                $ispravanRed = false;
            }

            $vreme = $this->procitajTermin($termin);
            if ($vreme === null) {
                $this->greske[] = "Red $brojReda: neispravan termin „{$termin}“ (očekuje se npr. „PON 09:15–10“).";
                $ispravanRed = false;
            } elseif (empty($datumiPoDanu[$vreme['dan']])) {
                $this->greske[] = "Red $brojReda: za dan {$vreme['dan']} nema nijednog datuma u fajlu sa danima.";
                $ispravanRed = false;
            }

            if (! $ispravanRed) {
                continue;
            }

            foreach ($datumiPoDanu[$vreme['dan']] as $datum) {
                $termini[] = [
                    'ucionica_id' => $ucionice[$nazivUcionice],
                    'user_id' => $profesorId,
                    'serija' => $brojReda,
                    'nastavnici' => [$profesorId],
                    'naziv' => trim($red['Predmet']),
                    'opis' => trim($red['Grupe']) ?: null,
                    'datum' => $datum,
                    'vreme_pocetka' => $vreme['pocetak'],
                    'vreme_kraja' => $vreme['kraj'],
                ];
            }
        }

        return $termini;
    }

    private function procitajTermin(string $termin): ?array
    {
        $uzorak = '/^(' . implode('|', self::DANI) . ')\s+(\d{1,2}):(\d{2})\s*[–—-]\s*(\d{1,2})(?::(\d{2}))?$/u';

        if (! preg_match($uzorak, mb_strtoupper($termin), $delovi)) {
            return null;
        }

        $pocetak = sprintf('%02d:%02d', $delovi[2], $delovi[3]);
        $kraj = sprintf('%02d:%02d', $delovi[4], $delovi[5] ?? 0);

        if ($pocetak >= $kraj) {
            return null;
        }

        return ['dan' => $delovi[1], 'pocetak' => $pocetak, 'kraj' => $kraj];
    }

    private function ispravanDatum(string $datum): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $datum, $delovi)) {
            return false;
        }

        return checkdate((int) $delovi[2], (int) $delovi[3], (int) $delovi[1]);
    }
}
