<?php

namespace Plugins\CekGempa\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Plugins\CekGempa\Models\CekGempaTarget;

class CekGempaTargetController extends Controller
{
    public function store(Request $request)
    {
        $deviceId = session('selectedDevice');

        if (!$deviceId) {
            return response()->json([
                'error'   => true,
                'message' => __('cek-gempa::messages.no_device'),
            ]);
        }

        $validated = $request->validate([
            'name'   => 'nullable|string|max:128',
            'type'   => 'required|in:personal,group',
            'target' => 'required|string|max:128',
        ]);

        // Normalise phone number: strip leading +
        if ($validated['type'] === 'personal') {
            $validated['target'] = ltrim($validated['target'], '+');
        }

        CekGempaTarget::create([
            'user_id'   => auth()->id(),
            'device_id' => $deviceId,
            'name'      => $validated['name'] ?? null,
            'type'      => $validated['type'],
            'target'    => $validated['target'],
            'status'    => 'active',
        ]);

        return response()->json([
            'error'   => false,
            'message' => __('cek-gempa::messages.target_added'),
        ]);
    }

    public function toggle(Request $request, int $id)
    {
        $deviceId = session('selectedDevice');

        $target = CekGempaTarget::where('id', $id)
            ->where('user_id', auth()->id())
            ->where('device_id', $deviceId)
            ->firstOrFail();

        $target->update([
            'status' => $target->status === 'active' ? 'inactive' : 'active',
        ]);

        return response()->json([
            'error'   => false,
            'message' => __('cek-gempa::messages.target_updated'),
            'status'  => $target->status,
        ]);
    }

    public function destroy(Request $request, int $id)
    {
        $deviceId = session('selectedDevice');

        $target = CekGempaTarget::where('id', $id)
            ->where('user_id', auth()->id())
            ->where('device_id', $deviceId)
            ->firstOrFail();

        $target->delete();

        return response()->json([
            'error'   => false,
            'message' => __('cek-gempa::messages.target_deleted'),
        ]);
    }
}
