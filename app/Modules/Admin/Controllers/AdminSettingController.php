<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Models\SystemSetting;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    public function index()
    {
        // Always get the first row
        return response()->json(SystemSetting::current());
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'platform_name' => 'required|string|max:50',
            'maintenance_mode' => 'boolean'
        ]);

        $settings = SystemSetting::current();
        $settings->update($validated);

        return response()->json([
            'message' => 'Settings saved successfully',
            'settings' => $settings
        ]);
    }
}