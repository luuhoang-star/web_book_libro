<?php

namespace App\Http\Controllers;

use App\Models\User;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    /**
     * Lấy danh sách người dùng (lọc theo role nếu có)
     */
    public function index(Request $request): JsonResponse
    {
        $role = $request->query('role');
        $query = User::where('del_flg', 0);

        if ($role) {
            $query->where('role', $role);
        }

        $users = $query->orderBy('id', 'desc')->get();

        return response()->json($users, 200);
    }

    /**
     * Lấy chi tiết thông tin người dùng theo ID
     */
    public function show($id): JsonResponse
    {
        $user = User::where('id', $id)->where('del_flg', 0)->first();
        if (!$user) {
            return response()->json(['message' => 'Người dùng không tồn tại hoặc đã bị ẩn'], 404);
        }
        return response()->json($user, 200);
    }

    /**
     * Tạo tài khoản người dùng mới (Quản trị viên)
     */
    public function store(Request $request): JsonResponse
    {
        $validatedData = $request->validate([
            'username' => 'required|string|max:50|unique:users,username',
            'fullname' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'birth_date' => 'nullable|date',
            'status' => 'required|string|in:active,inactive',
            'role' => 'required|string|in:client,admin,sadmin,s.admin',
        ]);

        try {
            $validatedData['password'] = Hash::make($validatedData['password']);
            $validatedData['del_flg'] = 0;

            if ($request->hasFile('avatar')) {
                $validatedData['avatar'] = $request->file('avatar')->store('uploads/user', 'public');
            }

            $user = User::create($validatedData);

            return response()->json([
                'message' => 'Thêm mới người dùng thành công',
                'user' => $user
            ], 201);
        } catch (Exception $e) {
            Log::error('Lỗi khi tạo user: ' . $e->getMessage());
            return response()->json([
                'message' => 'Lỗi khi tạo người dùng',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Cập nhật tài khoản người dùng (Quản trị viên)
     */
    public function update(Request $request, $id): JsonResponse
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'Người dùng không tồn tại'], 404);
        }

        $validatedData = $request->validate([
            'username' => 'sometimes|string|max:50|unique:users,username,' . $id,
            'fullname' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255|unique:users,email,' . $id,
            'password' => 'nullable|string|min:6',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'birth_date' => 'nullable|date',
            'status' => 'sometimes|string|in:active,inactive',
            'role' => 'sometimes|string|in:client,admin,sadmin,s.admin',
        ]);

        try {
            if (!empty($validatedData['password'])) {
                $validatedData['password'] = Hash::make($validatedData['password']);
            } else {
                unset($validatedData['password']);
            }

            if ($request->hasFile('avatar')) {
                if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                    Storage::disk('public')->delete($user->avatar);
                }
                $validatedData['avatar'] = $request->file('avatar')->store('uploads/user', 'public');
            }

            if (isset($validatedData['status']) && $validatedData['status'] === 'active') {
                $user->failed_attempts = 0;
            }

            $user->update($validatedData);

            return response()->json([
                'message' => 'Cập nhật người dùng thành công',
                'user' => $user->fresh()
            ], 200);
        } catch (Exception $e) {
            Log::error('Lỗi khi sửa user: ' . $e->getMessage());
            return response()->json([
                'message' => 'Lỗi khi cập nhật người dùng',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Người dùng tự cập nhật thông tin cơ bản của chính mình (Chặn thay đổi role/status)
     */
    public function updateMe(Request $request): JsonResponse
    {
        $user = $request->user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Bạn chưa đăng nhập'], 401);
        }

        $validatedData = $request->validate([
            'fullname' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'birth_date' => 'nullable|date',
        ]);

        try {
            // Loại bỏ hoàn toàn role và status nếu client gửi lên
            unset($validatedData['role'], $validatedData['status']);

            $user->update($validatedData);

            return response()->json([
                'message' => 'Cập nhật thông tin cá nhân thành công',
                'user' => $user->fresh()
            ], 200);
        } catch (Exception $e) {
            Log::error('Lỗi khi cập nhật updateMe: ' . $e->getMessage());
            return response()->json([
                'message' => 'Lỗi khi cập nhật thông tin',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Ẩn / Xóa mềm người dùng
     */
    public function destroy($id): JsonResponse
    {
        $user = User::find($id);
        if (!$user) {
            return response()->json(['message' => 'Người dùng không tồn tại'], 404);
        }

        $user->update(['del_flg' => 1]);

        return response()->json(['message' => 'Người dùng đã được chuyển vào danh sách ẩn'], 200);
    }
}
