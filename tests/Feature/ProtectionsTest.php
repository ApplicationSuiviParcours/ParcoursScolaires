<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Blocage des connexions, durée des connexions mobiles, protections du navigateur. */
class ProtectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['administrateur', 'enseignant'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    private function compte(string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->forceFill(['is_active' => true, 'must_change_password' => false])->save();
        $user->assignRole($role);

        return $user;
    }

    private function essai(string $role, string $email, string $motDePasse)
    {
        return $this->from("/$role/login")->post('/login', [
            'role' => $role === 'admin' ? 'administrateur' : 'enseignant',
            'credential' => $email,
            'password' => $motDePasse,
        ]);
    }

    public function test_administration_bloquee_5_minutes_apres_3_essais(): void
    {
        $this->compte('administrateur', 'chef@ecole.test');

        for ($i = 0; $i < 3; $i++) {
            $this->essai('admin', 'chef@ecole.test', 'mauvais');
        }

        // Même le bon mot de passe est refusé pendant le blocage
        $this->essai('admin', 'chef@ecole.test', 'password')
            ->assertSessionHasErrors(['credential' => "Trop d'essais manqués. Réessayez dans 5 minutes."]);
        $this->assertGuest();

        $this->travel(4)->minutes();
        $this->essai('admin', 'chef@ecole.test', 'password')->assertSessionHasErrors('credential');
        $this->assertGuest();

        $this->travel(2)->minutes();
        $this->essai('admin', 'chef@ecole.test', 'password')->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_enseignant_bloque_1_minute_apres_5_essais(): void
    {
        $this->compte('enseignant', 'prof@ecole.test');

        for ($i = 0; $i < 3; $i++) {
            $this->essai('enseignant', 'prof@ecole.test', 'mauvais');
        }
        // 3 essais ne bloquent pas un enseignant
        $this->essai('enseignant', 'prof@ecole.test', 'password')->assertRedirect('/dashboard');
        $this->post('/logout');

        for ($i = 0; $i < 5; $i++) {
            $this->essai('enseignant', 'prof@ecole.test', 'mauvais');
        }
        $this->essai('enseignant', 'prof@ecole.test', 'password')->assertSessionHasErrors('credential');
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->essai('enseignant', 'prof@ecole.test', 'password')->assertRedirect('/dashboard');
    }

    public function test_connexion_mobile_expire_apres_30_jours(): void
    {
        $user = $this->compte('enseignant', 'mobile@ecole.test');
        $jeton = ['Authorization' => 'Bearer ' . $user->createToken('mobile-app')->plainTextToken];

        $this->getJson('/api/user', $jeton)->assertOk();

        $this->travel(29)->days();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user', $jeton)->assertOk();

        $this->travel(2)->days();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/user', $jeton)->assertUnauthorized();
    }

    public function test_protections_du_navigateur(): void
    {
        $this->get('/enseignant/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'self'")
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/enseignant/login')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');

        $this->getJson('/api/user')->assertUnauthorized()->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
