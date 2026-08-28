<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * Đăng ký tài khoản khách hàng mới
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required|string|max:50|unique:users,username',
            'fullname' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:6|same:confirm_password',
            'confirm_password' => 'required|string|min:6'
        ], [
            'username.unique' => 'Tên đăng nhập đã được sử dụng',
            'email.unique' => 'Email đã được sử dụng',
            'password.same' => 'Mật khẩu xác nhận không khớp',
            'password.min' => 'Mật khẩu phải có ít nhất 6 ký tự',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }

        $user = User::create([
            'username' => $request->username,
            'fullname' => $request->fullname,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'client',
            'status' => 'active',
            'del_flg' => 0,
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng ký tài khoản thành công!',
            'user' => $user,
            'token' => $token
        ], 201);
    }

    /**
     * Thông báo yêu cầu đăng nhập
     */
    public function login_(): JsonResponse
    {
        return response()->json(['message' => 'Xin vui lòng đăng nhập để tiếp tục'], 401);
    }

    /**
     * Đăng nhập người dùng (Client hoặc Quản trị viên)
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:6',
            'loginType' => 'required|in:client,admin,sadmin',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->where('del_flg', 0)->first();

        // Kiểm tra sai thông tin đăng nhập
        if (!$user || !Hash::check($request->password, $user->password)) {
            if ($user) {
                $user->increment('failed_attempts');

                // Khóa tài khoản nếu nhập sai quá 5 lần
                if ($user->failed_attempts >= 5) {
                    $user->status = 'inactive';
                    $user->save();

                    DB::table('logs')->insert([
                        'message' => "Tài khoản {$user->email} bị khóa do nhập sai mật khẩu quá 5 lần",
                        'created_at' => now(),
                    ]);

                    return response()->json([
                        'message' => 'Tài khoản của bạn đã bị khóa do nhập sai quá 5 lần. Vui lòng liên hệ quản trị viên.',
                        'status' => 'inactive',
                        'failed_attempts' => $user->failed_attempts
                    ], 403);
                }
            }

            return response()->json([
                'message' => 'Email hoặc mật khẩu không chính xác',
            ], 401);
        }

        // Kiểm tra trạng thái tài khoản
        if ($user->status === 'inactive') {
            return response()->json([
                'message' => 'Tài khoản của bạn đã bị vô hiệu hóa hoặc bị khóa.',
                'status' => 'inactive'
            ], 403);
        }

        $isAdminRole = in_array($user->role, ['s.admin', 'sadmin', 'admin']);
        $isClientRole = ($user->role === 'client');

        // Nếu cố tình đăng nhập quản trị nhưng vai trò là client
        if (in_array($request->loginType, ['admin', 'sadmin']) && $isClientRole) {
            return response()->json([
                'message' => 'Tài khoản của bạn không có quyền truy cập vào trang quản trị',
            ], 403);
        }

        // Đăng nhập thành công, reset số lần nhập sai
        $user->failed_attempts = 0;
        $user->save();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Đăng nhập thành công',
            'user' => $user,
            'role' => $user->role,
            'token' => $token
        ], 200);
    }

    /**
     * Lấy thông tin cá nhân của người dùng hiện tại
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user() ?? auth('sanctum')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        return response()->json([
            'message' => 'Lấy thông tin thành công',
            'user' => $user
        ], 200);
    }

    /**
     * Cập nhật thông tin hồ sơ cá nhân
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user() ?? auth('sanctum')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'username' => 'nullable|string|max:50|unique:users,username,' . $user->id,
            'fullname' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:255|unique:users,email,' . $user->id,
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'phone' => 'nullable|string|min:10|max:15',
            'address' => 'nullable|string|max:500',
            'birth_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }

        $data = [];
        if ($request->filled('username')) $data['username'] = $request->username;
        if ($request->filled('fullname')) $data['fullname'] = $request->fullname;
        if ($request->filled('email')) $data['email'] = $request->email;
        if ($request->filled('phone')) $data['phone'] = $request->phone;
        if ($request->filled('address')) $data['address'] = $request->address;
        if ($request->filled('birth_date')) $data['birth_date'] = $request->birth_date;

        if ($request->hasFile('avatar')) {
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return response()->json([
            'message' => 'Cập nhật thông tin thành công',
            'user' => $user->fresh()
        ], 200);
    }

    /**
     * Đổi mật khẩu tài khoản
     */
    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user() ?? auth('sanctum')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $validator = Validator::make($request->all(), [
            'old_password' => 'required|string|min:6',
            'new_password' => 'required|string|min:6|same:confirm_new_password',
            'confirm_new_password' => 'required|string|min:6'
        ], [
            'new_password.same' => 'Mật khẩu mới và xác nhận mật khẩu không khớp',
            'new_password.min' => 'Mật khẩu mới phải có ít nhất 6 ký tự',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }

        if (!Hash::check($request->old_password, $user->password)) {
            return response()->json(['message' => 'Mật khẩu hiện tại không chính xác'], 400);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['message' => 'Đổi mật khẩu thành công!'], 200);
    }

    /**
     * Gửi liên kết đặt lại mật khẩu qua email
     */
    public function sendResetLink(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
        ], [
            'email.exists' => 'Email này không tồn tại trong hệ thống',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $response = Password::sendResetLink($request->only('email'));

        switch ($response) {
            case Password::RESET_LINK_SENT:
                return response()->json(['status' => 'success', 'message' => 'Đã gửi liên kết đặt lại mật khẩu vào email của bạn.']);
            case Password::INVALID_USER:
                return response()->json(['status' => 'error', 'message' => 'Email không tồn tại trong hệ thống.'], 404);
            default:
                return response()->json(['status' => 'error', 'message' => 'Không thể gửi liên kết đặt lại mật khẩu. Vui lòng thử lại sau.'], 500);
        }
    }

    /**
     * Đăng xuất và thu hồi Access Token
     */
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user() ?? auth('sanctum')->user();
        if ($user) {
            $user->currentAccessToken()->delete();
            return response()->json(['message' => 'Đăng xuất thành công'], 200);
        }
        return response()->json(['message' => 'Bạn chưa đăng nhập'], 401);
    }
}
