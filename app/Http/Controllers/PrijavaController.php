<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PrijavaController extends Controller
{
    /**
     * Stranica za prijavu (dugme za Google prijavu)
    */
    public function forma()
    {
        return view('auth.login');
    }

    /**
     * Odjava
    */
    public function odjava(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

}
