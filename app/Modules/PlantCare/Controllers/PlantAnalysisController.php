<?php

namespace App\Modules\PlantCare\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Modules\PlantCare\Services\PlantAIService;

class PlantAnalysisController extends Controller
{
    protected $aiService;

    public function __construct(PlantAIService $aiService)
    {
        $this->aiService = $aiService;
    }

    public function handle(Request $request)
    {
        $request->validate([
            'image' => 'required|image',
            'type' => 'required|in:guide,diagnosis' // Decide action
        ]);

        $path = $request->file('image')->getRealPath();

        // Step 1: Who is this plant?
        $identity = $this->aiService->identifyPlant($path);
        
        if (!$identity === 'NOT A PLANT' || !$identity) {
            return response()->json([
                'error' => 'No plant detected',
                'message' => 'Please upload image again. I don\'t think this is a plant.'
            ], 422);
        }

        // Step 2: Route request based on user intent
        if ($request->type === 'guide') {
            $data = $this->aiService->getCareGuide($identity);
            return response()->json(['type' => 'guide', 'data' => $data]);
        } 
        
        if ($request->type === 'diagnosis') {
            $advice = $this->aiService->diagnoseDisease($path, $identity);
            return response()->json([
                'type' => 'diagnosis',
                'plant' => $identity['common_name'],
                'advice' => $advice
            ]);
        }
    }
}