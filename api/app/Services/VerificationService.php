<?php

namespace App\Services;

use Illuminate\Support\Facades\Mail;
use App\Mail\SendEmailCode;
use App\Models\User;
use App\Models\UserVerification;
use Illuminate\Support\Str;
use Carbon\Carbon;

class VerificationService
{
    public function sendEmailCode($email)
    {

        try {
            // Find user by email
            $user = User::where('email', $email)->first();
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found with the provided email',
                ];
            }

            $existingVerification = UserVerification::where('user_id', $user->id)
                ->where('type', 'email')
                ->orderBy('updated_at', 'desc')
                ->first();

            // Store the original updated_at for rate limiting (before we modify it)
            $originalUpdatedAt = $existingVerification ? $existingVerification->updated_at : null;

            if ($existingVerification) {
                // Check if there's a pending verification
                if ($existingVerification->status === 'pending') {
                    // Check if code has expired
                    if ($existingVerification->code_expires_at < Carbon::now()) {
                        $existingVerification->status = 'expired';
                        // Don't update updated_at here - keep original for rate limiting
                        $existingVerification->save();
                    } else {
                        // Code is still valid, don't allow sending a new one
                        return [
                            'success' => false,
                            'message' => 'Email verification code already sent',
                            'code_expires_at' => Carbon::parse($existingVerification->code_expires_at)->toIso8601String(),
                        ];
                    }
                }
                
                // If attempts is 2, mark as failed
                if ($existingVerification->attempts >= 2) {
                    $existingVerification->status = 'failed';
                    // Don't update updated_at here - keep original for rate limiting
                    $existingVerification->save();
                }
            }

            /* // If there's no pending verification, check rate limiting (10 minutes)
            // Only apply rate limiting if there's no pending verification
            if (!$existingVerification || $existingVerification->status !== 'pending') {
                if ($originalUpdatedAt) {
                    $lastActivity = Carbon::parse($originalUpdatedAt);
                    // Calculate how many minutes have passed since last activity
                    $minutesSinceLastActivity = $lastActivity->diffInMinutes(Carbon::now());
                    
                    if ($minutesSinceLastActivity < 10) {
                        $remainingMinutes = 10 - $minutesSinceLastActivity;
                        // Round up to nearest minute, but cap at 10
                        $remainingMinutes = min(10, ceil($remainingMinutes));
                        return [
                            'success' => false,
                            'message' => 'Please wait ' . $remainingMinutes . ' more minute(s) before requesting a new verification code',
                        ];
                    }
                }
            } */

            $code = rand(100000, 999999);

            $data = [
                'name' => $user->first_name,
                'code' => $code,
                'expiry' => 5,
            ];

            // Calculate expiration time (5 minutes from now)
            $expiresAt = Carbon::now()->addMinutes(5);

            // Create or update user verification record
            $verification = UserVerification::firstOrNew([
                'user_id' => $user->id,
                'type' => 'email',
            ]);

            // Set ID only if it's a new record
            if (!$verification->exists) {
                $verification->id = Str::uuid()->toString();
            }

            $hashCode = hash('sha256', $code);

            // Update verification details
            $verification->value = $email;
            $verification->verification_code = (string) $hashCode;
            $verification->code_expires_at = $expiresAt;
            $verification->status = 'pending';
            $verification->attempts = 0;
            $verification->created_at = Carbon::now();
            $verification->updated_at = Carbon::now();
            $verification->save();

