<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{

    //  Register a new user
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', 'in:farmer,buyer,labourer,machinery_provider'],
        ]);

        $user = User::create([
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'status' => 'pending',
        ]);

        // $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Registration successful.',
            'user' => $user,
            'token' => null,
        ], 201);
    }


    // Login user
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $user = Auth::user();

        if ($user->status === 'pending') {
            return response()->json([
                'message' => 'Your account is pending approval. Please wait for Admin to approve it.',
            ], 403); 
        }

        if ($user->status === 'rejected') {
            return response()->json([
                'message' => 'Your account registration has been rejected by Admin.',
            ], 403); 
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'user' => $user,
            'token' => $token,
        ]);
    }


    // Get authenticated user
    public function user(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }


    // Logout user
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logout successful.',
        ]);
    }


    // forgotPassword
    public function forgotPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user) {
            return response()->json([
                'message' => 'No account found with this email address.',
            ], 404);
        }

        // Delete any previous OTP for this email
        PasswordResetOtp::where('email', $user->email)->delete();

        // Generate 6-digit OTP
        $otp = (string) random_int(100000, 999999);

        // Store hashed OTP
        PasswordResetOtp::create([
            'email' => $user->email,
            'otp' => Hash::make($otp),
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
        ]);

        // Send OTP email
        Mail::to($user->email)->send(
            new PasswordResetOtpMail($otp)
        );

        return response()->json([
            'message' => 'OTP has been sent to your email address.',
        ]);
    }



    // verifyOtp
    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ]);

        $otpRecord = PasswordResetOtp::where(
            'email',
            $validated['email']
        )->latest()->first();

        if (!$otpRecord) {
            return response()->json([
                'message' => 'OTP not found. Please request a new OTP.',
            ], 404);
        }

        if ($otpRecord->verified_at) {
            return response()->json([
                'message' => 'OTP has already been verified.',
            ], 400);
        }

        if ($otpRecord->expires_at->isPast()) {
            return response()->json([
                'message' => 'OTP has expired. Please request a new OTP.',
            ], 400);
        }

        if ($otpRecord->attempts >= 5) {
            return response()->json([
                'message' => 'Too many incorrect attempts. Please request a new OTP.',
            ], 429);
        }

        if (!Hash::check($validated['otp'], $otpRecord->otp)) {
            $otpRecord->increment('attempts');

            return response()->json([
                'message' => 'Invalid OTP.',
            ], 422);
        }

        // Generate secure reset token
        $resetToken = bin2hex(random_bytes(32));

        $otpRecord->update([
            'verified_at' => now(),
            'reset_token' => Hash::make($resetToken),
            'reset_token_expires_at' => now()->addMinutes(10),
        ]);

        return response()->json([
            'message' => 'OTP verified successfully.',
            'reset_token' => $resetToken,
        ]);
    }



    // resetPassword
    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'reset_token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $otpRecord = PasswordResetOtp::where(
            'email',
            $validated['email']
        )
        ->whereNotNull('verified_at')
        ->latest()
        ->first();

        if (!$otpRecord) {
            return response()->json([
                'message' => 'Password reset session not found.',
            ], 404);
        }

        if (!$otpRecord->reset_token) {
            return response()->json([
                'message' => 'Invalid password reset session.',
            ], 401);
        }

        if (
            !$otpRecord->reset_token_expires_at ||
            $otpRecord->reset_token_expires_at->isPast()
        ) {
            return response()->json([
                'message' => 'Password reset token has expired. Please request a new OTP.',
            ], 401);
        }

        if (!Hash::check($validated['reset_token'], $otpRecord->reset_token)) {
            return response()->json([
                'message' => 'Invalid password reset token.',
            ], 401);
        }

        $user = User::where('email', $validated['email'])->first();

        if (!$user) {
            return response()->json([
                'message' => 'User not found.',
            ], 404);
        }

        $user->update([
            'password' => $validated['password'],
        ]);

        // Revoke all existing Sanctum tokens
        $user->tokens()->delete();

        // Delete used OTP/reset session
        $otpRecord->delete();

        return response()->json([
            'message' => 'Password reset successfully. Please login again.',
        ]);
    }



    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email,' . $user->id,
            ],
            'phone' => [
                'required',
                'string',
                'max:20',
                'unique:users,phone,' . $user->id,
            ],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,jpg,webp,jfif', 'max:2048'],
        ]);

        // Agar nayi image upload hui hai
        if ($request->hasFile('image')) {
            // Purani image delete karein agar mojood ho
            if ($user->image && \Storage::disk('public')->exists($user->image)) {
                \Storage::disk('public')->delete($user->image);
            }

            // Nayi image save karein
            $path = $request->file('image')->store('users', 'public');
            $validated['image'] = $path;
        }

        $user->update($validated);
        $user->refresh();

        // Image URL ko response mein include karein
        $user->image_url = $user->image ? asset('storage/' . $user->image) : null;


        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $user->fresh(),
        ]);
    }



    public function verifyPassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        return response()->json([
            'message' => 'Password verified successfully.',
        ]);
    }





    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'message' => 'Current password is incorrect.',
            ], 422);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'message' => 'Password updated successfully.',
        ]);
    }




        public function getAllUsers(Request $request): JsonResponse
    {
        $query = User::query();

        // 1. Role Filter
        if ($request->filled('role') && $request->role !== 'All') {
            $roleMap = [
                'Farmer' => 'farmer',
                'Buyer' => 'buyer',
                'Labour' => 'labourer',
                'Machinery' => 'machinery_provider',
            ];
            $dbRole = $roleMap[$request->role] ?? strtolower($request->role);
            $query->where('role', $dbRole);
        }

        // 2. Search Filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('first_name', 'LIKE', "{$search}%")
                ->orWhere('last_name', 'LIKE', "{$search}%")
                ->orWhere('email', 'LIKE', "{$search}%");
            });
        }

        // 3. Approval Status Filter (pending, approved, rejected)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // 4. Availability Filter (Active / Suspended)
        if ($request->filled('availability')) {
            if ($request->availability === 'active') {
                $query->where('is_active', true);
            } else if ($request->availability === 'suspended') {
                $query->where('is_active', false);
            }
        }

        $perPage = min((int) $request->get('per_page', 5), 50);
        
        $users = $query->select(
            'id', 'first_name', 'last_name', 'email', 'phone', 
            'role', 'image', 'is_active', 'status', 'created_at'
        )->latest('id')->paginate($perPage); 

        $users->getCollection()->transform(function ($user) {
            return [
                'id' => (string) $user->id,
                'name' => trim($user->first_name . ' ' . $user->last_name),
                'email' => $user->email,
                'phone' => $user->phone ?? '-',
                'role' => $user->role,
                'avatar' => $user->image,
                'isActive' => (bool) $user->is_active,
                'status' => $user->status,
                'joinedDate' => $user->created_at->format('d M Y'),
            ];
        });

        // 5. Counts (Status ke hisaab se)
        $statusCounts = \DB::table('users')
            ->select('status', \DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        // 6. Counts (Active / Suspended)
        $activeCounts = \DB::table('users')
            ->select('is_active', \DB::raw('count(*) as total'))
            ->groupBy('is_active')
            ->pluck('total', 'is_active');

        return response()->json([
            'data' => $users->items(),
            'current_page' => $users->currentPage(),
            'last_page' => $users->lastPage(),
            'total' => $users->total(),
            'pending_count' => $statusCounts['pending'] ?? 0,
            'approved_count' => $statusCounts['approved'] ?? 0,
            'rejected_count' => $statusCounts['rejected'] ?? 0,
            'active_count' => $activeCounts[1] ?? 0,
            'suspended_count' => $activeCounts[0] ?? 0,
        ]);
    }
    


    public function updateUserStatus(Request $request, $id): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'in:pending,approved,rejected']
        ]);

        $user = User::findOrFail($id);
        $user->status = $request->status;
        $user->save();

        return response()->json([
            'message' => 'User status updated successfully.',
            'status' => $user->status
        ]);
    }


    // 2. Toggle Status (Secured with role check)
    public function toggleUserStatus($id): JsonResponse
    {
        $user = User::findOrFail($id);

        // Security: Admin khud ko suspend nahi kar sakta
        if (auth()->id() == $user->id) {
            return response()->json(['message' => 'You cannot change your own status.'], 403);
        }

        // Security: Doosre admins ko suspend nahi kiya ja sakta
        if ($user->role === 'admin') {
            return response()->json(['message' => 'You cannot suspend another admin.'], 403);
        }

        $user->is_active = !$user->is_active;
        $user->save();

        return response()->json([
            'message' => 'User status updated successfully.',
            'isActive' => (bool) $user->is_active
        ]);
    }

    // 3. Delete User (Secured with role check)
    public function deleteUser($id): JsonResponse
    {
        $user = User::findOrFail($id);
        
        // Security: Admin khud ko delete nahi kar sakta
        if (auth()->id() == $user->id) {
            return response()->json(['message' => 'You cannot delete your own account.'], 403);
        }

        // Security: Doosre admins ko delete nahi kiya ja sakta
        if ($user->role === 'admin') {
            return response()->json(['message' => 'You cannot delete another admin.'], 403);
        }

        $user->delete();

        return response()->json(['message' => 'User deleted successfully.']);
    }




    // AuthController.php mein add karein

    public function getDashboardStats(): JsonResponse
    {
        // Efficient single query to get all counts at once
        $counts = \DB::table('users')
            ->select('role', \DB::raw('count(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        // Machinery tables ka count (Agar aapke paas machinery ki table hai toh)
        // Filhal maine users table se machinery_provider count liya hai.
        // Agar aapke paas alag machinery table hai, toh usko change kar lein.
        $machineryCount = $counts['machinery_provider'] ?? 0;

        return response()->json([
            'farmers' => $counts['farmer'] ?? 0,
            'buyers' => $counts['buyer'] ?? 0,
            'labours' => $counts['labourer'] ?? 0,
            'machinery' => $machineryCount,
        ]);
    }

}
