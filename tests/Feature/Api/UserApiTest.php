<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadastrar_usuario_com_sucesso(): void
    {
        $response = $this->postJson('/api/cadastrar', [
            'name'     => 'Maria Silva',
            'email'    => 'maria@email.com',
            'password' => 'senha12345',
            'admin'    => false,
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status'  => 201,
                'message' => 'Cadastro efetuado com sucesso!',
                'data'    => [
                    'usuario' => 'Maria Silva',
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'token',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'maria@email.com',
            'name'  => 'Maria Silva',
        ]);
    }

    public function test_cadastrar_usuario_retorna_422_quando_email_ja_existe(): void
    {
        User::factory()->create(['email' => 'maria@email.com']);

        $response = $this->postJson('/api/cadastrar', [
            'name'     => 'Maria Silva',
            'email'    => 'maria@email.com',
            'password' => 'senha12345',
        ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['status' => 422])
            ->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_cadastrar_usuario_retorna_422_quando_campos_obrigatorios_faltando(): void
    {
        $response = $this->postJson('/api/cadastrar', []);

        $response->assertStatus(422)
            ->assertJsonFragment(['status' => 422])
            ->assertJsonStructure(['errors']);
    }

    public function test_login_com_sucesso(): void
    {
        $user = User::factory()->create([
            'email'    => 'maria@email.com',
            'password' => 'senha12345',
        ]);

        $response = $this->postJson('/api/login', [
            'email'    => 'maria@email.com',
            'password' => 'senha12345',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'status'  => 201,
                'message' => 'Login efetuado com sucesso.',
                'data'    => [
                    'usuario' => $user->name,
                ],
            ])
            ->assertJsonStructure([
                'data' => [
                    'token',
                ],
            ]);
    }

    public function test_login_retorna_401_quando_credenciais_invalidas(): void
    {
        User::factory()->create(['email' => 'maria@email.com']);

        $response = $this->postJson('/api/login', [
            'email'    => 'maria@email.com',
            'password' => 'senhaerrada',
        ]);

        $response->assertStatus(401)
            ->assertJsonFragment([
                'status'  => 401,
                'message' => 'Usuário ou senha inválidos.',
            ]);
    }

    public function test_login_retorna_422_quando_campos_faltando(): void
    {
        $response = $this->postJson('/api/login', []);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors']);
    }
}
