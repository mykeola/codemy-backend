<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PlantProfileSeeder extends Seeder
{
    public function run()
    {
        $now = Carbon::now();

        $profiles = [
            [
                'scientific_name' => 'Solanum lycopersicum',
                'common_name' => 'Tomato',
                'care_guide' => "1. Soil: Well-drained, loamy soil with pH 6.0-6.8.\n2. Water: Regular, deep watering (1-2 inches/week). Avoid wetting leaves to prevent fungus.\n3. Sun: Full sun (6-8 hours daily).\n4. Fertilizer: Heavy feeder; use balanced fertilizer at planting and switch to low-nitrogen when fruiting starts.",
                'common_diseases' => "1. Early Blight: Dark spots on lower leaves with concentric rings.\n2. Late Blight: Greasy-looking grey spots on leaves/fruit. Highly destructive.\n3. Blossom End Rot: Black scabs on the bottom of the fruit (Calcium deficiency).",
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'scientific_name' => 'Zea mays',
                'common_name' => 'Maize (Corn)',
                'care_guide' => "1. Soil: Nitrogen-rich, well-drained soil.\n2. Water: Critical during tasseling and silking stages. Needs consistent moisture.\n3. Planting: Plant in blocks (not single rows) to ensure pollination.\n4. Spacing: 30cm between plants, 75cm between rows.",
                'common_diseases' => "1. Maize Streak Virus: Yellow streaks running parallel to veins. Spread by leafhoppers.\n2. Fall Armyworm: Ragged holes in leaves and sawdust-like frass in whorls.\n3. Rust: Pustules (bumps) on leaves appearing orange or brown.",
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'scientific_name' => 'Manihot esculenta',
                'common_name' => 'Cassava',
                'care_guide' => "1. Soil: Tolerates poor soil, but prefers sandy loam. Good drainage is essential to prevent root rot.\n2. Water: Highly drought-tolerant once established.\n3. Harvest: Ready 9-12 months after planting when lower leaves turn yellow and fall off.\n4. Propagation: Use healthy stem cuttings (stakes) from a mature plant.",
                'common_diseases' => "1. Cassava Mosaic Disease: Mottled yellow/green leaves, distorted shape. Transmitted by whiteflies.\n2. Cassava Brown Streak Disease: Yellowing along veins, brown streaks on stems, and dry rot in roots.\n3. Bacterial Blight: Water-soaked spots on leaves (blight) and gum exudation on stems.",
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'scientific_name' => 'Capsicum annuum',
                'common_name' => 'Bell Pepper / Chili',
                'care_guide' => "1. Temperature: Warm-season crop; sensitive to frost.\n2. Soil: Rich, loamy soil with good drainage.\n3. Water: Keep soil consistently moist but not waterlogged. Mulching helps retain moisture.\n4. Support: Heavy fruit loads may require staking.",
                'common_diseases' => "1. Anthracnose: Sunken, circular spots on fruit, often with pinkish spores.\n2. Powdery Mildew: White powdery growth on leaves, reducing yield.\n3. Bacterial Spot: Small, water-soaked spots on leaves and fruit that turn brown.",
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('plant_profile')->insert($profiles);
    }
}