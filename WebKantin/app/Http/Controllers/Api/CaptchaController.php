<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class CaptchaController extends Controller
{
    public function generate(): JsonResponse
    {
        $a = random_int(1, 20);
        $b = random_int(1, 20);
        $isAddition = random_int(0, 1) === 1;

        if ($isAddition) {
            $question = "{$a} + {$b}";
            $answer = $a + $b;
        } else {
            $left = max($a, $b);
            $right = min($a, $b);
            $question = "{$left} - {$right}";
            $answer = $left - $right;
        }

        $captchaToken = (string) Str::uuid();
        Cache::put('captcha:' . $captchaToken, (string) $answer, now()->addMinutes(5));

        return response()->json([
            'captcha_token' => $captchaToken,
            'question' => $question,
        ]);
    }
}
