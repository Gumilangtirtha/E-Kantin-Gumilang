<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        $whatsappNumber = Setting::query()
            ->where('key', 'whatsapp_number')
            ->value('value');

        return response()->json([
            'success' => true,
            'data' => [
                'whatsapp_number' => is_string($whatsappNumber) ? trim($whatsappNumber) : '',
            ],
        ]);
    }
}
