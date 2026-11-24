<?php

namespace App\Services;

use DateTime;

class UvozRasporedaTestiranja extends UvozRasporeda
{
    private const KOLONE = ['Predmet', 'Profesor', 'Učionice', 'Vreme', 'Datum'];

    public function pripremi(string $putanjaRasporeda): array
    {
        $this->greske = [];

        $redovi = $this->procitajCsv($putanjaRasporeda, self::KOLONE, 'Fajl sa rasporedom');
        if ($this->greske) {
            return ['termini' => [], 'greske' => $this->greske];
        }

        $profesori = $this->ucitajProfesore();
        $ucionice = $this->ucitajUcionice();

        $nepoznatiProfesori = [];
        $nepoznateUcionice = [];
        $greskeRedova = [];
        $termini = [];

        foreach ($redovi as $brojReda => $red) {
            $ispravanRed = true;

            $imeProfesora = trim($red['Profesor']);
            $profesorId = $profesori[$this->normalizujIme($imeProfesora)] ?? null;
            if ($profesorId === null) {
                $nepoznatiProfesori[$imeProfesora][] = $brojReda;
                $ispravanRed = false;
            }

            $ucioniceReda = [];
            foreach (explode(',', $red['Učionice']) as $deo) {
                $naziv = trim($deo);
                if ($naziv === '') {
                    continue;
                }
                if (isset($ucionice[$naziv])) {
                    $ucioniceReda[] = $ucionice[$naziv];
                } else {
                    $nepoznateUcionice[$naziv][] = $brojReda;
                    $ispravanRed = false;
                }
            }
            if (! $ucioniceReda && $ispravanRed) {
                $greskeRedova[] = "Red $brojReda: nije navedena nijedna učionica.";
                $ispravanRed = false;
            }

            $vremena = [];
            foreach (explode(',', $red['Vreme']) as $deo) {
                $deo = trim($deo);
                if ($deo === '') {
                    continue;
                }
                $vreme = $this->procitajVreme($deo);
                if ($vreme === null) {
                    $greskeRedova[] = "Red $brojReda: neispravno vreme „{$deo}“ (očekuje se npr. 9-12 ili 12.30-15.30).";
                    $ispravanRed = false;
                } else {
                    $vremena[] = $vreme;
                }
            }
            if (! $vremena && $ispravanRed) {
                $greskeRedova[] = "Red $brojReda: nije navedeno nijedno vreme.";
                $ispravanRed = false;
            }

            $datum = $this->procitajDatum(trim($red['Datum']));
            if ($datum === null) {
                $greskeRedova[] = "Red $brojReda: neispravan datum „" . trim($red['Datum']) . '“ (očekuje se npr. 14.11.2026.).';
                $ispravanRed = false;
            }

            if (! $ispravanRed) {
                continue;
            }

            foreach (array_unique($ucioniceReda) as $ucionicaId) {
                foreach ($vremena as $vreme) {
                    $termin = [
                        'ucionica_id' => $ucionicaId,
                        'user_id' => $profesorId,
                        'nastavnici' => [$profesorId],
                        'naziv' => trim($red['Predmet']),
                        'opis' => null,
                        'datum' => $datum,
                        'vreme_pocetka' => $vreme['pocetak'],
                        'vreme_kraja' => $vreme['kraj'],
                    ];

                    $kljuc = $this->kljucTermina($termin);

                    if (isset($termini[$kljuc])) {
                        $termini[$kljuc]['nastavnici'] = array_values(array_unique(
                            [...$termini[$kljuc]['nastavnici'], $profesorId]
                        ));
                    } else {
                        $termini[$kljuc] = $termin;
                    }
                }
            }
        }

        foreach ($nepoznatiProfesori as $ime => $brojeviRedova) {
            $this->greske[] = "Nepoznat nastavnik „{$ime}“ (redovi: " . implode(', ', $brojeviRedova) . ').';
        }
        foreach ($nepoznateUcionice as $naziv => $brojeviRedova) {
            $this->greske[] = "Nepoznata učionica „{$naziv}“ (redovi: " . implode(', ', array_unique($brojeviRedova)) . ').';
        }
        array_push($this->greske, ...$greskeRedova);

        if (! $this->greske) {
            $this->proveriDuplikate(array_values($termini));
        }

        return [
            'termini' => $this->greske ? [] : array_values($termini),
            'greske' => $this->greske,
        ];
    }

    private function procitajVreme(string $vreme): ?array
    {
        if (! preg_match('/^(\d{1,2})(?:[.:](\d{2}))?\s*-\s*(\d{1,2})(?:[.:](\d{2}))?$/', $vreme, $delovi)) {
            return null;
        }

        $satPocetka = (int) $delovi[1];
        $minutPocetka = (int) ($delovi[2] ?? 0);
        $satKraja = (int) $delovi[3];
        $minutKraja = (int) ($delovi[4] ?? 0);

        if ($satPocetka > 23 || $satKraja > 23 || $minutPocetka > 59 || $minutKraja > 59) {
            return null;
        }

        $pocetak = sprintf('%02d:%02d', $satPocetka, $minutPocetka);
        $kraj = sprintf('%02d:%02d', $satKraja, $minutKraja);

        if ($pocetak >= $kraj) {
            return null;
        }

        return ['pocetak' => $pocetak, 'kraj' => $kraj];
    }

    private function procitajDatum(string $datum): ?string
    {
        foreach (['d.m.Y.', 'd.m.Y', 'j.n.Y.', 'j.n.Y', 'Y-m-d'] as $format) {
            $rezultat = DateTime::createFromFormat('!' . $format, $datum);
            if ($rezultat !== false && $rezultat->format($format) === $datum) {
                return $rezultat->format('Y-m-d');
            }
        }

        return null;
    }
}
