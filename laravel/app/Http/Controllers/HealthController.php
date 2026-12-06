<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function check(Request $request): JsonResponse
    {
        return $this->status($request);
    }

    public function status(?Request $request = null): JsonResponse
    {
        try {
            $versionRow = DB::selectOne('SELECT version() AS v');
            $user = $request?->user();
            $showDiagnostics = app()->environment('local', 'testing', 'staging')
                || ($user && $user->hasAnyRole(['super_admin', 'academy_director']));

            if (! $showDiagnostics) {
                return response()->json([
                    'ok' => true,
                    'status' => 'healthy',
                    'database' => 'connected',
                    'checked_at' => now()->toIso8601String(),
                ]);
            }

            $tables = [
                'users',
                'applications',
                'contact_requests',
                'workflow_cases',
                'department_assignments',
                'audit_log',
            ];

            $counts = [];
            foreach ($tables as $table) {
                $counts[$table] = (int) DB::table($table)->count();
            }

            return response()->json([
                'ok' => true,
                'status' => 'healthy',
                'environment' => app()->environment(),
                'database' => 'connected',
                'driver' => DB::getDriverName(),
                'server_version' => $versionRow->v ?? 'PostgreSQL',
                'counts' => $counts,
                'checked_at' => now()->toIso8601String(),
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'status' => 'degraded',
                'database' => 'unavailable',
                'error' => 'Database health check failed.',
            ], 503);
        }
    }
}
