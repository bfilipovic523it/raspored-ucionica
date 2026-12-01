<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GooglePrijavaController extends Controller
{
    public function preusmeri()
    {
        return Socialite::driver('google')
            ->with([
                'hd' => config('raspored.dozvoljeni_domen'),
                'prompt' => 'select_account',
            ])
            ->redirect();
    }

    public function povratak(Request $request)
    {
        try {
            $googleKorisnik = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Google prijava nije uspela: ' . $e->getMessage());

            return $this->odbij('Prijava preko Google naloga nije uspela. Pokušajte ponovo.');
        }

        $mejl = strtolower(trim((string) $googleKorisnik->getEmail()));

        $potvrdjen = $googleKorisnik->user['email_verified'] ?? false;
        if ($potvrdjen !== true && $potvrdjen !== 'true') {
            return $this->odbij('Google nalog nema potvrđenu mejl adresu.');
        }

        $domen = strtolower((string) config('raspored.dozvoljeni_domen'));
        if (substr(strrchr($mejl, '@') ?: '', 1) !== $domen) {
            return $this->odbij("Izabrali ste nalog {$mejl}. Prijava je dozvoljena samo sa @{$domen} nalogom.");
        }

        $korisnik = User::where('email', $mejl)->first();
        if ($korisnik === null) {
            return $this->odbij("Nalog {$mejl} nije registrovan u aplikaciji. Obratite se administratoru.");
        }

        Auth::login($korisnik);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function odbij(string $poruka)
    {
        return redirect()->route('login')->with('greska', $poruka);
    }
}
