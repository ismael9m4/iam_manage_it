<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChatMessageRequest;
use App\Services\Chat\GoogleChatService;
use Illuminate\Http\JsonResponse;

/** Webhook acotado de Google Chat (Fase 10, D083/D088). Sin sesión web. */
class GoogleChatController extends Controller
{
    public function store(ChatMessageRequest $request, GoogleChatService $service): JsonResponse
    {
        // Autenticación y validación ya ejecutadas por ChatMessageRequest.
        $result = $service->handle($request->validated(), $request);

        // Respuesta síncrona de texto simple (D090). `{}` = sin respuesta visible.
        return response()->json($result['text'] === '' ? (object) [] : ['text' => $result['text']]);
    }
}
