<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAdmissionEnquiryRequest;
use App\Models\AdmissionEnquiry;
use Illuminate\Http\JsonResponse;

class AdmissionEnquiryController extends Controller
{
    public function store(StoreAdmissionEnquiryRequest $request): JsonResponse
    {
        // A filled honeypot gets the same answer, so bots learn nothing, but nothing is stored.
        if (! $request->isSpam()) {
            $data = $request->validated();
            $data['version'] = $data['version'] ?? 'bangla';

            AdmissionEnquiry::create($data);
        }

        return response()->json(['data' => ['status' => 'received']], 201);
    }
}
