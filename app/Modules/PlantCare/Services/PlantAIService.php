<?php

namespace App\Modules\PlantCare\Services;

use Illuminate\Support\Facades\Http;
use App\Modules\PlantCare\Models\PlantProfile;

class PlantAIService
{
    // 1. Identify the Plant (The "Eyes")
    public function identifyPlant($imagePath)
    {
        $apiKey = env('PLANTNET_API_KEY');
        
        // FIX: Put all configuration parameters IN THE URL, not the body array
        $url = "https://my-api.plantnet.org/v2/identify/all?api-key={$apiKey}&include-related-images=false&lang=en";

        $response = Http::attach(
            'images', file_get_contents($imagePath), 'plant.jpg'
        )->post($url); // <--- Pass ONLY the URL here

        if ($response->failed()) {
            \Log::error('PlantNet Error: ' . $response->body());
            return null;
        }

        $results = $response->json()['results'] ?? [];
        
        if (empty($results)) {
            // We log it for you (the developer)
            \Log::info('PlantNet found no matches for image.');
            // We return false or a specific error code
            return 'NOT_A_PLANT'; 
        }

        return [
            'scientific_name' => $results[0]['species']['scientificNameWithoutAuthor'],
            'common_name' => $results[0]['species']['commonNames'][0] ?? 'Unknown',
            'accuracy' => $results[0]['score']
        ];
    }

    // 2. Get General Guide (The "Cache" Logic)
    public function getCareGuide($identity)
    {
        // Check Cache (Database)
        $profile = PlantProfile::where('scientific_name', $identity['scientific_name'])->first();

        if ($profile) {
            return $profile;
        }

        // Cache Miss: Ask Gemini
        $prompt = "Write a care guide for {$identity['common_name']} ({$identity['scientific_name']}) for an agricultural setting. Include: 1. Watering/Sun requirements. 2. Three common diseases.";
        
        $aiContent = $this->askGemini($prompt);

        // Save to Database
        return PlantProfile::create([
            'scientific_name' => $identity['scientific_name'],
            'common_name' => $identity['common_name'],
            'care_guide' => $aiContent,
            'common_diseases' => 'Refer to guide',
        ]);
    }

    // 3. Diagnose Specific Disease (Real-time, No Cache)
    public function diagnoseDisease($imagePath, $identity)
    {
        // We send the image AND the name to Gemini for specific visual analysis
        // Note: Gemini Pro Vision accepts images. 
        // For simplicity here, we assume text-based diagnosis or using a specialized endpoint.
        // If using Gemini 1.5 Flash, you can send the image base64.
        
        $prompt = "I have identified this plant as {$identity['common_name']}. Look at the image specifically. Does it show signs of disease? If so, how do I treat it?";
        
        // *Pseudocode for Gemini Vision call*
        return $this->askGeminiWithImage($prompt, $imagePath); 
    }

    private function askGemini($prompt)
    {
        // $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . env('GEMINI_API_KEY');
        $response = Http::withHeaders(['Content-Type' => 'application/json'])
            ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . env('GEMINI_API_KEY'), [
                'contents' => [['parts' => [['text' => $prompt]]]]
            ]);
        
        return $response->json()['candidates'][0]['content']['parts'][0]['text'] ?? 'AI Error';
    }
    
    private function askGeminiWithImage($prompt, $imagePath) {
    // Detect actual mime type (jpeg, png, etc.)
    $mimeType = mime_content_type($imagePath);
    $imageData = base64_encode(file_get_contents($imagePath));

    $response = Http::post('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . env('GEMINI_API_KEY'), [
        'contents' => [[
            'parts' => [
                ['text' => $prompt],
                ['inline_data' => [
                    'mime_type' => $mimeType, 
                    'data' => $imageData
                ]]
            ]
        ]]
    ]);
    
    // DEBUGGING: Change 'AI Error' to see the real error message if it fails
    if ($response->failed()) {
        \Log::error("Gemini AI Failed: " . $response->body());
        return "AI Error: " . ($response->json()['error']['message'] ?? 'Unknown');
    }
        
    return $response->json()['candidates'][0]['content']['parts'][0]['text'] ?? 'No analysis found';
}
}