<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\PhoneVerificationToken;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Handle user login/credential check
     * Supports both web (cookies) and mobile (Bearer tokens) authentication
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        try {
            // Validate the request
            $request->validate([
                'email' => 'required|email',
                'password' => 'required|string',
                'device_name' => 'nullable|string|max:255',
            ]);

            // Get credentials from request
            $email = $request->input('email');
            $password = $request->input('password');
            $deviceName = $request->input('device_name');
            

            // Check credentials using the service
            $user = $this->userService->checkCredentials($email, $password);

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid credentials',
                ], 401);
            }

            // Log successful login to audit log
            $this->logAuditAction($request, $user->id, 'LOGIN', [
                'device_name' => $deviceName,
                'auth_method' => $deviceName ? 'token' : 'session',
            ]);

            // Determine authentication method based on device_name presence
            // If device_name is provided, use token authentication (mobile)
            // Otherwise, use session authentication (web)
            if ($deviceName) {
                // Mobile: Create and return Bearer token
                $token = $user->createToken($deviceName)->plainTextToken;
                
                return response()->json([
                    'success' => true,
                    'message' => 'Login successful',
                    'token' => $token,
                    'token_type' => 'Bearer',
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'role' => $user->role,
                        'sex' => $user->sex,
                        'phone_number' => $user->phone_number,
                        'address' => $user->address,
                        'bday' => $user->bday,
                    ],
                ], 200);
            } else {
                // Web: Use Sanctum's session-based authentication
                // Login the user using the web guard
                auth('web')->login($user);
                $request->session()->regenerate();

                // Return response with HttpOnly cookie (handled by Sanctum middleware)
                return response()->json([
                    'success' => true,
                    'message' => 'Login successful',
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'role' => $user->role,
                        'sex' => $user->sex,
                        'phone_number' => $user->phone_number,
                        'address' => $user->address,
                        'bday' => $user->bday,
                    ],
                ], 200);
            }

        } catch (ValidationException $e) {
            // Handle validation errors
            Log::error('Login validation error', ['errors' => $e->errors()]);
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Throwable $e) {
            // Handle all other errors
            Log::error('Login error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            $errorResponse = [
                'success' => false,
                'error' => $e->getMessage() ?: 'An unexpected error occurred',
                'message' => $e->getMessage() ?: 'An unexpected error occurred',
            ];

            // Always include file and line for debugging
            $errorResponse['file'] = $e->getFile();
            $errorResponse['line'] = $e->getLine();
            $errorResponse['class'] = get_class($e);

            // Include stack trace if in debug mode
            if (config('app.debug')) {
                $errorResponse['trace'] = $e->getTraceAsString();
            }

            return response()->json($errorResponse, 500);
        }
    }

    /**
     * Handle user registration
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'email' => 'required|email|max:255',
                'password' => 'required|string|min:6',
                'last_name' => 'required|string|max:255',
                'first_name' => 'required|string|max:255',
                'sex' => 'nullable|string|in:male,female,prefer_not_to_say',
                'phone_number' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:500',
                'bday' => 'nullable|date',
                'role' => 'nullable|string|in:student,admin,responder',
                'organization_id' => 'nullable|uuid',
            ]);

            // Register user using the service
            $result = $this->userService->register($validated);

            // Return appropriate response
            if ($result['success']) {
                // Log successful registration to audit log
                $userId = $result['user']['id'] ?? null;
                if ($userId) {
                    $this->logAuditAction($request, $userId, 'REGISTER', [
                        'email' => $validated['email'],
                        'role' => $validated['role'] ?? 'student',
                    ]);
                }
                
                return response()->json($result, 201);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 400);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Handle validation errors
            Log::error('Registration validation error', ['errors' => $e->errors()]);
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Throwable $e) {
            // Handle all other errors
            Log::error('Registration error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            $errorResponse = [
                'success' => false,
                'error' => $e->getMessage() ?: 'An unexpected error occurred',
            ];

            // Include file and line for debugging
            $errorResponse['file'] = $e->getFile();
            $errorResponse['line'] = $e->getLine();

            // Include stack trace if in debug mode
            if (config('app.debug')) {
                $errorResponse['trace'] = $e->getTraceAsString();
                $errorResponse['class'] = get_class($e);
            }

            return response()->json($errorResponse, 500);
        }
    }

    /**
     * Handle user logout
     * Supports both web (session) and mobile (Bearer token) authentication
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function logout(Request $request)
    {
        try {
            // Get the authenticated user before logging out
            $user = $request->user();

            if ($user) {
                // Determine authentication method
                $isTokenAuth = $request->bearerToken() !== null;
                
                // Log logout action to audit log before destroying session/token
                $this->logAuditAction($request, $user->id, 'LOGOUT', [
                    'auth_method' => $isTokenAuth ? 'token' : 'session',
                ]);

                if ($isTokenAuth) {
                    // Mobile: Revoke the current access token
                    $request->user()->currentAccessToken()->delete();
                } else {
                    // Web: Logout and invalidate session
                    auth('web')->logout();
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Logout successful',
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'No active session or token to logout',
                ], 401);
            }
        } catch (\Throwable $e) {
            Log::error('Logout error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            $errorResponse = [
                'success' => false,
                'error' => $e->getMessage() ?: 'An unexpected error occurred',
                'message' => $e->getMessage() ?: 'An unexpected error occurred',
            ];

            // Always include file and line for debugging
            $errorResponse['file'] = $e->getFile();
            $errorResponse['line'] = $e->getLine();
            $errorResponse['class'] = get_class($e);

            // Include stack trace if in debug mode
            if (config('app.debug')) {
                $errorResponse['trace'] = $e->getTraceAsString();
            }

            return response()->json($errorResponse, 500);
        }
    }

    /**
     * Check if user session/token is valid
     * Supports both web (session) and mobile (Bearer token) authentication
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkSession(Request $request)
    {
        try {
            // Check if user is authenticated via Sanctum (supports both session and token)
            $user = $request->user();

            if ($user) {
                // Return only safe user data (no sensitive information)
                return response()->json([
                    'success' => true,
                    'authenticated' => true,
                    'message' => 'Session/token valid',
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                        'first_name' => $user->first_name,
                        'last_name' => $user->last_name,
                        'role' => $user->role,
                        'sex' => $user->sex,
                        'phone_number' => $user->phone_number,
                        'address' => $user->address,
                        'bday' => $user->bday,
                    ],
                ], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'authenticated' => false,
                    'message' => 'No active session or invalid token',
                ], 401);
            }
        } catch (\Throwable $e) {
            Log::error('Check session error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            $errorResponse = [
                'success' => false,
                'authenticated' => false,
                'error' => $e->getMessage() ?: 'An unexpected error occurred',
                'message' => $e->getMessage() ?: 'An unexpected error occurred',
            ];

            // Always include file and line for debugging
            $errorResponse['file'] = $e->getFile();
            $errorResponse['line'] = $e->getLine();
            $errorResponse['class'] = get_class($e);

            // Include stack trace if in debug mode
            if (config('app.debug')) {
                $errorResponse['trace'] = $e->getTraceAsString();
            }

            return response()->json($errorResponse, 500);
        }
    }

    /**
     * Log an action to the audit log table
     *
     * @param Request $request
     * @param string $actorId The user ID who performed the action
     * @param string $action The action performed (e.g., 'LOGIN', 'REGISTER')
     * @param array $metadata Additional metadata to store
     * @param string|null $reportId The report ID if applicable (null for non-report actions)
     * @return void
     */
    protected function logAuditAction(Request $request, string $actorId, string $action, array $metadata = [], ?string $reportId = null): void
    {
        try {
            // Get IP address from request
            $ipAddress = $request->ip();

            // For login/register actions, report_id is null since they're not report-related
            AuditLog::create([
                'report_id' => $reportId, // null for non-report actions like LOGIN/REGISTER
                'actor_id' => $actorId,
                'action' => $action,
                'metadata' => $metadata,
                'ip_address' => $ipAddress,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // Log the error but don't fail the request
            Log::error('Failed to create audit log', [
                'message' => $e->getMessage(),
                'action' => $action,
                'actor_id' => $actorId,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }
    }

    /**
     * Request phone number verification
     * Generates a verification token and saves it to the database
     * Note: SMS sending is not implemented yet, only token generation and storage
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function requestPhoneVerification(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'phone_number' => 'required|string|max:20',
            ]);

            $phoneNumber = $validated['phone_number'];
            $user = $request->user();

            // Check if user is authenticated
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required',
                ], 401);
            }

            // Check if phone number belongs to the authenticated user
            if ($user->phone_number !== $phoneNumber) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phone number does not match your account',
                ], 403);
            }

            // Check if phone is already verified
            if ($user->phone_verified_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phone number is already verified',
                ], 400);
            }

            // Generate a 6-digit verification code
            $token = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Delete any existing verification token for this phone number
            PhoneVerificationToken::where('phone_number', $phoneNumber)->delete();

            // Create new verification token
            PhoneVerificationToken::create([
                'phone_number' => $phoneNumber,
                'token' => Hash::make($token),
                'user_id' => $user->id,
                'created_at' => now(),
            ]);

            // Log the verification request
            $this->logAuditAction($request, $user->id, 'PHONE_VERIFICATION_REQUESTED', [
                'phone_number' => $phoneNumber,
            ]);

            // Note: SMS sending is not implemented yet
            // In the future, send SMS with the token here
            // For now, we just save the token to the database

            return response()->json([
                'success' => true,
                'message' => 'Verification code generated and saved. SMS sending not yet implemented.',
                // In development, you might want to return the token for testing
                // Remove this in production
                'token' => config('app.debug') ? $token : null,
            ], 200);

        } catch (ValidationException $e) {
            Log::error('Phone verification request validation error', ['errors' => $e->errors()]);
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Phone verification request error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage() ?: 'An unexpected error occurred',
                'message' => $e->getMessage() ?: 'An unexpected error occurred',
            ], 500);
        }
    }

    /**
     * Verify phone number with verification token
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function verifyPhoneNumber(Request $request)
    {
        try {
            // Validate the request
            $validated = $request->validate([
                'phone_number' => 'required|string|max:20',
                'token' => 'required|string|size:6',
            ]);

            $phoneNumber = $validated['phone_number'];
            $token = $validated['token'];
            $user = $request->user();

            // Check if user is authenticated
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Authentication required',
                ], 401);
            }

            // Check if phone number belongs to the authenticated user
            if ($user->phone_number !== $phoneNumber) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phone number does not match your account',
                ], 403);
            }

            // Check if phone is already verified
            if ($user->phone_verified_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phone number is already verified',
                ], 400);
            }

            // Find the verification token
            $verificationToken = PhoneVerificationToken::where('phone_number', $phoneNumber)
                ->where('user_id', $user->id)
                ->first();

            if (!$verificationToken) {
                return response()->json([
                    'success' => false,
                    'message' => 'Verification token not found. Please request a new verification code.',
                ], 404);
            }

            // Check if token is expired (15 minutes)
            $expiresAt = $verificationToken->created_at->addMinutes(15);
            if (now()->isAfter($expiresAt)) {
                // Delete expired token
                $verificationToken->delete();
                return response()->json([
                    'success' => false,
                    'message' => 'Verification token has expired. Please request a new verification code.',
                ], 400);
            }

            // Verify the token
            if (!Hash::check($token, $verificationToken->token)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid verification code',
                ], 400);
            }

            // Mark phone as verified
            $user->phone_verified_at = now();
            $user->save();

            // Delete the verification token
            $verificationToken->delete();

            // Log the verification
            $this->logAuditAction($request, $user->id, 'PHONE_VERIFIED', [
                'phone_number' => $phoneNumber,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Phone number verified successfully',
                'user' => [
                    'id' => $user->id,
                    'phone_number' => $user->phone_number,
                    'phone_verified_at' => $user->phone_verified_at,
                ],
            ], 200);

        } catch (ValidationException $e) {
            Log::error('Phone verification validation error', ['errors' => $e->errors()]);
            return response()->json([
                'success' => false,
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Phone verification error', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'error' => $e->getMessage() ?: 'An unexpected error occurred',
                'message' => $e->getMessage() ?: 'An unexpected error occurred',
            ], 500);
        }
    }
}

