<?php

namespace App\Http\Controllers;

class KontakController extends Controller
{
    public function index()
    {
        $kontak = [
            'email' => 'latihan@example.com',
            'telepon' => '0812-3456-7890',
        ];

        return view('kontak', compact('kontak'));
    }
}
