<?php

namespace App\Modules\Admin\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Admin\Models\SystemSetting;
use Illuminate\Http\Request;

class AdminSettingController extends Controller
{
    public function index()
    {
        $settings = SystemSetting::first();
        
        if (!$settings) {
            return response()->json([
                'platform_name' => 'Codemy',
                'maintenance_mode' => false,
                'free_tier_monthly_quota' => 0,
                'premium_monthly_quota' => 0,
                'monthly_subscription_price' => 0,
                'yearly_subscription_price' => 0,
                'student_intro_video' => '',
                'lecturer_intro_video' => '',
                'admin_intro_video' => ''
            ]);
        }
        
        return response()->json($settings);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'platform_name' => 'required|string|max:50',
            'maintenance_mode' => 'required|boolean',
            'free_tier_monthly_quota' => 'required|integer|min:0',
            'premium_monthly_quota' => 'required|integer|min:0',
            'monthly_subscription_price' => 'required|integer|min:0',
            'yearly_subscription_price' => 'required|integer|min:0',
            'student_intro_video' => 'nullable|string',
            'lecturer_intro_video' => 'nullable|string',
            'admin_intro_video' => 'nullable|string'
        ]);

        // Convert maintenance_mode to boolean manually
        // The frontend sends true/false which might be interpreted as string 'true' / 'false'
        // Actually, $request->boolean('maintenance_mode') is better, but filter_var works.
        $validated['maintenance_mode'] = filter_var($request->maintenance_mode, FILTER_VALIDATE_BOOLEAN);

        $settings = SystemSetting::first();

        if ($settings) {
            $settings->update($validated);
        } else {
            $settings = SystemSetting::create($validated);
        }

        return response()->json([
            'message' => 'Settings saved successfully',
            'settings' => $settings
        ]);
    }
}