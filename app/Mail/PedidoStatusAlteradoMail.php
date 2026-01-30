<?php

namespace App\Mail;

use App\Models\PedidoViagem;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PedidoStatusAlteradoMail extends Mailable
{
    use Queueable, SerializesModels;

    public PedidoViagem $pedido;
    public string $novoStatus;

    public function __construct(PedidoViagem $pedido, string $novoStatus)
    {
        $this->pedido = $pedido;
        $this->novoStatus = $novoStatus;
    }

    public function envelope(): Envelope
    {
        $assunto = $this->novoStatus === PedidoViagem::STATUS_APROVADO
            ? 'Seu pedido de viagem foi aprovado'
            : 'Seu pedido de viagem foi cancelado';

        return new Envelope(null, [], [], [], [], $assunto);
    }

    public function content(): Content
    {
        return new Content('emails.pedido-status-alterado');
    }
}
