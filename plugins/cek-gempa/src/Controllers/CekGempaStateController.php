<?php

namespace Plugins\CekGempa\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Plugins\CekGempa\Models\CekGempaState;

class CekGempaStateController extends Controller
{
    public function update(Request $request)
    {
        $deviceId = session('selectedDevice');

        if (!$deviceId) {
            return response()->json([
                'error'   => true,
                'message' => __('cek-gempa::messages.no_device'),
            ]);
        }

        $validated = $request->validate([
            'auto_send'     => 'required|boolean',
            'poll_interval' => 'required|integer|min:20|max:600',
        ]);

        CekGempaState::updateOrCreate(
            ['device_id' => $deviceId],
            [
                'auto_send'     => $validated['auto_send'],
                'poll_interval' => $validated['poll_interval'],
            ]
        );

        return response()->json([
            'error'   => false,
            'message' => __('cek-gempa::messages.settings_saved'),
        ]);
    }
}
