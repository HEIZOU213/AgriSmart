<?php

namespace App\Http\Controllers\MKP;

use App\Http\Controllers\Controller;

class MkpPetaniDashboardController extends Controller
{
    public function index()
    {
        return redirect()->route('portal.index');
    }
}
