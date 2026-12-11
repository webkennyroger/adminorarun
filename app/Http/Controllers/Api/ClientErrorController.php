<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ClientErrorController extends Controller
{
    private const MESSAGE_LIMIT = 1000;

    private const STACK_LIMIT = 8000;

    /**
     * Recebe um erro não tratado do app e o grava no canal `client_errors`.
     *
     * A autenticação é opcional: se o app mandar um token válido, só o id do
     * usuário entra no registro. IP, e-mail e demais dados pessoais não são
     * gravados. Textos maiores que o limite são truncados (e o corpo é
     * recusado se for absurdamente grande); campos extras são descartados.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'message' => 'required|string|max:5000',
            'stack' => 'nullable|string|max:40000',
            'app_version' => 'nullable|string|max:32',
            'platform' => 'nullable|string|max:32',
            'os_version' => 'nullable|string|max:64',
            'screen' => 'nullable|string|max:120',
            'build_mode' => 'nullable|string|in:release,profile,debug',
        ]);

        $data['message'] = mb_substr($data['message'], 0, self::MESSAGE_LIMIT);
        if (isset($data['stack'])) {
            $data['stack'] = mb_substr($data['stack'], 0, self::STACK_LIMIT);
        }

        Log::channel('client_errors')->error($data['message'], [
            'user_id' => $request->user('sanctum')?->id,
            ...array_diff_key($data, ['message' => true]),
        ]);

        return response()->noContent();
    }
}