            Mail::to($email)->send(new SendEmailCode($data));
            return ['success' => true, 'message' => 'Email sent successfully', 'email' => $email];
        } catch (\Exception $e) {
            // Log full error details for debugging
            \Log::error('Email sending failed', [
                'email' => $email,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'from_address' => config('mail.from.address'),
                'mail_username' => env('MAIL_USERNAME'),
            ]);
            
            return [
                'success' => false, 
                'message' => 'Failed to send email.',
                'error_details' => $e->getMessage()
            ];
        }
    }

    public function verifyEmailCode($email, $code)
    {
        // Find user by email
        $user = User::where('email', $email)->first();
        
        if (!$user) {
            return [
                'success' => false,
                'message' => 'User not found with the provided email',
            ];
        }

        // Find verification record
        $verification = UserVerification::where('user_id', $user->id)
            ->where('type', 'email')
            ->first();
        
        if (!$verification) {
            return [
                'success' => false, 
                'message' => 'No verification code found for this email',
            ];
        }

        // Check if code has expired
        if ($verification->code_expires_at < Carbon::now()) {
            $verification->status = 'expired';
            $verification->save();
            
            return [
                'success' => false, 
                'message' => 'Code expired',
            ];
        }

        $hashCode = hash('sha256', $code);

        // Check if OTP is correct
        if ($verification->verification_code !== (string) $hashCode) {
            // Increment attempts
            $verification->attempts = ($verification->attempts ?? 0) + 1;
            
            // Check if attempts exceeded
            if ($verification->attempts >= 3) {
                $verification->status = 'failed';
                $verification->save();
                
                return [
                    'success' => false,
                    'message' => 'Maximum attempts exceeded. Please request a new verification code.',
                ];
            }
            
            $verification->save();
            
            return [
                'success' => false, 
                'message' => 'Invalid verification code. Attempts remaining: ' . (3 - $verification->attempts),
                'attempts_remaining' => 3 - $verification->attempts,
            ];
        }

        // OTP is correct - mark as verified
        $verification->status = 'verified';
        $verification->verified_at = Carbon::now();
        $verification->save();

        return [
            'success' => true, 
            'message' => 'Email verified successfully',
            'email' => $email
        ];
    }

    public function sendPhoneCode($phoneNumber)
    {
        try {
            // Find user by phone number
            $user = User::where('phone_number', $phoneNumber)->first();
            
            if (!$user) {
                return [
                    'success' => false,
                    'message' => 'User not found with the provided phone number',
                ];
            }

            $existingVerification = UserVerification::where('user_id', $user->id)
                ->where('type', 'phone')
                ->orderBy('updated_at', 'desc')
                ->first();

            // Store the original updated_at for rate limiting (before we modify it)
            $originalUpdatedAt = $existingVerification ? $existingVerification->updated_at : null;

            if ($existingVerification) {
                // Check if there's a pending verification
                if ($existingVerification->status === 'pending') {
                    // Check if code has expired
                    if ($existingVerification->code_expires_at < Carbon::now()) {
                        $existingVerification->status = 'expired';
                        // Don't update updated_at here - keep original for rate limiting
                        $existingVerification->save();
                    } else {
                        // Code is still valid, don't allow sending a new one
                        return [
                            'success' => false,
                            'message' => 'Phone verification code already sent',
                            'code_expires_at' => Carbon::parse($existingVerification->code_expires_at)->toIso8601String(),
                        ];
                    }
                }
                
                // If attempts is 2, mark as failed
                if ($existingVerification->attempts >= 2) {
                    $existingVerification->status = 'failed';
                    // Don't update updated_at here - keep original for rate limiting
                    $existingVerification->save();
                }
            }

            $code = rand(100000, 999999);

            // Calculate expiration time (5 minutes from now)
            $expiresAt = Carbon::now()->addMinutes(5);

            // Create or update user verification record
            $verification = UserVerification::firstOrNew([
                'user_id' => $user->id,
                'type' => 'phone',
            ]);

            // Set ID only if it's a new record
            if (!$verification->exists) {
                $verification->id = Str::uuid()->toString();
            }

            $hashCode = hash('sha256', $code);

            // Update verification details
            $verification->value = $phoneNumber;
            $verification->verification_code = (string) $hashCode;
            $verification->code_expires_at = $expiresAt;
            $verification->status = 'pending';
            $verification->attempts = 0;
            $verification->created_at = Carbon::now();
            $verification->updated_at = Carbon::now();
            $verification->save();

            // TODO: Send SMS here when SMS functionality is implemented
            // For now, just save to database without sending SMS
            
            return [
                'success' => true, 
                'message' => 'Phone verification code generated successfully (SMS not sent yet)', 
                'phone_number' => $phoneNumber,
                'code' => $code // TODO: Send SMS here when SMS functionality is implemented
            ];
        } catch (\Exception $e) {
            // Log full error details for debugging
            \Log::error('Phone verification code generation failed', [
                'phone_number' => $phoneNumber,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return [
                'success' => false, 
                'message' => 'Failed to generate phone verification code.',
                'error_details' => $e->getMessage()
            ];
        }
    }

    public function verifyPhoneCode($phoneNumber, $code)
    {
        // Find user by phone number
        $user = User::where('phone_number', $phoneNumber)->first();
        
        if (!$user) {
            return [
                'success' => false,
                'message' => 'User not found with the provided phone number',
            ];
        }

        // Find verification record
        $verification = UserVerification::where('user_id', $user->id)
            ->where('type', 'phone')
            ->first();
        
        if (!$verification) {
            return [
                'success' => false, 
                'message' => 'No verification code found for this phone number',
            ];
        }

        // Check if code has expired
        if ($verification->code_expires_at < Carbon::now()) {
            $verification->status = 'expired';
            $verification->save();
            
            return [
                'success' => false, 
                'message' => 'Code expired',
            ];
        }

        $hashCode = hash('sha256', $code);

        // Check if OTP is correct
        if ($verification->verification_code !== (string) $hashCode) {
            // Increment attempts
            $verification->attempts = ($verification->attempts ?? 0) + 1;
            
            // Check if attempts exceeded
            if ($verification->attempts >= 3) {
                $verification->status = 'failed';
                $verification->save();
                
                return [
                    'success' => false,
                    'message' => 'Maximum attempts exceeded. Please request a new verification code.',
                ];
            }
            
            $verification->save();
            
            return [
                'success' => false, 
                'message' => 'Invalid verification code. Attempts remaining: ' . (3 - $verification->attempts),
                'attempts_remaining' => 3 - $verification->attempts,
            ];
        }

        // OTP is correct - mark as verified
        $verification->status = 'verified';
        $verification->verified_at = Carbon::now();
        $verification->save();

        return [
            'success' => true, 
            'message' => 'Phone number verified successfully',
            'phone_number' => $phoneNumber
        ];
    }
}