<?php

namespace Database\Factories;

use App\Models\PedidoViagem;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PedidoViagem>
 */
class PedidoViagemFactory extends Factory
{
    protected $model = PedidoViagem::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dataIda = fake()->dateTimeBetween('+1 month', '+3 months');
        $dataVolta = \Carbon\Carbon::instance($dataIda)->addDays(fake()->numberBetween(1, 14))->format('Y-m-d');
        $dataIda = $dataIda->format('Y-m-d');

        return [
            'id_user'          => User::factory(),
            'nome_solicitante' => fake()->name(),
            'destino'          => fake()->city(),
            'data_ida'         => $dataIda,
            'data_volta'       => $dataVolta,
            'status'           => PedidoViagem::STATUS_SOLICITADO,
        ];
    }
}
