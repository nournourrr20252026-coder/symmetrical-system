<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Models\SignupSession;
use App\Models\VerificationCode;
use App\Models\User;
use App\Http\Requests\CheckEmailRequest;
use App\Http\Requests\VerifyCodeRequest;
use App\Http\Requests\SetPasswordRequest;
use Carbon\Carbon;

class SignupController extends Controller
{
    /**
     * Check email and create signup session
     * POST /signup/check
     */
    public function checkEmail(CheckEmailRequest $request)
    {
        // Create new signup session
        $session = SignupSession::create([
            'email' => $request->email,
            'step' => 'email_check',
            'expires_at' => Carbon::now()->addMinutes(30)
        ]);

        // Generate verification code
        $verificationCode = VerificationCode::create([
            'session_id' => $session->session_id,
            'code' => VerificationCode::generateCode(),
            'expires_at' => Carbon::now()->addMinutes(10)
        ]);

        // In real application, send email with verification code
        // For demo purposes, we'll return the code in response
        return response()->json([
            'success' => true,
            'session' => $session->session_id,
            'message' => 'Verification code sent to email',
            'debug_code' => $verificationCode->code // Remove this in production
        ]);
    }

    /**
     * Verify code and update session
     * POST /signup/verify
     */
    public function verifyCode(VerifyCodeRequest $request)
    {
        // Find session
        $session = SignupSession::where('session_id', $request->session)->first();
        
        if (!$session || $session->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired session'
            ], 400);
        }

        // Find verification code
        $verificationCode = VerificationCode::where('session_id', $request->session)
            ->where('code', $request->code)
            ->first();

        if (!$verificationCode || !$verificationCode->isValid()) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired verification code'
            ], 400);
        }

        // Mark code as used
        $verificationCode->markAsUsed();

        // Update session step and generate new session ID
        $session->step = 'code_verify';
        $newSessionId = $session->generateNewSessionId();

        return response()->json([
            'success' => true,
            'session' => $newSessionId,
            'message' => 'Code verified successfully'
        ]);
    }

    /**
     * Set password and complete signup
     * POST /signup/password
     */
    public function setPassword(SetPasswordRequest $request)
    {
        // Find session
        $session = SignupSession::where('session_id', $request->session)->first();
        
        if (!$session || $session->isExpired() || $session->step !== 'code_verify') {
            return response()->json([
                'success' => false,
                'message' => 'Invalid session or incorrect step'
            ], 400);
        }

        // Create user
        $user = User::create([
            'name' => explode('@', $session->email)[0], // Use email prefix as name
            'email' => $session->email,
            'password' => Hash::make($request->password),
            'email_verified_at' => Carbon::now()
        ]);

        // Generate API token (using Sanctum)
        $token = $user->createToken('signup-token')->plainTextToken;

        // Update session step
        $session->step = 'password_set';
        $session->save();

        // Clean up - delete session and verification codes
        $session->verificationCodes()->delete();
        $session->delete();

        return response()->json([
            'success' => true,
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email
            ],
            'message' => 'User created successfully'
        ]);
    }
}
