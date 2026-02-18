<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\PasswordReset;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Carbon\Carbon;

class AdminAuthController extends Controller
{
    // ========== CONNEXION ADMIN ==========

    public function showLoginForm(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        //dd('Admin login attempt');
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'L\'adresse email n\'est pas valide.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => 'Aucun compte administrateur n\'est associé à cette adresse email.',
            ]);
        }

        if (!$user->isAdmin()) {
            throw ValidationException::withMessages([
                'email' => 'Accès refusé. Seuls les administrateurs peuvent se connecter ici.',
            ]);
        }

        if (!$user->canLogin()) {
            throw ValidationException::withMessages([
                'email' => 'Votre compte administrateur est suspendu. Contactez le super administrateur.',
            ]);
        }

        $credentials = $request->only('email', 'password');
        $remember = $request->boolean('remember');

        if (!Auth::guard('admin')->attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'password' => 'Le mot de passe saisi est incorrect.',
            ]);
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::guard('admin')->user();
        $user->updateLastLogin();

        return redirect()->route('admin.dashboard')->with('success', 'Connexion administrateur réussie !');
    }

    // ========== DÉCONNEXION ADMIN ==========

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.auth.login')->with('success', 'Déconnexion réussie.');
    }

    // ========== MOT DE PASSE OUBLIÉ ADMIN ==========

    public function showForgotPasswordForm(): Response
    {
        return Inertia::render('Admin/Auth/ForgotPassword');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'L\'adresse email n\'est pas valide.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => 'Aucun compte administrateur n\'est associé à cette adresse email.',
            ]);
        }

        if (!$user->isAdmin()) {
            throw ValidationException::withMessages([
                'email' => 'Accès refusé. Cette fonctionnalité est réservée aux administrateurs.',
            ]);
        }

        // Génération d'un token sécurisé
        $token = Str::random(64);

        // Sauvegarde dans la base de données
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'email' => $user->email,
                'token' => Hash::make($token),
                'created_at' => now()
            ]
        );

        // Envoi de l'email personnalisé
        Mail::to($user->email)->send(new \App\Mail\ResetPasswordMail($user, $token));

        return back()->with('success', 'Un email de réinitialisation a été envoyé à votre adresse.');
    }

    public function showResetPasswordForm(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ], [
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'L\'adresse email n\'est pas valide.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $resetRecord = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$resetRecord || !Hash::check($request->token, $resetRecord->token)) {
            throw ValidationException::withMessages([
                'email' => 'Le lien de réinitialisation est invalide ou a expiré.',
            ]);
        }

        // Vérifier l'expiration (60 minutes)
        if (Carbon::parse($resetRecord->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            throw ValidationException::withMessages([
                'email' => 'Le lien de réinitialisation a expiré. Veuillez faire une nouvelle demande.',
            ]);
        }

        $user = User::where('email', $request->email)->first();

        // Double vérification du rôle admin
        if (!$user->isAdmin()) {
            throw ValidationException::withMessages([
                'email' => 'Accès refusé. Cette fonctionnalité est réservée aux administrateurs.',
            ]);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        event(new PasswordReset($user));

        return redirect()->route('admin.auth.login')->with('success', 'Votre mot de passe administrateur a été réinitialisé avec succès.');
    }
}
