<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // POST /api/login
    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:255'],
        ]);

        // O campo login aceita o email ou o username
        $user = User::where('email', $data['login'])
            ->orWhere('username', $data['login'])
            ->first();

        // A mesma mensagem nos dois casos, para não revelar que contas existem
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => ['Credenciais inválidas.'],
            ]);
        }

        // O nome do token identifica o dispositivo (ex.: telemóvel, Postman)
        $deviceName = 'api';
        if (isset($data['device_name'])) {
            $deviceName = $data['device_name'];
        }

        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    // POST /api/logout
    public function logout()
    {
        // Só apaga o token deste pedido; os outros dispositivos continuam com sessão
        auth()->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    // GET /api/me
    public function me()
    {
        return new UserResource(auth()->user());
    }
}
