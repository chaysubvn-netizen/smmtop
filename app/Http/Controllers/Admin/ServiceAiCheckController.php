<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ServiceAiCheckController extends Controller
{
    public function index(Request $request)
    {
        // The log source will be connected to the OpenAI scanner in the next step.
        $logs = collect();

        return Inertia::render('Admin/ServiceAiChecks', [
            'logs' => [
                'data' => $logs->values(),
                'current_page' => 1,
                'last_page' => 1,
                'from' => null,
                'to' => null,
                'total' => 0,
            ],
            'stats' => ['total' => 0, 'safe' => 0, 'violations' => 0],
            'filters' => ['status' => $request->string('status', 'all')->toString(), 'search' => $request->string('search')->toString()],
            'config' => ['baseUrl' => route('admin.services.ai-checks')],
        ]);
    }
}
