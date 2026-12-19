<?php

use App\Models\Evenement;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Route;

function utilisateur(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

function ticketDe(User $user): Ticket
{
    $evenement = Evenement::create([
        'titre' => 'Concert',
        'description' => 'Test',
        'lieu' => 'Casablanca',
        'date_debut' => now()->addDay(),
        'date_fin' => now()->addDays(2),
        'prix_ticket' => 100,
    ]);

    return Ticket::create([
        'evenement_id' => $evenement->id,
        'user_id' => $user->id,
        'quantite' => 1,
        'montant_total' => 100,
    ]);
}

it('a supprimé les routes de maintenance publiques', function (string $url) {
    $this->get($url)->assertNotFound();
})->with([
    '/run-migrations', '/reseed-site', '/apply-uuid', '/setup-poulets',
    '/view-laravel-log', '/test-link', '/check-base-path', '/check-tree',
    '/debug-photo', '/check-symlink', '/fix-storage-link', '/fix-perms',
]);

it('refuse les pages d\'administration à un client et à une secrétaire', function (string $role, string $method, string $url) {
    $this->actingAs(utilisateur($role))->call($method, $url)->assertForbidden();
})->with(['client', 'secretaire'])->with([
    ['GET', '/admin_dashboard'],
    ['GET', '/utilisateurs'],
    ['GET', '/admin/candidats'],
    ['GET', '/admin/candidats/1/cv'],
    ['GET', '/admin/universite'],
    ['GET', '/immobiliers'],
    ['GET', '/paiements'],
    ['GET', '/contrats'],
    ['GET', '/candidature'],
    ['GET', '/evenements/create'],
    ['POST', '/candidatures/1/alerte'],
    ['DELETE', '/immobiliers/1'],
]);

it('refuse à un client de bloquer ou débloquer un compte', function () {
    $cible = utilisateur('client');

    $this->actingAs(utilisateur('client'))
        ->post(route('utilisateurs.toggle', $cible))
        ->assertForbidden();
});

it('redirige un visiteur non connecté vers la connexion', function () {
    $this->get('/utilisateurs')->assertRedirect('/se_connecter');
});

it('laisse passer les rôles autorisés par le middleware', function () {
    Route::middleware(['web', 'auth', 'role:admin,superadmin'])
        ->get('/_test/admin', fn () => 'ok');

    $this->actingAs(utilisateur('admin'))->get('/_test/admin')->assertOk();
    $this->actingAs(utilisateur('superadmin'))->get('/_test/admin')->assertOk();
    $this->actingAs(utilisateur('secretaire'))->get('/_test/admin')->assertForbidden();
});

it('interdit au client d\'imprimer ou de confirmer un ticket, même le sien', function () {
    $client = utilisateur('client');
    $ticket = ticketDe($client);

    $this->actingAs($client)->get(route('tickets.print', $ticket))->assertForbidden();
    $this->actingAs($client)->post(route('tickets.confirmer', $ticket))->assertForbidden();
    $this->actingAs($client)->get(route('evenements.clients', $ticket->evenement_id))->assertForbidden();
});

it('laisse le guichet (secrétaire, admin) imprimer les tickets', function (string $role) {
    $ticket = ticketDe(utilisateur('client'));

    $this->actingAs(utilisateur($role))->get(route('tickets.print', $ticket))->assertOk();
})->with(['secretaire', 'admin', 'superadmin']);

it('crée un compte secrétaire depuis l\'administration', function () {
    $this->actingAs(utilisateur('admin'))->post(route('utilisateurs.store'), [
        'prenom' => 'Aminata',
        'email' => 'guichet@example.com',
        'role' => 'secretaire',
        'password' => 'motdepasse1',
        'password_confirmation' => 'motdepasse1',
    ])->assertRedirect(route('utilisateurs.index'));

    $secretaire = User::where('email', 'guichet@example.com')->first();
    expect($secretaire->role)->toBe('secretaire')
        ->and(Hash::check('motdepasse1', $secretaire->password))->toBeTrue();
});

it('refuse de créer un superadmin depuis le formulaire', function () {
    $this->actingAs(utilisateur('admin'))->post(route('utilisateurs.store'), [
        'prenom' => 'X',
        'email' => 'x@example.com',
        'role' => 'superadmin',
        'password' => 'motdepasse1',
        'password_confirmation' => 'motdepasse1',
    ])->assertSessionHasErrors('role');
});
