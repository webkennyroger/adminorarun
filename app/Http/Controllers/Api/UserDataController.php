<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\UserDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Documentos do próprio usuário (tênis, metas, treinos salvos) que o app guarda no aparelho e sincroniza aqui,
 * para não se perderem ao sair da conta ou trocar de aparelho. Cada documento é um JSON por chave; vale a última
 * escrita: um PUT com data de versão mais antiga que a do servidor recebe 409 com o documento do servidor.
 */
class UserDataController extends Controller
{
    /** Tolerância para relógios de aparelho adiantados: uma versão no futuro além disso é tratada como "agora". */
    private const CLOCK_SKEW_MINUTES = 5;

    public function show(Request $request, string $key): JsonResponse
    {
        $document = $this->find($request, $key);

        return response()->json($this->payload($key, $document));
    }

    public function update(Request $request, string $key): JsonResponse
    {
        $validated = $request->validate([
            'data' => ['present', 'array'],
            'updated_at' => ['required', 'date'],
        ]);

        $encoded = json_encode($validated['data']);
        if ($encoded === false || strlen($encoded) > UserDocument::MAX_BYTES) {
            return response()->json([
                'message' => 'O documento é grande demais.',
                'errors' => ['data' => ['O documento é grande demais.']],
            ], 422);
        }

        // No fuso do app, que é como o Eloquent grava as datas.
        $clientVersion = Carbon::parse($validated['updated_at'])->setTimezone(config('app.timezone'))->startOfMillisecond();
        if ($clientVersion->greaterThan(now()->addMinutes(self::CLOCK_SKEW_MINUTES))) {
            $clientVersion = now()->startOfMillisecond();
        }

        $conflict = null;
        DB::transaction(function () use ($request, $key, $validated, $clientVersion, &$conflict) {
            $document = UserDocument::where('user_id', $request->user()->id)->where('key', $key)->lockForUpdate()->first();

            if ($document && $document->updated_at->greaterThan($clientVersion)) {
                $conflict = $document;

                return;
            }

            UserDocument::updateOrCreate(
                ['user_id' => $request->user()->id, 'key' => $key],
                ['data' => $validated['data'], 'updated_at' => $clientVersion] + ($document ? [] : ['created_at' => now()]),
            );
        });

        if ($conflict) {
            return response()->json($this->payload($key, $conflict), 409);
        }

        return response()->json($this->payload($key, $this->find($request, $key)));
    }

    private function find(Request $request, string $key): ?UserDocument
    {
        return UserDocument::where('user_id', $request->user()->id)->where('key', $key)->first();
    }

    /** @return array{key: string, data: mixed, updated_at: string|null} */
    private function payload(string $key, ?UserDocument $document): array
    {
        return [
            'key' => $key,
            'data' => $document?->data,
            'updated_at' => $document?->updated_at?->copy()->utc()->format('Y-m-d\TH:i:s.v\Z'),
        ];
    }
}
