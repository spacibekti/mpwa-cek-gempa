<?php

namespace Plugins\CekGempa\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Plugins\CekGempa\Models\CekGempaState;
use Plugins\CekGempa\Models\CekGempaTarget;
use Plugins\CekGempa\Services\BmkgGempaService;

class CekGempaController extends Controller
{
    public function __construct(
        protected BmkgGempaService $service
    ) {}

    public function index(Request $request)
    {
        $deviceId = session('selectedDevice');

        $targets = [];
        $state   = null;

        if ($deviceId) {
            $targets = CekGempaTarget::where('user_id', auth()->id())
                ->where('device_id', $deviceId)
                ->orderBy('created_at', 'desc')
                ->get();

            $state = CekGempaState::firstOrCreate(
                ['device_id' => $deviceId],
                ['auto_send' => 0, 'poll_interval' => 60]
            );
        }

        $gempa = $deviceId ? $this->service->latest() : null;

        return view('cek-gempa::index', compact('gempa', 'targets', 'state', 'deviceId'));
    }

    public function refresh(Request $request)
    {
        $gempa = $this->service->latest();

        if (!$gempa) {
            return response()->json([
                'error'   => true,
                'message' => __('cek-gempa::messages.fetch_failed'),
            ]);
        }

        return response()->json([
            'error'   => false,
            'message' => __('cek-gempa::messages.fetch_success'),
            'data'    => $gempa,
        ]);
    }

    public function groups(Request $request)
    {
        $deviceId = session('selectedDevice');

        if (!$deviceId) {
            return response()->json([
                'error'   => true,
                'message' => __('cek-gempa::messages.no_device'),
            ]);
        }

        try {
            // Call Node.js plugin route to get groups
            $nodeUrl  = config('app.node_url', 'http://localhost:6001');
            $response = Http::timeout(15)->get($nodeUrl . '/plugin/cek-gempa/groups', [
                'device' => $deviceId,
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'error'   => true,
                    'message' => __('cek-gempa::messages.groups_failed'),
                ]);
            }

            $body = $response->json();

            return response()->json([
                'error'   => false,
                'message' => __('cek-gempa::messages.groups_loaded'),
                'data'    => $body['data'] ?? [],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'error'   => true,
                'message' => __('cek-gempa::messages.groups_failed'),
            ]);
        }
    }
}
