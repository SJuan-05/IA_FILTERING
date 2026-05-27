<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Registro de nuevo usuario y generación de Token OAuth2
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:4',
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        // Generamos el token de Passport
        $token = $user->createToken('RetailToken')->accessToken;

        return response()->json([
            'status' => 'success',
            'user'   => $user,
            'token'  => $token
        ], 201);
    }

    /**
     * Login de usuario y generación de Token OAuth2
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            $token = $user->createToken('RetailToken')->accessToken;

            return response()->json([
                'status' => 'success',
                'user'   => $user,
                'token'  => $token
            ]);
        }

        return response()->json([
            'error' => 'Las credenciales no coinciden con nuestros registros.'
        ], 401);
    }
}
