<?php

namespace Tests\Feature;

use App\Models\Artwork;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ArtworkApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_catalog_loads_correctly(): void
    {
        $this->get('/')->assertStatus(200);
    }

    public function test_admin_dashboard_redirects_guests_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_non_admin_user_receives_403_on_admin_dashboard(): void
    {
        $user = User::create([
            'name' => 'Cliente Test',
            'email' => 'cliente@test.com',
            'password' => bcrypt('password123'),
            'role' => 'user',
            'blocked' => false,
        ]);

        $this->actingAs($user)->get('/admin')->assertStatus(403);
    }

    public function test_blocked_user_cannot_send_contact_message(): void
    {
        $user = User::create([
            'name' => 'Usuario Bloqueado',
            'email' => 'spam@test.com',
            'password' => bcrypt('password123'),
            'role' => 'user',
            'blocked' => true,
        ]);

        $this->actingAs($user)
            ->post('/contacto', [
                'mensaje' => 'Consulta de prueba que debe quedar bloqueada por moderación.',
            ])
            ->assertSessionHasErrors('mensaje');
    }

    public function test_api_returns_artworks_and_handles_404(): void
    {
        $user = User::create([
            'name' => 'Artista Test',
            'email' => 'artista@test.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'blocked' => false,
        ]);

        $category = Category::create(['nombre' => 'Cuadro']);

        Artwork::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'titulo' => 'Obra de Test',
            'descripcion' => 'Descripción de prueba',
            'precio' => 250.00,
        ]);

        $this->getJson('/api/obras')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('total', 1);

        $this->getJson('/api/obras/999')
            ->assertStatus(404)
            ->assertJsonPath('status', 'error');
    }

    public function test_api_divisas_returns_converted_currencies(): void
    {
        Http::fake([
            'api.frankfurter.app/*' => Http::response([
                'rates' => ['USD' => 1.10, 'GBP' => 0.85],
            ], 200),
        ]);

        $this->getJson('/api/divisas?eur=100')
            ->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.EUR', 100);
    }
}