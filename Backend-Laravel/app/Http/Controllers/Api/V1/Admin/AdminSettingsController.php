<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

final class AdminSettingsController extends BaseApiController
{
    public function index(): JsonResponse
    {
        // Return all settings as flat key=>value
        $settings = SystemSetting::pluck('value', 'key')->toArray();

        return $this->success($settings);
    }

    public function update(Request $request): JsonResponse
    {
        // Accept any key-value pairs from the settings form
        // The frontend sends { settings: { key: value, ... } } OR flat { key: value }
        $payload = $request->input('settings', $request->all());

        if (is_array($payload)) {
            foreach ($payload as $key => $value) {
                if (is_string($key) && $key !== '') {
                    SystemSetting::updateOrCreate(
                        ['key' => $key],
                        ['value' => $value]
                    );
                }
            }
        }

        return $this->success(SystemSetting::pluck('value', 'key'), 'Settings updated successfully.');
    }

    public function getNotifications(): JsonResponse
    {
        $settings = SystemSetting::where('group', 'notifications')->pluck('value', 'key')->toArray();

        return $this->success($settings);
    }

    public function updateNotifications(Request $request): JsonResponse
    {
        $payload = $request->all();

        foreach ($payload as $key => $value) {
            SystemSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => 'notifications']
            );
        }

        return $this->success(
            SystemSetting::where('group', 'notifications')->pluck('value', 'key'),
            'Notification settings updated.'
        );
    }

    public function clearCache(): JsonResponse
    {
        Artisan::call('cache:clear');
        Artisan::call('config:clear');

        return $this->success(null, 'Cache cleared successfully.');
    }

    public function clearLogs(): JsonResponse
    {
        $logPath = storage_path('logs/laravel.log');
        if (File::exists($logPath)) {
            File::put($logPath, '');
        }

        return $this->success(null, 'Logs cleared successfully.');
    }
}
