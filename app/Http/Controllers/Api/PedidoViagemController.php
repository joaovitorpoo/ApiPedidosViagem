<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PedidoStatusAlteradoMail;
use App\Models\PedidoViagem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class PedidoViagemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = PedidoViagem::query();

            if (!$request->user()->admin) {
                $query->where('id_user', $request->user()->id);
            }

            if ($request->filled('status')) {
                $request->validate(['status' => 'string|in:' . implode(',', PedidoViagem::statusPermitidos())]);
                $query->where('status', $request->input('status'));
            }

            if ($request->filled('destino')) {
                $query->where('destino', 'like', '%' . $request->input('destino') . '%');
            }

            if ($request->filled('data_ida_inicio')) {
                $request->validate(['data_ida_inicio' => 'date_format:d/m/Y']);
                $dataInicio = Carbon::createFromFormat('d/m/Y', $request->input('data_ida_inicio'))->format('Y-m-d');
                $query->whereDate('data_ida', '>=', $dataInicio);
            }
            if ($request->filled('data_ida_fim')) {
                $request->validate(['data_ida_fim' => 'date_format:d/m/Y']);
                $dataFim = Carbon::createFromFormat('d/m/Y', $request->input('data_ida_fim'))->format('Y-m-d');
                $query->whereDate('data_ida', '<=', $dataFim);
            }

            if ($request->filled('data_criacao_inicio')) {
                $request->validate(['data_criacao_inicio' => 'date_format:d/m/Y']);
                $dataCriacaoInicio = Carbon::createFromFormat('d/m/Y', $request->input('data_criacao_inicio'))->format('Y-m-d');
                $query->whereDate('created_at', '>=', $dataCriacaoInicio);
            }
            if ($request->filled('data_criacao_fim')) {
                $request->validate(['data_criacao_fim' => 'date_format:d/m/Y']);
                $dataCriacaoFim = Carbon::createFromFormat('d/m/Y', $request->input('data_criacao_fim'))->format('Y-m-d');
                $query->whereDate('created_at', '<=', $dataCriacaoFim);
            }

            $pedidos = $query->orderBy('created_at', 'desc')->get();

            $data = $pedidos->map(function (PedidoViagem $pedido) {
                return [
                    'id'               => $pedido->id,
                    'id_user'          => $pedido->id_user,
                    'nome_solicitante' => $pedido->nome_solicitante,
                    'destino'          => $pedido->destino,
                    'data_ida'         => $pedido->data_ida->format('d/m/Y'),
                    'data_volta'       => $pedido->data_volta->format('d/m/Y'),
                    'status'           => $pedido->status,
                    'created_at'       => $pedido->created_at->format('d/m/Y H:i'),
                ];
            });

            return response()->json([
                'status' => 200,
                'data'   => $data,
                'total'  => $data->count(),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 422,
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            Log::error('Erro ao listar pedidos de viagem', ['message' => $th->getMessage()]);

            return response()->json([
                'status'  => 500,
                'message' => 'Ocorreu uma falha ao listar os pedidos de viagem.',
            ], 500);
        }
    }

    public function show(Request $request, string $id): JsonResponse
    {
        try {
            $pedido = PedidoViagem::where('id_user', $request->user()->id)->find($id);

            if (!$pedido) {
                return response()->json([
                    'status'  => 404,
                    'message' => 'Pedido de viagem não encontrado.',
                ], 404);
            }

            return response()->json([
                'status' => 200,
                'data'   => [
                    'id'               => $pedido->id,
                    'nome_solicitante' => $pedido->nome_solicitante,
                    'destino'          => $pedido->destino,
                    'data_ida'         => $pedido->data_ida->format('d/m/Y'),
                    'data_volta'       => $pedido->data_volta->format('d/m/Y'),
                    'status'           => $pedido->status,
                    'created_at'       => $pedido->created_at->format('d/m/Y H:i'),
                ],
            ], 200);
        } catch (\Throwable $th) {
            Log::error('Erro ao consultar pedido de viagem', ['message' => $th->getMessage()]);

            return response()->json([
                'status'  => 500,
                'message' => 'Ocorreu uma falha ao consultar o pedido de viagem.',
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $fields = $request->validate([
                'destino'    => 'required|string|max:255',
                'data_ida'   => 'required|date_format:d/m/Y',
                'data_volta' => [
                    'required',
                    'date_format:d/m/Y',
                    function (string $attribute, mixed $value, \Closure $fail) use ($request) {
                        $dataIda = Carbon::createFromFormat('d/m/Y', $request->input('data_ida'));
                        $dataVolta = Carbon::createFromFormat('d/m/Y', $value);
                        if ($dataVolta->lt($dataIda)) {
                            $fail('O campo data de volta deve ser uma data posterior ou igual a data de ida.');
                        }
                    },
                ],
                'status'     => 'sometimes|string|in:' . implode(',', PedidoViagem::statusPermitidos()),
            ]);

            $fields['id_user'] = $request->user()->id;
            $fields['nome_solicitante'] = $request->user()->name;
            $fields['status'] = $fields['status'] ?? PedidoViagem::STATUS_SOLICITADO;
            $fields['data_ida'] = Carbon::createFromFormat('d/m/Y', $fields['data_ida'])->format('Y-m-d');
            $fields['data_volta'] = Carbon::createFromFormat('d/m/Y', $fields['data_volta'])->format('Y-m-d');

            $pedido = PedidoViagem::create($fields);

            return response()->json([
                'status'  => 201,
                'message' => 'Pedido de viagem criado com sucesso.',
                'data'    => [
                    'id'               => $pedido->id,
                    'id_user'          => $pedido->id_user,
                    'nome_solicitante' => $pedido->nome_solicitante,
                    'destino'          => $pedido->destino,
                    'data_ida'         => $pedido->data_ida->format('d/m/Y'),
                    'data_volta'       => $pedido->data_volta->format('d/m/Y'),
                    'status'           => $pedido->status,
                    'created_at'       => $pedido->created_at->format('d/m/Y H:i'),
                ],
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 422,
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            Log::error('Erro ao criar pedido de viagem', ['message' => $th->getMessage()]);

            return response()->json([
                'status'  => 500,
                'message' => 'Ocorreu uma falha ao criar o pedido de viagem.',
            ], 500);
        }
    }

    /**
     * Atualiza o status de um pedido de viagem.
     * Apenas usuário administrador pode alterar o status (aprovado ou cancelado).
     * O usuário que fez o pedido não pode alterar o status.
     */
    public function updateStatus(Request $request, string $id): JsonResponse
    {
        try {
            if (!$request->user()->admin) {
                return response()->json([
                    'status'  => 403,
                    'message' => 'Apenas administradores podem alterar o status do pedido.',
                ], 403);
            }

            $pedido = PedidoViagem::find($id);

            if (!$pedido) {
                return response()->json([
                    'status'  => 404,
                    'message' => 'Pedido de viagem não encontrado.',
                ], 404);
            }

            $statusPermitidos = [PedidoViagem::STATUS_APROVADO, PedidoViagem::STATUS_CANCELADO];
            $request->validate([
                'status' => 'required|string|in:' . implode(',', $statusPermitidos),
            ]);

            $novoStatus = $request->input('status');
            if ($novoStatus === PedidoViagem::STATUS_CANCELADO && $pedido->status === PedidoViagem::STATUS_APROVADO) {
                return response()->json([
                    'status'  => 422,
                    'message' => 'Só é possível cancelar um pedido que ainda não foi aprovado.',
                ], 422);
            }

            $pedido->update(['status' => $novoStatus]);

            $pedido->load('user');
            if ($pedido->user && $pedido->user->email) {
                Mail::to($pedido->user->email)->send(new PedidoStatusAlteradoMail($pedido, $novoStatus));
            }

            return response()->json([
                'status'  => 200,
                'message' => 'Status do pedido atualizado com sucesso.',
                'data'    => [
                    'id'               => $pedido->id,
                    'id_user'          => $pedido->id_user,
                    'nome_solicitante' => $pedido->nome_solicitante,
                    'destino'          => $pedido->destino,
                    'data_ida'         => $pedido->data_ida->format('d/m/Y'),
                    'data_volta'       => $pedido->data_volta->format('d/m/Y'),
                    'status'           => $pedido->status,
                    'created_at'       => $pedido->created_at->format('d/m/Y H:i'),
                ],
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 422,
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            Log::error('Erro ao atualizar status do pedido de viagem', ['message' => $th->getMessage()]);

            return response()->json([
                'status'  => 500,
                'message' => 'Ocorreu uma falha ao atualizar o status do pedido.',
            ], 500);
        }
    }
}