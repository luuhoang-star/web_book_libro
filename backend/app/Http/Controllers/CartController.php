<?php

namespace App\Http\Controllers;

use App\Mail\OrderMail;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ProductVariant;
use App\Models\Voucher;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CartController extends Controller
{
    /**
     * Đặt hàng từ giỏ hàng (FE gửi giỏ hàng)
     */
    public function checkout(Request $request): JsonResponse
    {
        $request->validate([
            'cart' => 'required|array|min:1',
            'cart.*.product_variant_id' => 'required|exists:product_variants,id',
            'cart.*.quantity' => 'required|integer|min:1',
            'note' => 'nullable|string|max:1000',
            'payment_method' => 'required',
            'voucher_code' => 'nullable|string',
            'shipping_fee' => 'nullable|numeric|min:0',
            'user_name' => 'nullable|string|max:255',
            'user_email' => 'nullable|email|max:255',
            'user_phone' => 'nullable|string|max:20',
            'user_address' => 'nullable|string|max:500',
            'shipping_name' => 'nullable|string|max:255',
            'shipping_email' => 'nullable|email|max:255',
            'shipping_phone' => 'nullable|string|max:20',
            'shipping_address' => 'nullable|string|max:500',
        ]);

        $user = $request->user() ?? auth('sanctum')->user();

        if ($user && $user->status !== 'active') {
            return response()->json([
                'message' => 'Tài khoản của bạn đã bị khóa, không thể thực hiện mua hàng.'
            ], 403);
        }

        DB::beginTransaction();
        try {
            $codeOrder = 'ORD-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
            $totalProductPrice = 0;
            $orderDetails = [];

            foreach ($request->cart as $item) {
                $variant = ProductVariant::with(['product', 'cover'])
                    ->where('id', $item['product_variant_id'])
                    ->where('del_flg', 0)
                    ->whereHas('product', function ($query) {
                        $query->where('status', 'in_stock');
                    })
                    ->lockForUpdate()
                    ->first();

                if (!$variant) {
                    $productTitle = ProductVariant::with('product')
                        ->find($item['product_variant_id'])
                        ?->product
                        ?->title ?? 'Sản phẩm';

                    DB::rollBack();
                    return response()->json([
                        'message' => "Rất tiếc, {$productTitle} hiện không còn bán nữa."
                    ], 400);
                }

                if ($variant->quantity < $item['quantity']) {
                    DB::rollBack();
                    return response()->json([
                        'message' => "Sản phẩm {$variant->product->title} không đủ số lượng trong kho (chỉ còn {$variant->quantity})."
                    ], 400);
                }

                $priceProduct = ($variant->promotion !== null && $variant->promotion > 0)
                    ? $variant->promotion
                    : $variant->price;

                $subtotal = $priceProduct * $item['quantity'];
                $totalProductPrice += $subtotal;

                // Trừ số lượng kho
                $variant->quantity -= $item['quantity'];
                $variant->save();

                $orderDetails[] = [
                    'product_variant_id' => $variant->id,
                    'quantity' => $item['quantity'],
                    'total_line' => $subtotal,
                    'hard_products' => $variant->product->title ?? 'Sách',
                    'hard_price_time' => $priceProduct,
                    'hard_cover' => $variant->cover->type ?? 'Tiêu chuẩn',
                ];
            }

            $shippingFee = (float) ($request->shipping_fee ?? 0);
            $discount = 0;
            $voucherId = null;
            $voucher = null;

            if (!empty($request->voucher_code)) {
                if (!$user) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Bạn cần đăng nhập để sử dụng mã giảm giá!'
                    ], 400);
                }

                try {
                    $result = $this->applyVoucher($request->voucher_code, $user, $totalProductPrice);
                    $discount = $result['discount'];
                    $voucher = $result['voucher'];
                    $voucherId = $voucher->id;
                } catch (Exception $e) {
                    DB::rollBack();
                    return response()->json(['message' => $e->getMessage()], 400);
                }
            }

            $totalPrice = max(0, ($totalProductPrice - $discount) + $shippingFee);

            $orderData = [
                'code_order' => $codeOrder,
                'total_price' => $totalPrice,
                'note' => $request->note,
                'order_status_id' => 1,
                'payment_method' => $request->payment_method,
                'voucher_id' => $voucherId,
                'user_id' => $user ? $user->id : null,
                'shipping_name' => $request->shipping_name ?? ($user ? $user->fullname : null),
                'shipping_email' => $request->shipping_email ?? ($user ? $user->email : null),
                'shipping_phone' => $request->shipping_phone ?? ($user ? $user->phone : null),
                'shipping_address' => $request->shipping_address ?? ($user ? $user->address : null),
                'user_name' => $user ? $user->fullname : ($request->user_name ?? $request->shipping_name),
                'user_email' => $user ? $user->email : ($request->user_email ?? $request->shipping_email),
                'user_phone' => $user ? $user->phone : ($request->user_phone ?? $request->shipping_phone),
                'user_address' => $user ? $user->address : ($request->user_address ?? $request->shipping_address),
            ];

            $order = Order::create($orderData);

            if ($voucher && $user) {
                $voucher->decrement('quantity');
                $voucher->increment('used');

                DB::table('voucher_user')->insert([
                    'user_id' => $user->id,
                    'voucher_id' => $voucher->id,
                    'used_at' => now(),
                    'status' => 'success',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ($orderDetails as &$detail) {
                $detail['order_id'] = $order->id;
                $detail['created_at'] = now();
                $detail['updated_at'] = now();
            }
            DB::table('order_details')->insert($orderDetails);

            DB::commit();

            if (!empty($order->user_email) || !empty($order->shipping_email)) {
                $recipient = $order->user_email ?: $order->shipping_email;
                try {
                    Mail::to($recipient)->send(new OrderMail($order));
                } catch (Exception $e) {
                    Log::error('Lỗi gửi mail đơn hàng: ' . $e->getMessage());
                }
            }

            return response()->json([
                'message' => 'Đặt hàng thành công!',
                'total_price_cart' => $totalPrice,
                'order' => [
                    'id' => $order->id,
                    'code_order' => $order->code_order,
                    'total_price' => $order->total_price,
                    'note' => $order->note,
                    'user_name' => $order->user_name,
                    'user_email' => $order->user_email,
                    'user_phone' => $order->user_phone,
                    'user_address' => $order->user_address,
                    'payment_method' => $order->payment_method == 0 ? 'COD' : 'VNPay',
                    'shipping_name' => $order->shipping_name,
                    'shipping_email' => $order->shipping_email,
                    'shipping_phone' => $order->shipping_phone,
                    'shipping_address' => $order->shipping_address,
                    'status' => $order->status ? $order->status->name : 'Chờ xác nhận',
                    'voucher' => $voucher ? $voucher->code : null,
                    'created_at' => $order->created_at->format('Y-m-d H:i:s')
                ],
                'order_details' => $orderDetails,
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Lỗi khi đặt hàng: ' . $e->getMessage());
            return response()->json([
                'message' => 'Lỗi khi đặt hàng!',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Hủy đơn hàng từ phía khách hàng hoặc Admin
     */
    public function cancelOrder(Request $request, $order_code): JsonResponse
    {
        $user = $request->user() ?? auth('sanctum')->user();
        if (!$user) {
            return response()->json(['message' => 'Bạn chưa đăng nhập!'], 401);
        }

        $order = Order::with('orderDetails.productVariant')->where('code_order', $order_code)->first();

        if (!$order) {
            return response()->json(['message' => 'Đơn hàng không tồn tại!'], 404);
        }

        $isAdmin = in_array($user->role, ['s.admin', 'sadmin', 'admin']);

        // Nếu không phải admin thì chỉ được hủy đơn của chính mình
        if (!$isAdmin && $user->id !== $order->user_id) {
            return response()->json(['message' => 'Bạn không có quyền hủy đơn hàng này!'], 403);
        }

        // Đơn hàng đã ở trạng thái >= 3 (đang chuẩn bị hàng / đang giao / hoàn thành)
        if ($order->order_status_id >= 3) {
            return response()->json([
                'message' => 'Đơn hàng không thể hủy khi đã ở trạng thái xử lý hoặc đã giao!'
            ], 400);
        }

        // Khách hàng tự hủy khi đơn đang ở trạng thái 1 (Chờ xử lý)
        if ($order->order_status_id == 1 || $isAdmin) {
            DB::beginTransaction();
            try {
                // 7 là trạng thái Đã hủy
                $order->order_status_id = 7;
                $order->save();

                // Hoàn lại số lượng tồn kho
                foreach ($order->orderDetails as $detail) {
                    if ($detail->product_variant_id) {
                        ProductVariant::where('id', $detail->product_variant_id)
                            ->increment('quantity', $detail->quantity);
                    }
                }

                // Hoàn lại voucher nếu có
                if ($order->voucher_id && $order->user_id) {
                    DB::table('voucher_user')
                        ->where('voucher_id', $order->voucher_id)
                        ->where('user_id', $order->user_id)
                        ->update(['status' => 'failed']);

                    Voucher::where('id', $order->voucher_id)->increment('quantity');
                    Voucher::where('id', $order->voucher_id)->where('used', '>', 0)->decrement('used');
                }

                DB::commit();
                return response()->json(['message' => 'Đơn hàng đã được hủy thành công!'], 200);
            } catch (Exception $e) {
                DB::rollBack();
                Log::error('Lỗi khi hủy đơn hàng: ' . $e->getMessage());
                return response()->json([
                    'message' => 'Lỗi khi hủy đơn hàng!',
                    'error' => $e->getMessage()
                ], 500);
            }
        }

        if ($order->order_status_id == 2) {
            return response()->json([
                'message' => 'Đơn hàng đang xử lý, vui lòng liên hệ quản trị viên để hỗ trợ hủy đơn!'
            ], 400);
        }

        return response()->json(['message' => 'Không thể hủy đơn hàng ở trạng thái này!'], 400);
    }

    /**
     * Kiểm tra và tính toán giảm giá của Voucher
     */
    private function applyVoucher(string $code, $user, float $totalProductPrice): array
    {
        $voucher = Voucher::where('code', $code)
            ->where('valid_from', '<=', now())
            ->where('valid_to', '>=', now())
            ->where('status', 0)
            ->first();

        if (!$voucher) {
            throw new Exception('Mã giảm giá không hợp lệ hoặc đã hết hạn!');
        }

        if ($voucher->quantity <= 0) {
            throw new Exception('Mã giảm giá đã hết lượt sử dụng!');
        }

        if ($user) {
            $hasUsed = DB::table('voucher_user')
                ->where('user_id', $user->id)
                ->where('voucher_id', $voucher->id)
                ->where('status', 'success')
                ->exists();

            if ($hasUsed) {
                throw new Exception('Bạn đã sử dụng mã giảm giá này rồi!');
            }
        } else {
            throw new Exception('Bạn cần đăng nhập để sử dụng mã giảm giá!');
        }

        if ($voucher->min_order_value && $totalProductPrice < $voucher->min_order_value) {
            $minFormatted = number_format($voucher->min_order_value, 0, ',', '.');
            throw new Exception("Đơn hàng phải đạt tối thiểu {$minFormatted}đ để áp dụng voucher.");
        }

        $discount = 0;
        if ($voucher->discount_type === 'percent') {
            $discount = $totalProductPrice * ($voucher->discount / 100);
            if ($voucher->max_discount) {
                $discount = min($discount, $voucher->max_discount);
            }
        } elseif ($voucher->discount_type === 'fixed') {
            $discount = $voucher->discount;
        } else {
            throw new Exception('Loại giảm giá không hợp lệ!');
        }

        return [
            'discount' => min($discount, $totalProductPrice),
            'voucher' => $voucher,
        ];
    }
}
