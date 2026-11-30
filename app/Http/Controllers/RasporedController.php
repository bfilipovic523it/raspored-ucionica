<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ucionica;
use App\Models\Termin;
use Illuminate\Support\Facades\DB;
use App\Http\Resources\TerminResource;


class RasporedController extends Controller
{
    public function kalendar()
    {
        $ucionice = Ucionica::orderBy('naziv')->get();

        $vremena = [];
        for ($minut = 9 * 60; $minut <= 21 * 60; $minut += 15) {
            $sat = intdiv($minut, 60);         
            $ostatak = $minut % 60;           
            $vremena[] = sprintf('%02d:%02d', $sat, $ostatak);   
        }

        return view('raspored.kalendar', [
            'ucionice' => $ucionice,
            'vremena' => $vremena,
        ]);
    }

    public function termini(Request $request)
    {
        $podaci = $request->validate([
            'datum' => ['required', 'date_format:Y-m-d'],
        ]);

        $termini = Termin::where('datum', $podaci['datum'])
            ->vidljiviZa($request->user())
            ->with('nastavnici')
            ->orderBy('vreme_pocetka')
            ->get();

        return TerminResource::collection($termini);
    }

    public function sacuvaj(Request $request)
    {
        // 1) Provera podataka
        $podaci = $request->validate([
            'ucionica_id'   => ['required', 'exists:ucionicas,id'],
            'datum'         => ['required', 'date_format:Y-m-d'],
            'vreme_pocetka' => ['required', 'date_format:H:i', 'after_or_equal:09:00'],
            'vreme_kraja'   => ['required', 'date_format:H:i', 'after:vreme_pocetka', 'before_or_equal:21:00'],
            'naziv'         => ['required', 'string', 'max:255'],
            'opis'          => ['nullable', 'string'],
        ]);

        // 2) Provera preklapanja i upis, u jednoj transakciji.
        return DB::transaction(function () use ($podaci, $request) {
            Ucionica::lockForUpdate()->find($podaci['ucionica_id']);

            $preklapaSe = Termin::where('ucionica_id', $podaci['ucionica_id'])
                ->where('datum', $podaci['datum'])
                ->whereIn('status', ['ceka', 'potvrdjen'])      
                ->where('vreme_pocetka', '<', $podaci['vreme_kraja']) 
                ->where('vreme_kraja', '>', $podaci['vreme_pocetka'])  
                ->exists();

            if ($preklapaSe) {
                return response()->json([
                    'message' => 'U ovoj učionici već postoji termin u to vreme (potvrđen ili na čekanju).',
                ], 422);
            }

            $termin = Termin::create([
                ...$podaci,                             
                'user_id' => $request->user()->id,     
                'created_by' => $request->user()->id,
                'status' => 'ceka',                      
            ]);

            return new TerminResource($termin);
        });
    }

    /**
     * Admin menja status termina
    */
    public function promeniStatus(Request $request, Termin $termin)
    {
        abort_unless($request->user()->jeAdmin(), 403);

        $podaci = $request->validate([
            'status' => ['required', 'in:potvrdjen,odbijen,ceka'],
        ]);

        return DB::transaction(function () use ($podaci, $termin, $request) {
            if ($podaci['status'] !== 'odbijen') {
                Ucionica::lockForUpdate()->find($termin->ucionica_id);

                $preklapaSe = Termin::where('ucionica_id', $termin->ucionica_id)
                    ->where('datum', $termin->datum)
                    ->where('id', '!=', $termin->id)
                    ->whereIn('status', ['ceka', 'potvrdjen'])
                    ->where('vreme_pocetka', '<', $termin->vreme_kraja)
                    ->where('vreme_kraja', '>', $termin->vreme_pocetka)
                    ->exists();

                if ($preklapaSe) {
                    return response()->json([
                        'message' => 'Termin se preklapa sa drugim terminom u istoj učionici.',
                    ], 422);
                }
            }

            $termin->update([
                'status' => $podaci['status'],
                'updated_by' => $request->user()->id,
            ]);

            return new TerminResource($termin);
        });
    }

