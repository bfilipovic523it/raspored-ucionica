<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Raspored;
use App\Models\Termin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $pretraga = trim((string) $request->query('pretraga'));

        $korisnici = User::query()
            ->when($pretraga !== '', function ($upit) use ($pretraga) {
                $upit->where(function ($q) use ($pretraga) {
                    $q->where('name', 'like', "%{$pretraga}%")
                        ->orWhere('email', 'like', "%{$pretraga}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.user.index', [
            'korisnici' => $korisnici,
            'pretraga' => $pretraga,
        ]);
    }

    public function create()
    {
        return view('admin.user.create', ['korisnik' => new User(['uloga' => 'nastavnik'])]);
    }

    public function store(Request $request)
    {
        $korisnik = User::create($this->proveri($request));

        return redirect()->route('admin.user.index')
            ->with('poruka', 'Korisnik „' . $korisnik->name . '" je dodat.');
    }

    public function show(User $user)
    {
        return redirect()->route('admin.user.edit', $user);
    }

    public function edit(User $user)
    {
        return view('admin.user.edit', ['korisnik' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $podaci = $this->proveri($request, $user);

        if ($user->is($request->user()) && $podaci['uloga'] !== 'admin') {
            return back()->withInput()->withErrors(['uloga' => 'Ne možete sebi oduzeti ulogu administratora.']);
        }

        $user->update($podaci);

        return redirect()->route('admin.user.index')
            ->with('poruka', 'Korisnik „' . $user->name . '" je izmenjen.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->with('greska', 'Ne možete obrisati sopstveni nalog.');
        }

        $povezan = Termin::where('user_id', $user->id)
                ->orWhere('created_by', $user->id)
                ->orWhere('updated_by', $user->id)
                ->exists()
            || DB::table('termin_user')->where('user_id', $user->id)->exists()
            || Raspored::where('user_id', $user->id)->exists();

        if ($povezan) {
            return back()->with('greska', 'Korisnik „' . $user->name . '" ne može da se obriše jer je povezan sa terminima ili uvezenim rasporedima.');
        }

        $user->delete();

        return back()->with('poruka', 'Korisnik „' . $user->name . '" je obrisan.');
    }

    private function proveri(Request $request, ?User $korisnik = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($korisnik?->id)],
            'uloga' => ['required', 'in:admin,nastavnik'],
        ], [
            'name.required' => 'Upišite ime i prezime.',
            'email.required' => 'Upišite mejl.',
            'email.email' => 'Mejl nije ispravan.',
            'email.unique' => 'Korisnik sa tim mejlom već postoji.',
            'uloga.in' => 'Uloga mora biti admin ili nastavnik.',
        ]);
    }
}
