<?php

namespace App\Http\Controllers;

use App\Models\BranchUser;
use App\Support\BranchBranding;
use App\Support\PortalSchemaManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login', [
            'branding' => BranchBranding::get(),
        ]);
    }

    public function login(Request $request)
    {
        PortalSchemaManager::ensureReadyOnce();

        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $loginInput = trim($validated['username']);
        $user = BranchUser::where('Usr', $loginInput)
            ->orWhereRaw('LOWER(Email) = ?', [strtolower($loginInput)])
            ->first();

        if (!$user) {
            return back()->withErrors(['username' => 'Invalid username or password.'])->withInput();
        }

        if (!$user->is_active || $user->trashed()) {
            return back()->withErrors(['username' => 'This account has been deactivated. Please contact Management.'])->withInput();
        }

        $passwordOk = false;
        if (!empty($user->password_hash) && Hash::check($validated['password'], $user->password_hash)) {
            $passwordOk = true;
        } elseif (!empty($user->psw) && hash_equals((string) $user->psw, $validated['password'])) {
            // Legacy POS password match -> auto-upgrade to secure bcrypt hash
            $user->password_hash = Hash::make($validated['password']);
            $user->save();
            $passwordOk = true;
        }

        if (!$passwordOk) {
            return back()->withErrors(['username' => 'Invalid username or password.'])->withInput();
        }

        $user->last_login_at = now();
        $user->save();

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out safely.');
    }

    /**
     * Step 1 Forgot Password: Send 6-digit OTP to user's Email.
     */
    public function requestForgotOtp(Request $request)
    {
        $validated = $request->validate([
            'identifier' => 'required|string|max:120',
        ]);

        $input = trim($validated['identifier']);
        $user = BranchUser::where('is_active', true)
            ->where(function ($q) use ($input) {
                $q->where('Usr', $input)
                    ->orWhereRaw('LOWER(Email) = ?', [strtolower($input)]);
            })
            ->first();

        if (!$user) {
            return response()->json(['error' => 'Active user account not found.'], 404);
        }

        $email = trim((string) $user->Email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'error' => 'This account does not have a valid email address registered. Please contact Management.',
            ], 422);
        }

        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $user->otp_code_hash = Hash::make($plainOtp);
        $user->otp_expires_at = now()->addMinutes(5);
        $user->otp_attempts = 0;
        $user->save();

        $custName = DB::table('cld_cust')->where('ID', $user->CustID)->value('Nama') ?: 'DreamPos Branch';
        $mailSent = false;

        try {
            $body = "Hello {$user->full_name} ({$user->Usr}),\n\n"
                . "Your password reset OTP code for {$custName} Branch Dashboard is: {$plainOtp}\n"
                . "This code is valid for 5 minutes and can only be used once.\n\n"
                . "If you did not request a password reset, please ignore this email.";

            $fromAddr = config('mail.from.address', 'dreampos-mail@dreamposcloud.com');
            Mail::raw($body, function ($msg) use ($email, $fromAddr, $custName) {
                $msg->from($fromAddr, "{$custName} Branch Portal")
                    ->to($email)
                    ->subject("Password Reset OTP - {$custName}");
            });
            $mailSent = true;
        } catch (\Throwable $e) {
            Log::warning("Failed sending Branch OTP to {$email}: " . $e->getMessage());
        }

        $masked = preg_replace('/(^.).*(@.*$)/', '$1***$2', $email);
        $resp = [
            'message'            => "A 6-digit OTP code has been sent to {$masked} (valid for 5 minutes).",
            'email_masked'       => $masked,
            'expires_in_seconds' => 300,
            'smtp_sent'          => $mailSent,
        ];

        if (app()->environment('local')) {
            $resp['dev_otp_preview'] = $plainOtp;
        }

        return response()->json($resp);
    }

    /**
     * Step 2 Forgot Password: Verify OTP & Update Password.
     */
    public function resetPasswordWithOtp(Request $request)
    {
        $validated = $request->validate([
            'identifier'            => 'required|string|max:120',
            'otp'                   => 'required|string|size:6',
            'password'              => 'required|string|min:6|max:100|confirmed',
        ]);

        $input = trim($validated['identifier']);
        $user = BranchUser::where('is_active', true)
            ->where(function ($q) use ($input) {
                $q->where('Usr', $input)
                    ->orWhereRaw('LOWER(Email) = ?', [strtolower($input)]);
            })
            ->first();

        if (!$user || empty($user->otp_code_hash)) {
            return response()->json(['error' => 'No active OTP request found. Please request a new OTP.'], 401);
        }

        if (!$user->otp_expires_at || $user->otp_expires_at->isPast()) {
            $user->otp_code_hash = null;
            $user->save();
            return response()->json(['error' => 'OTP code has expired. Please request a new one.'], 401);
        }

        if ($user->otp_attempts >= 5) {
            $user->otp_code_hash = null;
            $user->save();
            return response()->json(['error' => 'Too many invalid attempts. Please request a new OTP.'], 429);
        }

        if (!Hash::check(trim($validated['otp']), $user->otp_code_hash)) {
            $user->increment('otp_attempts');
            return response()->json([
                'error'              => 'Invalid OTP code.',
                'remaining_attempts' => max(0, 5 - $user->otp_attempts),
            ], 401);
        }

        $user->password_hash = Hash::make($validated['password']);
        $user->otp_code_hash = null;
        $user->otp_expires_at = null;
        $user->otp_attempts = 0;
        $user->save();

        return response()->json([
            'message' => 'Password updated successfully! You can now sign in with your new password.',
        ]);
    }
}
