<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VerificationService;
use App\Models\AuditLog;
use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VerificationController extends Controller
{
    protected VerificationService $verificationService;

    public function __construct(
        VerificationService $verificationService
    ) {
        $this->verificationService = $verificationService;
    }

    public function sendEmailCode(Request $request)
    {
        try {
            $email = $request->input('email');
            $name = $request->input('name');
            $response = $this->verificationService->sendEmailCode($email, $name);

            return response()->json($response, 200);
        }

        catch(\Throwable $e) {
            Log::error('Sending Email Verification Code error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to send Email Verification Code',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function verifyEmailCode(Request $request)
    {
        try {
            $email = $request->input('email');
            $otp = $request->input('otp');
            $response = $this->verificationService->verifyEmailCode($email, $otp);

            if ($response['success']) {
                return response()->json($response, 200);
            } else {
                return response()->json($response, 400);
            }
        }

        catch(\Throwable $e) {
            Log::error('Verifying Email Verification Code error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to verify Email Verification Code',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function sendPhoneCode(Request $request)
    {
        try {
            $phoneNumber = $request->input('phone_number');
            $response = $this->verificationService->sendPhoneCode($phoneNumber);

            return response()->json($response, 200);
        }

        catch(\Throwable $e) {
            Log::error('Sending Phone Verification Code error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to send Phone Verification Code',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function verifyPhoneCode(Request $request)
    {
        try {
            $phoneNumber = $request->input('phone_number');
            $otp = $request->input('otp');
            $response = $this->verificationService->verifyPhoneCode($phoneNumber, $otp);

            if ($response['success']) {
                return response()->json($response, 200);
            } else {
                return response()->json($response, 400);
            }
        }

        catch(\Throwable $e) {
            Log::error('Verifying Phone Verification Code error', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'error' => 'Failed to verify Phone Verification Code',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}