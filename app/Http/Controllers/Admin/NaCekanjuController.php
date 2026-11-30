<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Termin;

class NaCekanjuController extends Controller
{
    public function index()
    {
        $termini = Termin::where('status', 'ceka')
            ->with(['ucionica', 'nastavnici'])
            ->orderBy('datum')
            ->orderBy('vreme_pocetka')
            ->paginate(25);

        return view('admin.na-cekanju', ['termini' => $termini]);
    }
}
