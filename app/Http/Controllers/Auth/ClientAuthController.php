<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\PasswordReset;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Facades\Socialite;
use Carbon\Carbon;

class ClientAuthController extends Controller
{
    // ========== INSCRIPTION ==========

    public function showRegisterForm(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pseudo' => ['required', 'string', 'max:255', 'unique:users'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
            'newsletter_subscribed' => ['boolean'],
        ], [
            'pseudo.required' => 'Le pseudonyme est obligatoire.',
            'pseudo.unique' => 'Ce pseudonyme est déjà utilisé.',
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email' => 'L\'adresse email n\'est pas valide.',
            'email.unique' => 'Cette adresse email est déjà utilisée.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.confirmed' => 'Les mots de passe ne correspondent pas.',
        ]);

        $user = User::create([
            'role' => 'client',
            'pseudo' => $validated['pseudo'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'auth_provider' => 'email',
            'newsletter_subscribed' => $request->boolean('newsletter_subscribed', false),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('home')->with('success', 'Inscription réussie ! Bienvenue sur la plateforme.');
    }

    // ========== CONNEXION ==========

    public function showLoginForm(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'L\'adresse email est obligatoire.',
            'email.email'       => 'L\'adresse email n\'est pas valide.',
            'password.required' => 'Le mot de passe est obligatoire.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => 'Aucun compte n\'est associé à cette adresse email.',
            ]);
        }

        if (!$user->canLogin()) {
            throw ValidationException::withMessages([
                'email' => 'Votre compte est temporairement suspendu. Contactez l\'administration.',
            ]);
        }

        $credentials = $request->only('email', 'password');
        $remember    = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'password' => 'Le mot de passe saisi est incorrect.',
            ]);
        }

        // ✅ Capturer l'ancien session_id AVANT regenerate()
        $oldSessionId = $request->session()->getId();

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();
        $user->updateLastLogin();

        // ✅ Fusionner le panier guest → utilisateur connecté
        $this->mergeGuestCartToUser($oldSessionId, $user->id);

        return redirect()->intended(route('home'))->with('success', 'Connexion réussie !');
    }

    // ========== DÉCONNEXION ==========

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Vous avez été déconnecté avec succès.');
    }

    // ========== MOT DE PASSE OUBLIÉ ==========

    public function showForgotPasswordForm(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'L\'adresse email est obligatoire.',
            'email.email'    => 'L\'adresse email n\'est pas valide.',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => 'Aucun compte n\'est associé à cette adresse email.',
            ]);
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'email'      => $user->email,
                'token'      => Hash::make($token),
                'created_at' => now()
            ]
        );

        Mail::to($user->email)->send(new \App\Mail\ResetPasswordMail($user, $token));

        return back()->with('success', 'Un email de réinitialisation vous a été envoyé.');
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
            'token'    => ['required'],
            'email'    => ['required', 'email'],
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ], [
            'email.required'    => 'L\'adresse email est obligatoire.',
            'email.email'       => 'L\'adresse email n\'est pas valide.',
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

        if (Carbon::parse($resetRecord->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            throw ValidationException::withMessages([
                'email' => 'Le lien de réinitialisation a expiré. Veuillez faire une nouvelle demande.',
            ]);
        }

        $user = User::where('email', $request->email)->first();
        $user->password = Hash::make($request->password);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        event(new PasswordReset($user));

        return redirect()->route('auth.login')->with('success', 'Votre mot de passe a été réinitialisé avec succès.');
    }

    // ========== GOOGLE OAUTH ==========

    public function redirectToGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback()
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            // --- Cas 1 : compte Google existant ---
            $user = User::where('google_id', $googleUser->id)->first();

            if ($user) {
                $oldSessionId = session()->getId();
                Auth::login($user);
                /** @var User $user */
                $user = Auth::user();
                $user->updateLastLogin();
                $this->mergeGuestCartToUser($oldSessionId, $user->id);
                return redirect()->route('home')->with('success', 'Connexion réussie via Google !');
            }

            // --- Cas 2 : compte email existant, liaison Google ---
            $user = User::where('email', $googleUser->email)->first();

            if ($user) {
                $user->update([
                    'google_id'     => $googleUser->id,
                    'avatar'        => $googleUser->avatar,
                    'auth_provider' => 'google',
                ]);

                $oldSessionId = session()->getId();
                Auth::login($user);
                /** @var User $user */
                $user = Auth::user();
                $user->updateLastLogin();
                $this->mergeGuestCartToUser($oldSessionId, $user->id);
                return redirect()->route('home')->with('success', 'Compte lié à Google avec succès !');
            }

            // --- Cas 3 : nouveau compte ---
            $pseudo  = $googleUser->name;
            $counter = 1;
            while (User::where('pseudo', $pseudo)->exists()) {
                $pseudo = $googleUser->name . $counter;
                $counter++;
            }

            $user = User::create([
                'role'              => 'client',
                'pseudo'            => $pseudo,
                'email'             => $googleUser->email,
                'password'          => null,
                'google_id'         => $googleUser->id,
                'avatar'            => $googleUser->avatar,
                'auth_provider'     => 'google',
                'email_verified_at' => now(),
            ]);

            $oldSessionId = session()->getId();
            Auth::login($user);
            $this->mergeGuestCartToUser($oldSessionId, $user->id);
            return redirect()->route('home')->with('success', 'Compte créé et connecté via Google !');
        } catch (\Exception $e) {
            return redirect()->route('auth.login')->with('error', 'Erreur lors de la connexion avec Google.');
        }
    }

    // ========== VÉRIFICATION EMAIL ==========

    public function showVerifyEmailForm(): Response
    {
        return Inertia::render('Auth/VerifyEmail');
    }

    public function sendVerificationEmail(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Un nouveau lien de vérification a été envoyé !');
    }

    public function verifyEmail(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);

        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            throw ValidationException::withMessages([
                'email' => 'Le lien de vérification est invalide.',
            ]);
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home')->with('info', 'Votre email est déjà vérifié.');
        }

        $user->markEmailAsVerified();

        return redirect()->route('home')->with('success', 'Email vérifié avec succès !');
    }

    // ========== FUSION PANIER GUEST → UTILISATEUR ==========

    /**
     * Migre les articles du panier guest (par session) vers l'utilisateur connecté.
     *
     * - Même produit + taille + couleur déjà dans le panier user → additionner les quantités
     *   (plafonné au stock disponible).
     * - Sinon → réassigner l'article à l'utilisateur et effacer le session_id.
     */
    private function mergeGuestCartToUser(string $oldSessionId, int $userId): void
    {
        $guestItems = \App\Models\Cart::where('session_id', $oldSessionId)
            ->whereNull('user_id')
            ->with('product')
            ->get();

        if ($guestItems->isEmpty()) {
            return;
        }

        foreach ($guestItems as $guestItem) {
            $existingItem = \App\Models\Cart::where('user_id', $userId)
                ->where('product_id', $guestItem->product_id)
                ->where('size',  $guestItem->size)
                ->where('color', $guestItem->color)
                ->first();

            if ($existingItem) {
                $stock       = $guestItem->product->stock_quantity ?? PHP_INT_MAX;
                $newQuantity = min($existingItem->quantity + $guestItem->quantity, $stock);
                $existingItem->update(['quantity' => $newQuantity]);
                $guestItem->delete();
            } else {
                $guestItem->update([
                    'user_id'    => $userId,
                    'session_id' => null,
                ]);
            }
        }
    }
}
