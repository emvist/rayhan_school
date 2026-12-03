<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactMessageRequest;
use App\Models\ContactMessage;
use Illuminate\Http\JsonResponse;

class ContactMessageController extends Controller
{
    public function store(StoreContactMessageRequest $request): JsonResponse
    {
        // A filled honeypot gets the same answer, so bots learn nothing, but nothing is stored.
        if (! $request->isSpam()) {
            ContactMessage::create($request->validated());
        }

        return response()->json(['data' => ['status' => 'received']], 201);
    }
}
