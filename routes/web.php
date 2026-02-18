<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\ClientAuthController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PromoCodeController;
use App\Http\Controllers\Admin\PaymentReminderController;
//Controllers client
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\ShopController;
use App\Http\Controllers\Client\ProductDetailController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Client\AccountController;
use App\Http\Controllers\Client\CheckoutController;

use Inertia\Inertia;

// ========== ROUTE HOME ==========

Route::get('/login', function () {
    return redirect()->route('auth.login');
})->name('login');

// ========== ROUTES CLIENT ==========
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', fn() => Inertia::render('About'))->name('about');
Route::get('/contact', fn() => Inertia::render('Contact'))->name('contact');
Route::get('/conditions', fn() => Inertia::render('Conditions'))->name('conditions');
Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/shop/{slug}', [ProductDetailController::class, 'show'])
    ->name('product.show')
    ->where('slug', '[a-z0-9\-]+');

// ========== ROUTES CHECKOUT (PROTECTED) ==========
Route::middleware(['auth'])->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/checkout/apply-promo', [CheckoutController::class, 'applyPromoCode'])->name('checkout.apply-promo');
    Route::get('/order/confirmation/{orderNumber}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');
});

// ========== ROUTES PANIER ==========
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
Route::put('/cart/{cart}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{cart}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');

// ========== ROUTES AUTH CLIENT (publiques, réservées aux guests) ==========
Route::prefix('auth')->middleware('guest')->group(function () {
    // Inscription
    Route::get('/register', [ClientAuthController::class, 'showRegisterForm'])->name('auth.register');
    Route::post('/register', [ClientAuthController::class, 'register'])->name('auth.register.store');

    // Connexion
    Route::get('/login', [ClientAuthController::class, 'showLoginForm'])->name('auth.login');
    Route::post('/login', [ClientAuthController::class, 'login'])->name('auth.login.store');

    // Mot de passe oublié (pages et réinitialisation uniquement)
    Route::get('/forgot-password', [ClientAuthController::class, 'showForgotPasswordForm'])->name('auth.password.request');
    Route::get('/reset-password/{token}', [ClientAuthController::class, 'showResetPasswordForm'])->name('auth.password.reset');
    Route::post('/reset-password', [ClientAuthController::class, 'resetPassword'])->name('auth.password.update');

    // Google OAuth
    Route::get('/google', [ClientAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/google/callback', [ClientAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
});

// ✅ CORRECTION : sendResetLinkEmail hors du groupe guest
// La modal "Mot de passe oublié" est sur la page Login (guest),
// mais aussi potentiellement accessible depuis d'autres contextes.
// Sans middleware guest, le token CSRF est toujours valide et la session active.
Route::post('/auth/forgot-password', [ClientAuthController::class, 'sendResetLinkEmail'])
    ->name('auth.password.email');

// ========== ROUTES AUTH CLIENT (protégées) ==========
Route::middleware('auth')->group(function () {
    Route::post('/auth/logout', [ClientAuthController::class, 'logout'])->name('auth.logout');

    // Vérification email
    Route::get('/auth/verify-email', [ClientAuthController::class, 'showVerifyEmailForm'])->name('auth.verification.notice');
    Route::post('/auth/email/verification-notification', [ClientAuthController::class, 'sendVerificationEmail'])->name('auth.verification.send');
    Route::get('/auth/verify-email/{id}/{hash}', [ClientAuthController::class, 'verifyEmail'])
        ->middleware('signed')
        ->name('auth.verification.verify');

    Route::prefix('account')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('account');
        Route::put('/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
        Route::put('/password', [AccountController::class, 'updatePassword'])->name('account.password.update');

        // ✅ AJOUT : newsletter update (utilisé dans Account.vue)
        Route::put('/newsletter', [AccountController::class, 'updateNewsletter'])->name('account.newsletter.update');
    });
});

// ========== ROUTES GLOBALES LARAVEL (compatibilité Password::reset) ==========
// Ces routes sont sans middleware guest pour éviter les 419 si la session
// change entre l'envoi du lien et le clic dessus.
Route::get('/email/verify/{id}/{hash}', [ClientAuthController::class, 'verifyEmail'])
    ->middleware('signed')
    ->name('verification.verify');

Route::get('/password/reset/{token}', [ClientAuthController::class, 'showResetPasswordForm'])
    ->name('password.reset');

Route::post('/password/reset', [ClientAuthController::class, 'resetPassword'])
    ->name('password.update');

// ✅ CORRECTION : hors du middleware guest (même raison que auth.password.email)
Route::post('/password/email', [ClientAuthController::class, 'sendResetLinkEmail'])
    ->name('password.email');

// ========== ROUTES ADMIN ==========

// Routes publiques admin (AVANT les routes protégées)
Route::prefix('admin/auth')->middleware('guest:web')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLoginForm'])->name('admin.auth.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.auth.login.store');

    Route::get('/forgot-password', [AdminAuthController::class, 'showForgotPasswordForm'])->name('admin.auth.password.request');
    Route::post('/forgot-password', [AdminAuthController::class, 'sendResetLinkEmail'])->name('admin.auth.password.email');
    Route::get('/reset-password/{token}', [AdminAuthController::class, 'showResetPasswordForm'])->name('admin.auth.password.reset');
    Route::post('/reset-password', [AdminAuthController::class, 'resetPassword'])->name('admin.auth.password.update');
});

// Routes protégées admin
Route::prefix('admin')->middleware(['auth:admin'])->group(function () {
    Route::post('/auth/logout', [AdminAuthController::class, 'logout'])->name('admin.auth.logout');

    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('admin.dashboard');

    Route::resource('categories', CategoryController::class);

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::put('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.update-status');

    Route::get('/promo-codes', [PromoCodeController::class, 'index'])->name('promo-codes.index');
    Route::post('/promo-codes', [PromoCodeController::class, 'store'])->name('promo-codes.store');
    Route::put('/promo-codes/{promoCode}', [PromoCodeController::class, 'update'])->name('promo-codes.update');
    Route::delete('/promo-codes/{promoCode}', [PromoCodeController::class, 'destroy'])->name('promo-codes.destroy');

    Route::get('/payment-reminders', [PaymentReminderController::class, 'index'])->name('admin.payment-reminders.index');
    Route::post('/payment-reminders/send', [PaymentReminderController::class, 'sendReminders'])->name('admin.payment-reminders.send');
});
