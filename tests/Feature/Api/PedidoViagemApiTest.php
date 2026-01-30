<?php

namespace Tests\Feature\Api;

use App\Models\PedidoViagem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidoViagemApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['admin' => false]);
        $this->admin = User::factory()->create(['admin' => true]);
    }

    public function test_listar_pedidos_requer_autenticacao(): void
    {
        $response = $this->getJson('/api/pedidos-viagem');

        $response->assertStatus(401)
            ->assertJsonFragment(['status' => 401]);
    }

    public function test_usuario_autenticado_lista_apenas_proprios_pedidos(): void
    {
        PedidoViagem::factory()->create(['id_user' => $this->user->id, 'destino' => 'Rio']);
        PedidoViagem::factory()->create(['id_user' => $this->admin->id, 'destino' => 'São Paulo']);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/pedidos-viagem');

        $response->assertStatus(200)
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.destino', 'Rio');
    }

    public function test_admin_lista_todos_os_pedidos(): void
    {
        PedidoViagem::factory()->create(['id_user' => $this->user->id]);
        PedidoViagem::factory()->create(['id_user' => $this->admin->id]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/pedidos-viagem');

        $response->assertStatus(200)
            ->assertJsonPath('total', 2);
    }

    public function test_criar_pedido_com_sucesso(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/pedidos-viagem', [
                'destino'    => 'Rio de Janeiro',
                'data_ida'   => '15/03/2026',
                'data_volta' => '20/03/2026',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'status'  => 201,
                'message' => 'Pedido de viagem criado com sucesso.',
                'data'    => [
                    'nome_solicitante' => $this->user->name,
                    'destino'          => 'Rio de Janeiro',
                    'data_ida'         => '15/03/2026',
                    'data_volta'       => '20/03/2026',
                    'status'           => 'solicitado',
                ],
            ]);

        $this->assertDatabaseHas('pedido_viagems', [
            'id_user' => $this->user->id,
            'destino' => 'Rio de Janeiro',
            'status'  => 'solicitado',
        ]);
    }

    public function test_criar_pedido_requer_autenticacao(): void
    {
        $response = $this->postJson('/api/pedidos-viagem', [
            'destino'    => 'Rio',
            'data_ida'   => '15/03/2026',
            'data_volta' => '20/03/2026',
        ]);

        $response->assertStatus(401);
    }

    public function test_criar_pedido_retorna_422_quando_data_volta_anterior_a_data_ida(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/pedidos-viagem', [
                'destino'    => 'Rio',
                'data_ida'   => '20/03/2026',
                'data_volta' => '15/03/2026',
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors']);
    }

    public function test_consultar_pedido_por_id_com_sucesso(): void
    {
        $pedido = PedidoViagem::factory()->create([
            'id_user' => $this->user->id,
            'destino' => 'Salvador',
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/pedidos-viagem/' . $pedido->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $pedido->id)
            ->assertJsonPath('data.destino', 'Salvador');
    }

    public function test_consultar_pedido_retorna_404_quando_nao_pertence_ao_usuario(): void
    {
        $pedido = PedidoViagem::factory()->create(['id_user' => $this->admin->id]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/pedidos-viagem/' . $pedido->id);

        $response->assertStatus(404)
            ->assertJsonFragment(['message' => 'Pedido de viagem não encontrado.']);
    }

    public function test_atualizar_status_requer_admin(): void
    {
        $pedido = PedidoViagem::factory()->create([
            'id_user' => $this->user->id,
            'status'  => PedidoViagem::STATUS_SOLICITADO,
        ]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->patchJson('/api/pedidos-viagem/' . $pedido->id . '/status', [
                'status' => PedidoViagem::STATUS_APROVADO,
            ]);

        $response->assertStatus(403)
            ->assertJsonFragment([
                'message' => 'Apenas administradores podem alterar o status do pedido.',
            ]);
    }

    public function test_admin_atualiza_status_para_aprovado(): void
    {
        $pedido = PedidoViagem::factory()->create([
            'id_user' => $this->user->id,
            'status'  => PedidoViagem::STATUS_SOLICITADO,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/pedidos-viagem/' . $pedido->id . '/status', [
                'status' => PedidoViagem::STATUS_APROVADO,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'aprovado');

        $pedido->refresh();
        $this->assertSame('aprovado', $pedido->status);
    }

    public function test_admin_atualiza_status_para_cancelado_quando_solicitado(): void
    {
        $pedido = PedidoViagem::factory()->create([
            'id_user' => $this->user->id,
            'status'  => PedidoViagem::STATUS_SOLICITADO,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/pedidos-viagem/' . $pedido->id . '/status', [
                'status' => PedidoViagem::STATUS_CANCELADO,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelado');
    }

    public function test_admin_nao_pode_cancelar_pedido_ja_aprovado(): void
    {
        $pedido = PedidoViagem::factory()->create([
            'id_user' => $this->user->id,
            'status'  => PedidoViagem::STATUS_APROVADO,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/pedidos-viagem/' . $pedido->id . '/status', [
                'status' => PedidoViagem::STATUS_CANCELADO,
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment([
                'message' => 'Só é possível cancelar um pedido que ainda não foi aprovado.',
            ]);
    }
}
