<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatisticsController extends Controller
{
    /**
     * Tổng số lượng sách (đầu sách chưa xóa)
     */
    public function getTotalBooks(): JsonResponse
    {
        $totalBooks = DB::table('products')
            ->where('del_flg', 0)
            ->count();

        return response()->json([
            'total_books' => $totalBooks,
            'Tổng số lượng sách' => $totalBooks, // Hỗ trợ tương thích ngược
        ]);
    }

    /**
     * Tổng số lượng sách đã bán
     */
    public function getSoldBooks(): JsonResponse
    {
        $soldBooks = DB::table('order_details')
            ->join('orders', 'order_details.order_id', '=', 'orders.id')
            ->where('orders.order_status_id', 6) // Chỉ tính đơn đã hoàn tất
            ->sum('order_details.quantity');

        return response()->json([
            'sold_books' => (int) $soldBooks,
            'Số lượng sách đã bán' => (int) $soldBooks, // Hỗ trợ tương thích ngược
        ]);
    }

    /**
     * Số lượng sách còn trong kho
     */
    public function getInStock(): JsonResponse
    {
        $inStock = DB::table('product_variants')
            ->join('products', 'product_variants.product_id', '=', 'products.id')
            ->where('products.del_flg', 0)
            ->where('product_variants.del_flg', 0)
            ->sum('product_variants.quantity');

        return response()->json([
            'in_stock' => (int) $inStock,
            'Số lượng sách còn trong kho' => (int) $inStock, // Hỗ trợ tương thích ngược
        ]);
    }

    /**
     * Tổng doanh thu tích lũy từ các đơn hàng thành công
     */
    public function getTotalRevenue(): JsonResponse
    {
        $totalRevenue = DB::table('orders')
            ->whereNotIn('order_status_id', [7, 8]) // Loại trừ đơn hủy và hoàn
            ->sum('total_price');

        return response()->json([
            'total_revenue' => (float) $totalRevenue,
            'Doanh thu từ sách bán ra' => (float) $totalRevenue, // Hỗ trợ tương thích ngược
        ]);
    }

    /**
     * Doanh thu theo khoảng thời gian (ngày, tuần, tháng, quý, năm)
     */
    public function getRevenueByPeriod(Request $request): JsonResponse
    {
        $groupBy = $request->input('group_by', 'month');
        $year = $request->input('year', now()->year);
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = DB::table('orders')
            ->whereNotIn('order_status_id', [7, 8]);

        if ($fromDate && $toDate) {
            $from = Carbon::parse($fromDate)->startOfDay();
            $to = Carbon::parse($toDate)->endOfDay();
            $query->whereBetween('created_at', [$from, $to]);
        } elseif ($fromDate) {
            $from = Carbon::parse($fromDate)->startOfDay();
            $to = now()->endOfDay();
            $query->where('created_at', '>=', $from);
        } elseif ($toDate) {
            $to = Carbon::parse($toDate)->endOfDay();
            $from = $to->copy()->subMonth()->startOfDay();
            $query->where('created_at', '<=', $to);
        } else {
            $from = Carbon::createFromDate($year, 1, 1)->startOfDay();
            $to = Carbon::createFromDate($year, 12, 31)->endOfDay();
            $query->whereBetween('created_at', [$from, $to]);
        }

        switch ($groupBy) {
            case 'weekday':
                $rawResults = $query->select(
                    DB::raw('WEEKDAY(created_at) as weekday'),
                    DB::raw('SUM(total_price) as revenue')
                )
                    ->groupBy('weekday')
                    ->get()
                    ->pluck('revenue', 'weekday');

                $weekdayMap = [
                    0 => 'Thứ Hai',
                    1 => 'Thứ Ba',
                    2 => 'Thứ Tư',
                    3 => 'Thứ Năm',
                    4 => 'Thứ Sáu',
                    5 => 'Thứ Bảy',
                    6 => 'Chủ Nhật',
                ];

                $results = [];
                foreach ($weekdayMap as $index => $label) {
                    $results[] = [
                        'weekday' => $label,
                        'revenue' => (float) ($rawResults[$index] ?? 0),
                    ];
                }
                break;

            case 'day':
                $rawResults = $query->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('SUM(total_price) as revenue')
                )
                    ->groupBy('date')
                    ->get()
                    ->pluck('revenue', 'date');

                $results = [];
                $cursor = $from->copy();
                while ($cursor->lte($to)) {
                    $formattedDate = $cursor->toDateString();
                    $results[] = [
                        'date' => $formattedDate,
                        'revenue' => (float) ($rawResults[$formattedDate] ?? 0),
                    ];
                    $cursor->addDay();
                }
                break;

            case 'week':
                $rawResults = $query->select(
                    DB::raw('YEAR(created_at) as year'),
                    DB::raw('WEEK(created_at, 1) as week'),
                    DB::raw('SUM(total_price) as revenue')
                )
                    ->groupBy('year', 'week')
                    ->get()
                    ->mapWithKeys(function ($item) {
                        $key = $item->year . '-' . str_pad($item->week, 2, '0', STR_PAD_LEFT);
                        return [$key => (float) $item->revenue];
                    });

                $results = [];
                $cursor = $from->copy();
                while ($cursor->lte($to)) {
                    $y = $cursor->year;
                    $w = $cursor->isoWeek();
                    $start = $cursor->copy()->startOfWeek();
                    $end = $cursor->copy()->endOfWeek();
                    $key = $y . '-' . str_pad($w, 2, '0', STR_PAD_LEFT);
                    $label = sprintf('Tuần %d (%s - %s)', $w, $start->format('d/m'), $end->format('d/m'));

                    $results[] = [
                        'week' => $label,
                        'revenue' => (float) ($rawResults[$key] ?? 0),
                    ];

                    $cursor->addWeek();
                }
                break;

            case 'month':
                $rawResults = $query->select(
                    DB::raw('YEAR(created_at) as year'),
                    DB::raw('MONTH(created_at) as month'),
                    DB::raw('SUM(total_price) as revenue')
                )
                    ->groupBy('year', 'month')
                    ->get()
                    ->mapWithKeys(function ($item) {
                        $key = sprintf('%02d/%d', $item->month, $item->year);
                        return [$key => (float) $item->revenue];
                    });

                $results = [];
                $cursor = $from->copy()->startOfMonth();
                while ($cursor->lte($to)) {
                    $key = sprintf('%02d/%d', $cursor->month, $cursor->year);
                    $results[] = [
                        'month' => $key,
                        'revenue' => (float) ($rawResults[$key] ?? 0),
                    ];
                    $cursor->addMonth();
                }
                break;

            case 'quarter':
                $rawResults = $query->select(
                    DB::raw('YEAR(created_at) as year'),
                    DB::raw('QUARTER(created_at) as quarter'),
                    DB::raw('SUM(total_price) as revenue')
                )
                    ->groupBy('year', 'quarter')
                    ->get()
                    ->mapWithKeys(function ($item) {
                        $key = 'Q' . $item->quarter . ' ' . $item->year;
                        return [$key => (float) $item->revenue];
                    });

                $results = [];
                $cursor = $from->copy();
                while ($cursor->lte($to)) {
                    $quarter = ceil($cursor->month / 3);
                    $key = 'Q' . $quarter . ' ' . $cursor->year;
                    if (!in_array($key, array_column($results, 'quarter'))) {
                        $results[] = [
                            'quarter' => $key,
                            'revenue' => (float) ($rawResults[$key] ?? 0),
                        ];
                    }
                    $cursor->addMonth();
                }
                break;

            default:
                return response()->json([
                    'error' => 'Tham số group_by không hợp lệ. Hỗ trợ: weekday, day, week, month, quarter'
                ], 400);
        }

        return response()->json($results);
    }

    /**
     * Số lượng khách hàng đã từng đặt hàng
     */
    public function getCustomerCount(): JsonResponse
    {
        $customerCount = DB::table('orders')
            ->whereNotNull('user_id')
            ->distinct('user_id')
            ->count('user_id');

        return response()->json([
            'customer_count' => $customerCount
        ]);
    }

    /**
     * Tổng số lượng bình luận đánh giá
     */
    public function getTotalReviews(): JsonResponse
    {
        $totalReviews = DB::table('reviews')
            ->where('del_flg', 0)
            ->where('status', 0)
            ->count();

        return response()->json([
            'total_reviews' => $totalReviews
        ]);
    }

    /**
     * Thống kê số lượng đơn hàng theo từng trạng thái
     */
    public function getOrdersByStatus(): JsonResponse
    {
        $ordersByStatus = DB::table('order_statuses')
            ->leftJoin('orders', 'order_statuses.id', '=', 'orders.order_status_id')
            ->select(
                'order_statuses.id',
                'order_statuses.name',
                DB::raw('COUNT(orders.id) as order_count')
            )
            ->groupBy('order_statuses.id', 'order_statuses.name')
            ->orderBy('order_statuses.id')
            ->get();

        return response()->json($ordersByStatus);
    }
}
