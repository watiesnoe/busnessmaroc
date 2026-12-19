<?php

use App\Http\Controllers\ActualiteController;
use App\Http\Controllers\AdminHomeController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CandidatureController;
use App\Http\Controllers\ChambresController;
use App\Http\Controllers\ComptclientController;
use App\Http\Controllers\ContratLocationController;
use App\Http\Controllers\EvenementController;
use App\Http\Controllers\ImmobiliersController;

use App\Http\Controllers\LoginController;

use App\Http\Controllers\PaiementsController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayPalController;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\SitedashboardController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UniversiteController;
use App\Services\AuthorizeNetGateway;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\OffreController;
use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\EntrepriseController;
use App\Http\Controllers\SecteuractiviteController;
use App\Http\Controllers\details_offreController;
use App\Http\Controllers\connexionController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\CommandePouletController;

//Route::get('/', function () {
//    return view('welcome');
//});
//Route::get('/test-paypal-env', function () {
//    return response()->json([
//        'mode' => env('PAYPAL_MODE'),
//        'client_id' => env('PAYPAL_SANDBOX_CLIENT_ID'),
//        'client_secret' => env('PAYPAL_SANDBOX_CLIENT_SECRET'),
//    ]);
//});
//Route::get('/test-auth', function() {
//    $gateway = new \App\Services\AuthorizeNetGateway();
//
//    return [
//        'apiLoginId' => config('services.authorize.api_login_id'),
//        'transactionKey' => config('services.authorize.transaction_key'),
//        'sandbox' => config('services.authorize.sandbox'),
//    ];
//});

//Route::get('/test-payment', function () {
//    $gateway = new AuthorizeNetGateway();
//
//    $response = $gateway->charge([
//        'amount' => 1.00,
//        'currency' => 'USD',
//        'card_number' => '4111111111111111',
//        'expiry_month' => '12',
//        'expiry_year' => '2026',
//        'cvv' => '123',
//    ]);
//
//    if($response->isSuccessful()){
//        return "Success: " . $response->getTransactionReference();
//    } else {
//        return "Error: " . $response->getMessage();
//    }
//});



Route::get('busnessmaroc/public', function () {
    return redirect('/');
});
Route::any('busnessmaroc/public/{any}', function ($any) {
    return redirect('/' . $any);
})->where('any', '.*');

Route::get('/', [SitedashboardController::class, 'index'])->name('homesite.index');

