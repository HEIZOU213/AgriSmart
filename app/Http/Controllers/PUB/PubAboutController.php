<?php

namespace App\Http\Controllers\PUB;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PubAboutController extends Controller
{
    public function index()
    {
        // Mengarah ke file: resources/views/tentang/index.blade.php
        // Penulisan view menggunakan tanda titik (.) sebagai pemisah folder
        return view('pub.pub_tentang.index');
    }
}

