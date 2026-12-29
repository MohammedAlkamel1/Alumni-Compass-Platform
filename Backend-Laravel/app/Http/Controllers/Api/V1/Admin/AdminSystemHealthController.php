<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class AdminSystemHealthController extends BaseApiController
{
    public function index(): JsonResponse
    {
        $dbStatus = 'unhealthy';
        try {
            DB::connection()->getPdo();
            $dbStatus = 'healthy';
        } catch (\Exception $e) {
        }

        $cacheStatus = 'unhealthy';
        try {
            Cache::store()->get('health_check');
            $cacheStatus = 'healthy';
        } catch (\Exception $e) {
        }

        $diskTotal = disk_total_space('/');
        $diskFree = disk_free_space('/');
        $diskUsed = $diskTotal - $diskFree;
        $diskPercent = $diskTotal > 0 ? round(($diskUsed / $diskTotal) * 100) : 0;

        return $this->success([
            'server' => [
                'status' => 'healthy',
                'uptime' => 'Up',
                'memory_usage' => round(memory_get_usage() / 1024 / 1024, 2).' MB',
                'load_averages' => function_exists('sys_getloadavg') ? implode(', ', sys_getloadavg()) : 'N/A',
            ],
            'api' => [
                'status' => 'healthy',
                'message' => 'API is operational',
            ],
            'database' => [
                'status' => $dbStatus,
                'message' => $dbStatus === 'healthy' ? 'Database connection successful' : 'Database connection failed',
            ],
            'cache' => [
                'status' => $cacheStatus,
                'message' => $cacheStatus === 'healthy' ? 'Cache is working' : 'Cache connection failed',
            ],
            'queue' => [
                'status' => 'healthy',
                'message' => 'Queue is ready',
                'driver' => config('queue.default'),
            ],
            'storage' => [
                'status' => $diskPercent > 90 ? 'warning' : 'healthy',
                'message' => 'Storage is accessible',
                'disk_usage_percent' => $diskPercent,
                'free_bytes' => $diskFree,
            ],
            'additional' => [
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
                'environment' => app()->environment(),
            ],
        ]);
    }
}
