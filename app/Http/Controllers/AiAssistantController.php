<?php

namespace App\Http\Controllers;

use App\Services\NeuroAiService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class AiAssistantController extends Controller
{
    public function reply(Request $request, NeuroAiService $ai)
    {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'max:1000'],
            'history' => ['sometimes', 'array', 'max:10'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        $student = $user->role === 'student' ? $user->student : null;

        try {
            $history = array_slice($validated['history'] ?? [], -10);
            $reply = $student
                ? $ai->explainLearnerConversation(
                    $history,
                    $validated['prompt'],
                    $student->kid_track_label,
                    $student->age
                )
                : $ai->explainPortalConversation($history, $validated['prompt'], $user->role);

            return response()->json(['reply' => $reply]);
        } catch (ConnectionException|RuntimeException $exception) {
            Log::error('AI Study Helper could not generate a reply.', [
                'user_id' => $user->id,
                'role' => $user->role,
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return response()->json([
                'reply' => 'The Study Helper is temporarily unavailable. Please try again in a little while.',
            ], 503);
        }
    }
}
