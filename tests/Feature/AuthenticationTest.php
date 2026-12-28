<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected bool $authenticateShopkeeper = false;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Shopkeeper login');
    }

    public function test_shopkeeper_can_login_with_the_correct_password(): void
    {
        $user = User::factory()->create([
            'email' => 'shop@alqayyum.test',
            'password' => 'Shop@12345',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'shop@alqayyum.test',
            'password' => 'Shop@12345',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_shopkeeper_cannot_login_with_a_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'shop@alqayyum.test',
            'password' => 'Shop@12345',
        ]);

        $response = $this->from(route('login'))->post(route('login'), [
            'email' => 'shop@alqayyum.test',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_guest_cannot_open_the_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_registration_page_is_not_available(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'اجنبی',
            'email' => 'stranger@example.com',
            'password' => 'Shop@12345',
            'password_confirmation' => 'Shop@12345',
        ])->assertNotFound();
    }

    public function test_shopkeeper_can_change_password_with_a_strong_password(): void
    {
        $user = User::factory()->create([
            'password' => 'Shop@12345',
        ]);

        $response = $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'Shop@12345',
            'password' => 'NewShop@12345',
            'password_confirmation' => 'NewShop@12345',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertTrue(password_verify('NewShop@12345', $user->fresh()->password));
    }

    public function test_weak_password_is_rejected(): void
    {
        $user = User::factory()->create([
            'password' => 'Shop@12345',
        ]);

        $response = $this->actingAs($user)->from(route('password.edit'))->put(route('password.update'), [
            'current_password' => 'Shop@12345',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('password.edit'));
        $response->assertSessionHasErrors('password');
        $this->assertTrue(password_verify('Shop@12345', $user->fresh()->password));
    }

    public function test_shopkeeper_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('home'));
    }
}
