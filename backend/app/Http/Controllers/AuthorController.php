<?php

namespace App\Http\Controllers;

use App\Models\Author;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthorController extends Controller
{
    /**
     * Lấy danh sách tất cả tác giả chưa bị ẩn
     */
    public function index(): JsonResponse
    {
        $authors = Author::where('del_flg', 0)->orderBy('id', 'desc')->get();
        return response()->json($authors, 200);
    }

    /**
     * Thêm mới tác giả
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:authors,name',
        ], [
            'name.required' => 'Tên tác giả không được để trống',
            'name.unique' => 'Tên tác giả này đã tồn tại',
        ]);

        $author = Author::create([
            'name' => $request->name,
            'del_flg' => 0,
        ]);

        return response()->json([
            'message' => 'Thêm mới tác giả thành công',
            'author' => $author
        ], 201);
    }

    /**
     * Lấy thông tin tác giả theo ID
     */
    public function show($id): JsonResponse
    {
        $author = Author::where('id', $id)->where('del_flg', 0)->first();

        if (!$author) {
            return response()->json(['message' => 'Không tìm thấy tác giả'], 404);
        }

        return response()->json($author, 200);
    }

    /**
     * Cập nhật thông tin tác giả
     */
    public function update(Request $request, $id): JsonResponse
    {
        $author = Author::find($id);

        if (!$author) {
            return response()->json(['message' => 'Không tìm thấy tác giả'], 404);
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:authors,name,' . $id,
        ], [
            'name.required' => 'Tên tác giả không được để trống',
            'name.unique' => 'Tên tác giả này đã tồn tại',
        ]);

        $author->update(['name' => $request->name]);

        return response()->json([
            'message' => 'Cập nhật tên tác giả thành công',
            'author' => $author
        ], 200);
    }

    /**
     * Ẩn / Xóa mềm tác giả
     */
    public function destroy($id): JsonResponse
    {
        $author = Author::find($id);

        if (!$author) {
            return response()->json(['message' => 'Không tìm thấy tác giả'], 404);
        }

        $author->update(['del_flg' => 1]);

        return response()->json(['message' => 'Tác giả đã bị ẩn'], 200);
    }
}
