<?php

namespace App\Http\Controllers;

use App\Exceptions\MantaProviderException;
use App\Models\User;
use App\Services\GradeCalculator;
use App\Services\MantaAssistantService;
use App\Services\MantaGradeTools;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MantaAssistantController extends Controller
{
    public function ask(
        Request $request,
        GradeCalculator $calculator,
        MantaAssistantService $assistant,
        MantaGradeTools $gradeTools,
    ): JsonResponse {
        $question = trim((string) $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:500'],
        ])['question']);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        try {
            return response()->json($assistant->reply($user, $question, $calculator, $gradeTools));
        } catch (MantaProviderException $exception) {
            report($exception);

            $message = match ($exception->statusCode) {
                401 => 'OpenAI rejected the configured API credential. Check OPENAI_API_KEY, clear cached configuration, and try again. Your gradebook was not changed.',
                429 => 'OpenAI returned HTTP 429: the API rate limit or usage quota was reached. Wait briefly and check API usage, billing, and project limits. Your gradebook was not changed.',
                default => 'Manta could not reach its AI service right now. Your gradebook was not changed; please try again.',
            };

            return response()->json([
                'message' => $message,
            ], 503);
        }
    }

    public function confirmGradeUpdate(Request $request, MantaGradeTools $gradeTools): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $confirmationId = (string) $request->validate([
            'confirmation_id' => ['required', 'uuid'],
        ])['confirmation_id'];

        return response()->json($gradeTools->confirmGradeUpdate($user, $confirmationId));
    }

    public function cancelGradeUpdate(Request $request, MantaGradeTools $gradeTools): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $confirmationId = (string) $request->validate([
            'confirmation_id' => ['required', 'uuid'],
        ])['confirmation_id'];

        $gradeTools->cancelGradeUpdate($user, $confirmationId);

        return response()->json(['answer' => 'The proposed grade change was cancelled.']);
    }
}
