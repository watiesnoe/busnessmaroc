<?php

use App\Models\User;

function utilisateur(string $role, bool $active = true): User
{
    $user = User::factory()->create();
    $user->forceFill(['role' => $role, 'active' => $active])->save();

    return $user->fresh();
}

dataset('routes_admin', [
    '/admin_dashboard',
    '/immobiliers',
    '/chambres',
    '/utilisateurs',
    '/paiements',
    '/contrats',
    '/admin/candidats',
    '/admin/utilisateurs/clients',
    '/evenements',
    '/adminactualite',
]);

it('redirige un visiteur non connecté vers la connexion', function (string $url) {
    $this->get($url)->assertRedirect();
    $this->assertGuest();
})->with('routes_admin');

it('refuse l’administration à un client', function (string $url) {
    $this->actingAs(utilisateur('client'))->get($url)->assertForbidden();
})->with('routes_admin');

it('laisse passer un administrateur (pas de 403)', function () {
    $response = $this->actingAs(utilisateur('admin'))->get('/admin_dashboard');
    expect($response->status())->not->toBe(403);
});

it('déconnecte un compte désactivé', function () {
    $this->actingAs(utilisateur('admin', active: false))
        ->get('/admin_dashboard')
        ->assertRedirect(route('login'));
    $this->assertGuest();
});

it('refuse la connexion d’un compte désactivé', function () {
    $user = utilisateur('client', active: false);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('n’expose plus les routes de maintenance', function (string $url) {
    $this->get($url)->assertNotFound();
})->with([
    '/run-migrations', '/reseed-site', '/apply-uuid', '/fix-perms',
    '/fix-storage-link', '/view-laravel-log', '/test-link', '/setup-poulets',
    '/check-base-path', '/check-tree', '/debug-photo', '/check-symlink',
]);

it('ne permet pas de s’attribuer le rôle admin à l’inscription', function () {
    $this->postJson('/register/ajax', [
        'name' => 'Test', 'prenom' => 'T', 'nom' => 'T',
        'email' => 'nouveau@example.com',
        'password' => 'motdepasse123', 'password_confirmation' => 'motdepasse123',
        'telephone' => '70000000', 'adresse' => 'Bamako',
        'role' => 'admin',
    ])->assertOk();

    expect(User::where('email', 'nouveau@example.com')->value('role'))->toBe('client');
});
