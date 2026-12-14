<?php

namespace App\Http\Controllers;

use App\Models\District;
use App\Models\Municipality;
use OpenApi\Attributes as OA;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FrontendController extends Controller
{
    #[OA\Get(
        path: '/api/districts',
        tags: ['Location'],
        summary: 'Get districts',
        responses: [new OA\Response(response: 200, description: 'District list')]
    )]
    public function districts()
    {
        return response()->json(District::orderBy('name')->get(['id', 'name', 'nepali_name', 'province_id']));
    }

    public function municipalities($district_id)
    {
        return response()->json(
            Municipality::where('district_id', $district_id)
                ->orderBy('name')
                ->get(['id', 'name', 'nepali_name', 'type', 'type_np'])
        );
    }

    public function checkSubscription(Request $request)
    {

        // Get license key from .env
        $licenseKey = config('app.license_key');
        $apiUrl = config('app.subscription_api_url');


        if (!$licenseKey) {
            return response()->json([
                'status' => 'error',
                'message' => 'License key not configured'
            ], 500);
        }

        if (!$apiUrl) {
            return response()->json([
                'status' => 'error',
                'message' => 'API URL not configured'
            ], 500);
        }

        try {
            $fullUrl = $apiUrl . '/api/subs-check';
          

            // Call external subscription API from BACKEND only
            $response = Http::timeout(10)->withoutVerifying()->post($fullUrl, [
                'license_key' => $licenseKey
            ]);

         

            if ($response->failed()) {
                
                return response()->json([
                    'status' => 'error',
                    'message' => 'Subscription check failed: HTTP ' . $response->status()
                ], 500);
            }

            $data = $response->json();
          

            // Return only what frontend needs
            $result = [
                'status' => $data['status'] ?? 'unknown',
                'showWarning' => $data['showWarning'] ?? false,
                'remainingDays' => $data['remainingDays'] ?? 0,
                'expires_at' => $data['expires_at'] ?? null,
            ];

           

            return response()->json($result);
        } catch (\Exception $error) {
          

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to check subscription'
            ], 500);
        }
    }
}
