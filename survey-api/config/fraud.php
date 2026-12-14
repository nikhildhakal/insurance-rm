<?php

return [
    'accident_level' => [
        'garage_repeat_threshold' => env('FRAUD_GARAGE_REPEAT_THRESHOLD', 10),
        'driver_repeat_threshold' => env('FRAUD_DRIVER_REPEAT_THRESHOLD', 5),
        'license_repeat_threshold' => env('FRAUD_LICENSE_REPEAT_THRESHOLD', 2),
    ],
    'document_level' => [
        'chassis_repeat_threshold' => env('FRAUD_CHASSIS_REPEAT_THRESHOLD', 2),
        'engine_repeat_threshold' => env('FRAUD_ENGINE_REPEAT_THRESHOLD', 2),
        'assessment_gap_amount_threshold' => env('FRAUD_ASSESSMENT_GAP_AMOUNT_THRESHOLD', 100000),
        'assessment_gap_percentage_threshold' => env('FRAUD_ASSESSMENT_GAP_PERCENTAGE_THRESHOLD', 30),
    ],
    'miscellaneous' => [
        'claims_by_investigator_threshold' => env('FRAUD_CLAIMS_BY_INVESTIGATOR_THRESHOLD', 3),
        'high_frequency_zone_threshold' => env('FRAUD_HIGH_FREQUENCY_ZONE_THRESHOLD', 3),
        'repeat_offender_threshold' => env('FRAUD_REPEAT_OFFENDER_THRESHOLD', 2),
        'duplicate_accident_threshold' => env('FRAUD_DUPLICATE_ACCIDENT_THRESHOLD', 2),
        'suspicious_claimant_threshold' => env('FRAUD_SUSPICIOUS_CLAIMANT_THRESHOLD', 3),
        'suspicious_claimant_loss_threshold' => env('FRAUD_SUSPICIOUS_CLAIMANT_LOSS_THRESHOLD', 100000),
    ],
];
