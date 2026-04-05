<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * Check user credentials
     *
     * @param string $email
     * @param string $password
     * @return User|null Returns User on success, null on failure
     */
    public function checkCredentials(string $email, string $password): ?User
    {
        // Find user by email
        $user = User::where('email', $email)->first();
        

        // If user doesn't exist
        if (!$user) {
            return null;
        }

        // Check if password matches
        $passhash = $user->passhash;
        
        // Check if it's a Bcrypt hash (starts with $2y$ or $2a$ or $2b$)
        $isBcrypt = preg_match('/^\$2[ayb]\$/', $passhash);
        
        $passwordMatches = false;
        
        if ($isBcrypt) {
            // Use Laravel's Hash::check for Bcrypt
            try {
                $passwordMatches = Hash::check($password, $passhash);
            } catch (\RuntimeException $e) {
                // If Hash::check fails due to algorithm mismatch, try other methods
                $passwordMatches = false;
            }
        }
        
        // If not Bcrypt or Bcrypt check failed, try other hash formats
        if (!$passwordMatches) {
            // Try common hash formats: SHA256, MD5, SHA1, or plain text
            $passwordMatches = (
                $passhash === hash('sha256', $password) ||
                $passhash === md5($password) ||
                $passhash === hash('sha1', $password) ||
                $passhash === $password
            );
        }
        
        if (!$passwordMatches) {
            return null;
        }

        return $user;
    }

    /**
     * Register a new user
     *
     * @param array $userData
     * @return array
     */
    public function register(array $userData): array
    {
        // Check if user already exists
        $existingUser = User::where('email', $userData['email'])->first();
        
        if ($existingUser) {
            return [
                'success' => false,
                'message' => 'Email already registered',
            ];
        }

        // Hash the password using Bcrypt
        $passhash = Hash::make($userData['password']);

        // Prepare user data for creation
        $data = [
            'email' => $userData['email'],
            'passhash' => $passhash,
            'last_name' => $userData['last_name'],
            'first_name' => $userData['first_name'],
            'sex' => $userData['sex'] ?? 'prefer_not_to_say',
            'phone_number' => $userData['phone_number'] ?? null,
            'address' => $userData['address'] ?? null,
            'bday' => $userData['bday'] ?? null,
            'role' => $userData['role'] ?? 'student',
            'organization_id' => $userData['organization_id'] ?? null,
        ];

        // Create new user
        try {
            $user = User::create($data);

            return [
                'success' => true,
                'message' => 'User registered successfully',
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                    'role' => $user->role,
                ],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to register user: ' . $e->getMessage(),
            ];
        }
    }
}

