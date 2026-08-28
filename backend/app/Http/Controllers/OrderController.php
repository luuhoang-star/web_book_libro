<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Voucher;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    /**
     * Lấy danh sách tất cả đơn hàng (Admin)
     */
    public function index()
    {
        $orders = Order::with(['status', 'voucher', 'user'])
            ->orderBy('created_at', 'desc')
            ->get();

        return OrderResource::collection($orders);
    }

    /**
     * Lấy thông tin chi tiết 1 đơn hàng theo mã đơn
     */
    public function show($code_order)
    {
        $order = Order::where('code_order', $code_order)->first();
        if (!$order) {
            return response()->json(['message' => 'Không tìm thấy đơn hàng'], 404);
        }

        return new OrderResource(
            $order->load(['status', 'voucher', 'user', 'orderDetails.productVariant.product'])
        );
    }

    /**
     * Cập nhật trạng thái đơn hàng (Admin)
     */
    public function update(Request $request, $code_order): JsonResponse
    {
        $order = Order::with('orderDetails')->where('code_order', $code_order)->first();
        if (!$order) {
            return response()->json(['message' => 'Không tìm thấy đơn hàng'], 404);
        }

        $newStatus = (int) $request->input('order_status_id');
        $currentStatus = (int) $order->order_status_id;

        // Trạng thái kết thúc không thể đổi tiếp (6: Hoàn tất, 7: Đã hủy, 8: Hoàn trả)
        if (in_array($currentStatus, [6, 7, 8])) {
            return response()->json(['message' => 'Không thể thay đổi trạng thái của đơn hàng đã kết thúc'], 400);
        }

        // Không cho quay lui trạng thái
        if ($newStatus < $currentStatus) {
            return response()->json(['message' => 'Không thể thay đổi về trạng thái trước đó'], 400);
        }

        // Kiểm tra logic hủy đơn
        if ($newStatus === 7) {
            if ($currentStatus >= 3) {
                return response()->json(['message' => 'Không thể hủy khi đơn hàng đã ở bước chuẩn bị hàng hoặc đang giao'], 400);
            }
        } else {
            // Cho phép đi tuần tự từng bước
            if ($newStatus !== $currentStatus + 1) {
                return response()->json(['message' => 'Vui lòng cập nhật trạng thái theo thứ tự từng bước'], 400);
            }
        }

        DB::beginTransaction();
        try {
            $order->update(['order_status_id' => $newStatus]);

            // Nếu Admin hủy đơn (status = 7), hoàn lại tồn kho và voucher
            if ($newStatus === 7) {
                foreach ($order->orderDetails as $detail) {
                    if ($detail->product_variant_id) {
                        ProductVariant::where('id', $detail->product_variant_id)
                            ->increment('quantity', $detail->quantity);
                    }
                }

                if ($order->voucher_id && $order->user_id) {
                    DB::table('voucher_user')
                        ->where('voucher_id', $order->voucher_id)
                        ->where('user_id', $order->user_id)
                        ->update(['status' => 'failed']);

                    Voucher::where('id', $order->voucher_id)->increment('quantity');
                    Voucher::where('id', $order->voucher_id)->where('used', '>', 0)->decrement('used');
                }
            }

            DB::commit();

            $orderStatusName = DB::table('order_statuses')->where('id', $newStatus)->value('name');

            return response()->json([
                'message' => 'Cập nhật trạng thái đơn hàng thành công',
                'data' => [
                    'code_order' => $order->code_order,
                    'order_status_name' => $orderStatusName,
                ]
            ], 200);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Lỗi cập nhật trạng thái đơn hàng: ' . $e->getMessage());
            return response()->json([
                'message' => 'Đã xảy ra lỗi khi cập nhật trạng thái đơn hàng',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
