<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;


class SanteController extends Controller
{
    /** Indicateurs agrégés et anonymisés uniquement : aucune donnée de santé nominative. */
    public function index()
    {
        return view('sante.index');
    }
}
