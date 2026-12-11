<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    // új user regisztrálás
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
        ]);
    }

    // user bejelentkezése
    public function login(Request $request)
    {

    }

    // user adatainak lekérése
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    // user kijelentkezése
    public function logout(Request $request)
    {

    }
}
