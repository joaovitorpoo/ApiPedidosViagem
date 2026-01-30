<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class UserController extends Controller {
    public function cadastrar(Request $request): JsonResponse
    {
        try {
            $fields = $request->validate([
                'name'     => 'required|string|max:255',
                'email'    => 'required|email|unique:users,email',
                'password' => 'required|string|min:8',
                'admin'    => 'sometimes|boolean',
            ]);

            $fields['admin'] = $fields['admin'] ?? false;

            $usuario = User::create($fields);

            $token = $usuario->createToken('auth-token')->plainTextToken;

            return response()->json([
                'status'  => 201,
                'message' => 'Cadastro efetuado com sucesso!',
                'data'    => [
                    'usuario' => $usuario->name,
                    'token'   => $token,
                ],
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 422,
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            Log::error('Erro ao cadastrar usuário', ['message' => $th->getMessage()]);

            return response()->json([
                'status'  => 500,
                'message' => 'Ocorreu uma falha ao se cadastrar.',
            ], 500);
        }
    }

    public function login(Request $request): JsonResponse
    {
        try {
            $fields = $request->validate([
                'email'    => 'required|email',
                'password' => 'required|string',
            ]);

            $usuario = User::where('email', $fields['email'])->first();

            if (!$usuario || !Hash::check($fields['password'], $usuario->password)) {
                return response()->json([
                    'status'  => 401,
                    'message' => 'Usuário ou senha inválidos.',
                ], 401);
            }

            $token = $usuario->createToken('auth-token')->plainTextToken;

            return response()->json([
                'status'  => 201,
                'message' => 'Login efetuado com sucesso.',
                'data'    => [
                    'usuario' => $usuario->name,
                    'token'   => $token,
                ],
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'status'  => 422,
                'message' => $e->getMessage(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $th) {
            Log::error('Erro ao efetuar login', ['message' => $th->getMessage()]);

            return response()->json([
                'status'  => 500,
                'message' => 'Ocorreu uma falha ao efetuar login.',
            ], 500);
        }
    }
}
