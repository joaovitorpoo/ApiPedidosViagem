<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status do pedido de viagem</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #2563eb;">
        @if($novoStatus === 'aprovado')
            Pedido de viagem aprovado
        @else
            Pedido de viagem cancelado
        @endif
    </h2>

    <p>Olá, <strong>{{ $pedido->nome_solicitante }}</strong>!</p>

    <p>
        @if($novoStatus === 'aprovado')
            Seu pedido de viagem foi <strong>aprovado</strong>.
        @else
            Seu pedido de viagem foi <strong>cancelado</strong>.
        @endif
    </p>

    <p><strong>Detalhes do pedido:</strong></p>
    <ul>
        <li><strong>ID do pedido:</strong> {{ $pedido->id }}</li>
        <li><strong>Destino:</strong> {{ $pedido->destino }}</li>
        <li><strong>Data de ida:</strong> {{ $pedido->data_ida->format('d/m/Y') }}</li>
        <li><strong>Data de volta:</strong> {{ $pedido->data_volta->format('d/m/Y') }}</li>
        <li><strong>Status:</strong> {{ $novoStatus }}</li>
    </ul>

    <p style="margin-top: 30px; color: #666; font-size: 14px;">
        Esta é uma mensagem automática. Em caso de dúvidas, entre em contato com o administrador.
    </p>
</body>
</html>
