<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VnPayController extends Controller
{
    private string $vnp_TmnCode = "JJINZW3F";
    private string $vnp_HashSecret = "WUB93OSEY5GUUVEHYTPSWEIM0TWNMJRM";
    private string $vnp_Url = "https://sandbox.vnpayment.vn/paymentv2/vpcpay.html";
    private string $vnp_ReturnUrl = "http://localhost:5173/vnpay-return";

    public function createPayment(Request $request): JsonResponse
    {
        $vnp_TxnRef = time();
        $vnp_OrderInfo = $request->input('orderInfo', 'Thanh toan don hang');
        $vnp_Amount = ((float) $request->input('amount', 0)) * 100; // VNPay cần nhân 100
        $vnp_BankCode = $request->input('bankCode', '');
        $vnp_Locale = $request->input('language', 'vn');

        $inputData = [
            "vnp_Version" => "2.1.0",
            "vnp_TmnCode" => $this->vnp_TmnCode,
            "vnp_Amount" => (int) $vnp_Amount,
            "vnp_Command" => "pay",
            "vnp_CreateDate" => now()->format('YmdHis'),
            "vnp_CurrCode" => "VND",
            "vnp_IpAddr" => $request->ip() ?: '127.0.0.1',
            "vnp_Locale" => $vnp_Locale,
            "vnp_OrderInfo" => $vnp_OrderInfo,
            "vnp_OrderType" => "other",
            "vnp_ReturnUrl" => $this->vnp_ReturnUrl,
            "vnp_TxnRef" => (string) $vnp_TxnRef,
        ];

        if (!empty($vnp_BankCode)) {
            $inputData['vnp_BankCode'] = $vnp_BankCode;
        }

        ksort($inputData);
        $query = "";
        $i = 0;
        $hashdata = "";
        foreach ($inputData as $key => $value) {
            if ($i == 1) {
                $hashdata .= '&' . urlencode((string)$key) . "=" . urlencode((string)$value);
            } else {
                $hashdata .= urlencode((string)$key) . "=" . urlencode((string)$value);
                $i = 1;
            }
            $query .= urlencode((string)$key) . "=" . urlencode((string)$value) . '&';
        }

        $vnp_Url = $this->vnp_Url . "?" . $query;
        if (!empty($this->vnp_HashSecret)) {
            $vnpSecureHash = hash_hmac('sha512', $hashdata, $this->vnp_HashSecret);
            $vnp_Url .= 'vnp_SecureHash=' . $vnpSecureHash;
        }

        return response()->json(['payment_url' => $vnp_Url]);
    }

    public function vnpayReturn(Request $request): JsonResponse
    {
        $vnp_SecureHash = $request->query('vnp_SecureHash');
        $inputData = $request->query();
        unset($inputData['vnp_SecureHash'], $inputData['vnp_SecureHashType']);

        ksort($inputData);
        $hashData = "";
        foreach ($inputData as $key => $value) {
            $hashData .= $key . "=" . $value . "&";
        }
        $hashData = rtrim($hashData, "&");
        $secureHash = hash_hmac('sha512', $hashData, $this->vnp_HashSecret);

        if ($secureHash === $vnp_SecureHash) {
            if ($inputData['vnp_ResponseCode'] == '00') {
                return response()->json(['message' => 'Giao dịch thành công', 'data' => $inputData], 200);
            }
            return response()->json(['message' => 'Giao dịch không thành công hoặc đã bị hủy'], 400);
        }

        return response()->json(['message' => 'Chữ ký không hợp lệ'], 400);
    }

    public function vnpayIPN(Request $request)
    {
        return response('IPN received');
    }
}
