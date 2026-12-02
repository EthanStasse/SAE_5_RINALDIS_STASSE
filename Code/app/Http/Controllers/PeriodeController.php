<?php

namespace App\Http\Controllers;

use App\Models\Periode;
use Illuminate\Contracts\View\View;

class PeriodeController extends Controller
{
    public function show(Periode $periode): View
    {
        return view('paniers.periode', ['periode' => $periode]);
    }
}
