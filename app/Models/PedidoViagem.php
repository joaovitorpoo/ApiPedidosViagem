<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PedidoViagem extends Model
{
    use HasFactory;

    public const STATUS_SOLICITADO = 'solicitado';
    public const STATUS_APROVADO = 'aprovado';
    public const STATUS_CANCELADO = 'cancelado';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pedido_viagems';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id_user',
        'nome_solicitante',
        'destino',
        'data_ida',
        'data_volta',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_ida' => 'date',
            'data_volta' => 'date',
        ];
    }

    /**
     * Usuário que fez o pedido.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    /**
     * Status permitidos para validação.
     *
     * @return list<string>
     */
    public static function statusPermitidos(): array
    {
        return [
            self::STATUS_SOLICITADO,
            self::STATUS_APROVADO,
            self::STATUS_CANCELADO,
        ];
    }
}