    public function brojPojava(Termin $termin)
    {
        return response()->json(['broj' => Termin::ovajISledeci($termin)->count()]);
    }

    public function obrisi(Request $request, Termin $termin)
    {
        if ($request->boolean('i_sledeci')) {
            $obrisano = Termin::ovajISledeci($termin)->delete();
        } else {
            $termin->delete();
            $obrisano = 1;
        }

        return response()->json(['obrisano' => $obrisano]);
    }

    public function izmeni(Request $request, Termin $termin)
    {
        $iSledeci = $request->boolean('i_sledeci');

        $podaci = $request->validate([
            'naziv' => ['required', 'string', 'max:255'],
            'opis' => ['nullable', 'string'],
            'ucionica_id' => ['required', 'exists:ucionicas,id'],
            'datum' => [$iSledeci ? 'prohibited' : 'required', 'date_format:Y-m-d'],
            'vreme_pocetka' => ['required', 'date_format:H:i', 'after_or_equal:09:00'],
            'vreme_kraja' => ['required', 'date_format:H:i', 'after:vreme_pocetka', 'before_or_equal:21:00'],
        ], [
            'naziv.required' => 'Upišite naziv.',
            'datum.prohibited' => 'Datum se ne menja kada se menja cela serija.',
            'vreme_kraja.after' => 'Kraj mora biti posle početka.',
            'vreme_pocetka.after_or_equal' => 'Termin ne može početi pre 09:00.',
            'vreme_kraja.before_or_equal' => 'Termin mora da se završi do 21:00.',
        ]);

        return DB::transaction(function () use ($termin, $iSledeci, $podaci, $request) {
            $ciljevi = $iSledeci ? Termin::ovajISledeci($termin)->get() : collect([$termin]);
            $idCiljeva = $ciljevi->pluck('id');

            Ucionica::lockForUpdate()->find($podaci['ucionica_id']);

            $sudari = [];
            foreach ($ciljevi as $cilj) {
                if ($cilj->status === 'odbijen') {
                    continue;
                }

                $datum = $podaci['datum'] ?? $cilj->datum->format('Y-m-d');

                $sudar = Termin::where('ucionica_id', $podaci['ucionica_id'])
                    ->where('datum', $datum)
                    ->whereNotIn('id', $idCiljeva)
                    ->whereIn('status', ['ceka', 'potvrdjen'])
                    ->where('vreme_pocetka', '<', $podaci['vreme_kraja'])
                    ->where('vreme_kraja', '>', $podaci['vreme_pocetka'])
                    ->first();

                if ($sudar) {
                    $sudari[] = date('d.m.Y.', strtotime($datum)) . ': „' . $sudar->naziv . '“ ('
                        . substr($sudar->vreme_pocetka, 0, 5) . '–' . substr($sudar->vreme_kraja, 0, 5) . ')';
                }
            }

            if ($sudari) {
                return response()->json([
                    'message' => 'Izmena nije sačuvana, jer bi se termin preklopio sa: ' . implode('; ', array_slice($sudari, 0, 10))
                        . (count($sudari) > 10 ? ' ... i još ' . (count($sudari) - 10) . '.' : '.'),
                ], 422);
            }

            $izmene = [
                'naziv' => $podaci['naziv'],
                'opis' => $podaci['opis'] ?? null,
                'ucionica_id' => $podaci['ucionica_id'],
                'vreme_pocetka' => $podaci['vreme_pocetka'],
                'vreme_kraja' => $podaci['vreme_kraja'],
                'updated_by' => $request->user()->id,
            ];

            if (! $iSledeci) {
                $izmene['datum'] = $podaci['datum'];
            }

            Termin::whereIn('id', $idCiljeva)->update($izmene);

            return response()->json(['izmenjeno' => $idCiljeva->count()]);
        });
    }
}
