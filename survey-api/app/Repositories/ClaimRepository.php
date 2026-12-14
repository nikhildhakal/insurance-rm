<?php

namespace App\Repositories;

use App\Models\Claim;

class ClaimRepository
{
    // List of relationships we load often
    private array $commonRelations = [
        'client',
        'policyDetail',
        'vehicleParticularsByType',
        'surveyors',
        'surveyVisits',
        'incidentDetail',
        'damageType',
        'executiveSummary',
        'lossAssessmentItems',
        'status',
    ];

    public function getClaimWithFullData($id)
    {
        return Claim::with($this->commonRelations)
            ->findOrFail($id);
    }

    public function getClaimForNote($id)
    {
        return Claim::with($this->commonRelations)
            ->findOrFail($id);
    }

    // You can add more methods later
}
