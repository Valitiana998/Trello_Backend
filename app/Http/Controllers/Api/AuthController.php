<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\PasswordResetToken;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Auth\Events\PasswordReset;

class AuthController extends Controller
{
    // Création de compte
    public function register(RegisterRequest $request)
    {
        $user  = User::create($request->validated());
        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user'  => $user,
            'token' => $token,
        ], 201);
    }

    // Connexion
    public function login(LoginRequest $request)
    {
        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Email ou mot de passe incorrect',
            ], 401);
        }

        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'user'  => $user,
            'token' => $token,
        ]);
    }

    // Déconnexion
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Déconnecté']);
    }

    // Utilisateur connecté
    public function me(Request $request)
    {
        return response()->json($request->user());
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'nom' => ['sometimes', 'required', 'string', 'max:100'],
            'prenom' => ['sometimes', 'required', 'string', 'max:100'],
            'telephone' => ['sometimes', 'required', 'string', 'max:20'],
            'email' => ['sometimes', 'required', 'email', 'unique:mongodb.users,email,' . $user->getKey()],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
        ]);
        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }
        $user->fill($data);
        $user->save();

        return response()->json($user);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $request->email)->first();
        if ($user) {
            $token = Str::random(64);
            PasswordResetToken::where('email', $user->email)->delete();
            PasswordResetToken::create([
                'email' => $user->email,
                'token' => Hash::make($token),
                'created_at' => now(),
            ]);
            $frontendUrl = rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/');
            $resetUrl = $frontendUrl . '/?reset_token=' . urlencode($token) . '&email=' . urlencode($user->email);
            Mail::raw("Pour réinitialiser votre mot de passe, ouvrez ce lien (valable 60 minutes) :\n\n{$resetUrl}", function ($message) use ($user) {
                $message->to($user->email)->subject('Réinitialisation de votre mot de passe');
            });
        }

        return response()->json(['message' => 'Si cette adresse existe, un lien de réinitialisation a été envoyé.']);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $reset = PasswordResetToken::where('email', $request->email)->first();
        abort_unless($reset && Hash::check($request->token, $reset->token), 422, 'Le lien de réinitialisation est invalide ou expiré.');
        abort_if(Carbon::parse($reset->created_at)->addMinutes(60)->isPast(), 422, 'Le lien de réinitialisation est invalide ou expiré.');
        $user = User::where('email', $request->email)->firstOrFail();
        $user->forceFill(['password' => Hash::make($request->password), 'remember_token' => Str::random(60)])->save();
        $reset->delete();
        event(new PasswordReset($user));

        return response()->json(['message' => 'Votre mot de passe a été réinitialisé.']);
    }
}