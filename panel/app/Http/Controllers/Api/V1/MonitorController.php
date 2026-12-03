<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\IspconfigUser;
use App\Models\SysDatalog;
use App\Models\SysLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonitorController extends Controller
{
    /**
     * List recent sys_datalog provisioning jobs (Admin only).
     */
    public function datalog(Request $request): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        $jobs = SysDatalog::query()
            ->orderByDesc('datalog_id')
            ->limit(50)
            ->get(['datalog_id', 'server_id', 'dbtable', 'dbidx', 'action', 'tstamp', 'user', 'status', 'error']);

        return response()->json(['data' => $jobs]);
    }

    /**
     * List recent system log entries (Admin only).
     */
    public function logs(Request $request): JsonResponse
    {
        /** @var IspconfigUser $user */
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        $logs = SysLog::query()
            ->orderByDesc('syslog_id')
            ->limit(50)
            ->get(['syslog_id', 'server_id', 'datalog_id', 'loglevel', 'tstamp', 'message']);

        return response()->json(['data' => $logs]);
    }
}
