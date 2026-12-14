<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\UploadedDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UploadedDocument>
 */
class UploadedDocumentFactory extends Factory
{
    protected $model = UploadedDocument::class;

    public function definition(): array
    {
        // Document categories
        $categories = [
            'policy',
            'claim_form',
            'driving_license',
            'registration',
            'repair_estimate',
            'police_report',
            'photos',
            'medical',
            'invoice',
            'other',
        ];

        // File types
        $fileTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ];

        // Original file names
        $fileNames = [
            'Insurance_Policy_2024.pdf',
            'Vehicle_Registration.jpg',
            'Driving_License_Scan.pdf',
            'Repair_Estimate_Workshop.pdf',
            'Police_Report_FIR.pdf',
            'Accident_Photos_1.jpg',
            'Accident_Photos_2.jpg',
            'Medical_Bills.pdf',
            'Claim_Form_Filled.pdf',
            'ID_Proof_Citizenship.jpg',
            'Bank_Account_Statement.pdf',
            'Vehicle_Inspection_Report.pdf',
            'Towing_Receipt.jpg',
            'Workshop_Invoice.pdf',
        ];

        $fileType = $this->faker->randomElement($fileTypes);
        $extension = match ($fileType) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => 'pdf',
        };

        $originalName = $this->faker->randomElement($fileNames);
        $fileName = $this->faker->uuid . '.' . $extension;

        return [
            'client_id' => Client::inRandomOrder()->first()?->id ?? 1,
            'category' => $this->faker->randomElement($categories),
            'original_name' => $originalName,
            'file_path' => 'uploads/documents/' . $this->faker->year . '/' . $this->faker->month . '/' . $fileName,
            'file_type' => $fileType,
            'file_size' => $this->faker->numberBetween(10000, 5000000), // 10KB to 5MB
            'uploaded_at' => $this->faker->dateTimeBetween('-6 months', 'now'),
        ];
    }
}