// === Élevage Poulets de Chair ===
Route::get('/poulets-de-chair', [CommandePouletController::class, 'index'])->name('poulets.index');
Route::post('/poulets-de-chair/commander', [CommandePouletController::class, 'store'])->name('poulets.store');
Route::get('/actualite', [SitedashboardController::class, 'actualite']);
Route::get('/location', [SitedashboardController::class, 'location'])->name('location');
Route::post('/location/filter', [SitedashboardController::class, 'filter'])->name('location.filter');
Route::get('/detail/{id}', [SitedashboardController::class, 'showImmobilier'])->name('immobilier.detail');
Route::get('/chambre/{id}/reserver', [ReservationController::class, 'reserver'])->name('reserver.chambre');
// Corrige ça :
Route::post('/reservation/{immobilier}/{chambre}', [ReservationController::class, 'store']);
Route::post('/login/utilisateur', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.post');
Route::post('/se_connecter', [LoginController::class, 'store'])->middleware('throttle:5,1');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1');
Route::post('/tickets', [TicketController::class, 'store'])->middleware('throttle:10,1')->name('tickets.store');
//Partie google forme
Route::get('/auth/google', [GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'handleGoogleCallback']);
//Route::get('/', [SitedashboardController::class, 'indexOffre']);
Route::get('/offres', [OffreController::class, 'afficher'])->name('offres');
Route::get('/offres-filtre', [OffreController::class, 'filtrer'])->name('offres.filtrer');
//Route::get('/details_offre', [details_offreController::class, 'index'])->name('details_offre');
Route::get('/creation_compte', [ComptclientController::class, 'index'])->name('register.client');





// routes/web.php
Route::post('/register/ajax', [ComptclientController::class, 'store'])->middleware('throttle:5,1')->name('register.ajax');
Route::get('/universite', [UniversiteController::class, 'index']);
Route::get('/universite/{id}/daille', [UniversiteController::class, 'deitalle'])->name('universite.detaille');
Route::get('/details_offre/{id}', [details_offreController::class, 'show'])->name('details_offre.show');
Route::get('/se_connecter', [connexionController::class, 'index'])->name('login');
Route::get('/login', [connexionController::class, 'index']);
Route::get('/connexion', [connexionController::class, 'index'])->name('se_connecter');
//Route::get('/registre', [RegisteredUserController::class, 'create'])->name('registre.create');
// =====================================================================
// Espace client : utilisateur connecté (tout rôle)
// =====================================================================
Route::middleware(['auth', 'role:client,admin,superadmin'])->group(function () {
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Réservation d'une chambre
    Route::get('/reservation/{chambre}/', [ReservationController::class, 'reserver'])->name('reservation.chambre');
    Route::post('/reservation/paiement', [ReservationController::class, 'paiement'])->name('reservation.paiement');

    // Candidature à une offre
    Route::get('/candidature/{offre}', [CandidatureController::class, 'create'])->name('candidature.form');
    Route::post('/candidature', [CandidatureController::class, 'store'])->name('candidature.store');

    // Paiements
    Route::get('/paypal/pay', [PayPalController::class, 'pay'])->name('paypal.pay');
    Route::post('/paypal/capture', [PayPalController::class, 'capture'])->name('paypal.capture');
    Route::get('/payment', [PaymentController::class, 'showForm'])->name('payment.form');
    Route::post('/payment', [PaymentController::class, 'charge'])->name('payment.charge');
});

// =====================================================================
// Administration : réservé aux rôles admin et superadmin
// =====================================================================
Route::middleware(['auth', 'role:admin,superadmin'])->group(function () {
    Route::get('/admin_dashboard', [AdminHomeController::class, 'index'])->name('home.index');

    Route::resource('/immobiliers', ImmobiliersController::class);
    Route::resource('/chambres', ChambresController::class);
    Route::resource('/offre', OffreController::class);
    Route::get('/offres/data', [OffreController::class, 'getData'])->name('offre.data');
    Route::resource('/entreprises', EntrepriseController::class);
    Route::resource('/secteurActivites', SecteuractiviteController::class);
    Route::resource('/utilisateurs', UtilisateurController::class);
    Route::post('/utilisateurs/{user}/toggle', [UtilisateurController::class, 'toggleStatus'])->name('utilisateurs.toggle');
    Route::resource('/contrats', ContratLocationController::class);
    Route::resource('/paiements', PaiementsController::class);

    // Candidatures et candidats
    Route::get('/admin/utilisateurs/clients', [UtilisateurController::class, 'clients'])->name('utilisateurs.clients');
    Route::get('/admin/offres/{offre}/candidats', [UtilisateurController::class, 'candidats'])->name('admin.offres.candidats');
    Route::get('/candidature/postuler/{offre}', [UtilisateurController::class, 'candidats'])->name('candidature.candidats');
    Route::post('candidature/{candidature}/status', [UtilisateurController::class, 'updateStatus'])->name('candidature.updateStatus');
    Route::post('/candidatures/{id}/alerte', [CandidatureController::class, 'envoyerAlerte'])->name('candidature.alerte');
    Route::get('/admin/utilisateurs/profile/{id}', [UtilisateurController::class, 'profile'])->name('utilisateurs.profile');
    Route::get('/admin/candidats', [UtilisateurController::class, 'candidatsliste'])->name('utilisateurs.candidats');
    Route::get('/admin/candidats/{id}/cv', [UtilisateurController::class, 'showCv'])->name('candidats.cv');
    Route::get('/admin/candidats/{id}/lettre', [UtilisateurController::class, 'showLettre'])->name('candidats.lettre');

    // Universités, événements, actualités
    Route::get('/admin/universite', [UniversiteController::class, 'index_admin'])->name('adminuniversite.index_admin');
    Route::resource('/universites', UniversiteController::class);
    Route::resource('/evenements', EvenementController::class);
    Route::get('/evenements/{evenement}/reservations', [EvenementController::class, 'parEvenement'])->name('evenements.clients');
    Route::resource('/adminactualite', ActualiteController::class);

    // Tickets
    Route::post('/tickets/{ticket}/confirmer', [TicketController::class, 'confirmer'])->name('tickets.confirmer');
    Route::get('/tickets/{ticket}/print', [TicketController::class, 'print'])->name('tickets.print');
});

// Les anciennes routes de maintenance (/run-migrations, /reseed-site, /apply-uuid,
// /fix-perms, /view-laravel-log, /test-link, /check-*, /debug-photo, ...) ont été
// supprimées : elles étaient accessibles sans connexion. Utiliser `php artisan` en SSH.

require __DIR__ . '/auth.php';
