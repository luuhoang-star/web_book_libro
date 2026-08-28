import {
  BookOpenIcon,
  MessageCircleIcon,
  ShoppingCartIcon,
  TruckIcon,
  UsersIcon,
} from "lucide-react";
import { useContext, useEffect, useState } from "react";
import {
  CartesianGrid,
  Line,
  LineChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from "recharts";
import { Card } from "../../components/ui/Card";
import { StatisticsContext } from "../../context/Statistics";
import { ProductVariantContext } from "../../context/ProductVariants";
import { IProductVariant } from "../../interfaces/ProductVariants";
import { getRevenueByPeriod } from "../../services/Statistical";
import { Button, Modal } from "antd";

const Home = () => {
  const { statistics, fetchStatistics } = useContext(StatisticsContext);
  const { productBestsellers, Bestsellers } = useContext(ProductVariantContext);

  const [revenueData, setRevenueData] = useState<any[]>([]);
  const [groupBy, setGroupBy] = useState("month");
  const [fromDate, setFromDate] = useState<string>("");
  const [toDate, setToDate] = useState<string>("");
  const [year, setYear] = useState<number>(new Date().getFullYear());
  const [isFilterModalOpen, setIsFilterModalOpen] = useState(false);

  const fetchRevenue = async () => {
    try {
      const data = await getRevenueByPeriod({
        group_by: groupBy,
        year: year,
        from_date: fromDate || undefined,
        to_date: toDate || undefined,
      });
      setRevenueData(data || []);
    } catch (error) {
      console.error("Lỗi lấy dữ liệu doanh thu:", error);
    }
  };

  useEffect(() => {
    fetchRevenue();
    fetchStatistics();
    Bestsellers();
  }, []);

  if (!statistics) return <div className="p-6 text-gray-500">Đang tải dữ liệu...</div>;

  const stats = [
    {
      title: "Số lượng sách",
      value: statistics.totalBooks ?? 0,
      icon: <BookOpenIcon className="text-blue-500" />,
    },
    {
      title: "Sách đã bán",
      value: statistics.soldBooks ?? 0,
      icon: <ShoppingCartIcon className="text-green-500" />,
    },
    {
      title: "Tồn kho",
      value: statistics.inStock ?? 0,
      icon: <TruckIcon className="text-yellow-500" />,
    },
    {
      title: "Bình luận",
      value: statistics.total_reviews ?? 0,
      icon: <MessageCircleIcon className="text-purple-500" />,
    },
    {
      title: "Khách hàng",
      value: statistics.customer_count ?? 0,
      icon: <UsersIcon className="text-pink-500" />,
    },
  ];

  const chartData =
    revenueData?.map((item: any) => {
      const label =
        groupBy === "day"
          ? `${item.date}`
          : groupBy === "week"
          ? `${item.week}`
          : groupBy === "month"
          ? `${item.month}`
          : `${item.quarter}`;
      return {
        label,
        total: item.revenue,
      };
    }) || [];

  return (
    <div className="p-6 space-y-8 bg-gray-50 min-h-screen">
      <h1 className="text-4xl font-bold text-gray-800">📊 Trang Thống Kê Quản Trị</h1>

      {/* Tổng quan */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6">
        {stats.map((stat, index) => (
          <Card
            key={index}
            className="p-4 bg-white shadow-md rounded-2xl flex items-center gap-4 hover:shadow-lg transition-shadow"
          >
            <div className="bg-gray-100 p-3 rounded-full">{stat.icon}</div>
            <div>
              <p className="text-sm text-gray-500">{stat.title}</p>
              <p className="text-xl font-bold text-gray-800">{stat.value}</p>
            </div>
          </Card>
        ))}
      </div>

      {/* Trạng thái đơn hàng */}
      <Card className="p-6 bg-white shadow-md rounded-2xl">
        <h2 className="text-2xl font-semibold text-gray-700 mb-4">📦 Trạng thái đơn hàng</h2>
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
          {statistics.ordersByStatus?.map((status, index) => (
            <div
              key={index}
              className="border rounded-xl p-4 bg-gray-50 text-center shadow-sm hover:border-green-400 transition-colors"
            >
              <p className="text-gray-600 text-sm font-medium">{status.name}</p>
              <p className="text-lg font-bold text-gray-800 mt-1">{status.order_count}</p>
            </div>
          ))}
        </div>
      </Card>

      {/* Biểu đồ doanh thu */}
      <Card className="p-6 bg-white shadow-md rounded-2xl space-y-6">
        <div className="flex justify-between items-center flex-wrap gap-4">
          <h2 className="text-2xl font-bold text-gray-700">📈 Doanh thu theo thời gian</h2>
          <Button
            type="primary"
            className="bg-emerald-600 hover:bg-emerald-700 text-white border-none"
            onClick={() => setIsFilterModalOpen(true)}
          >
            Bộ lọc thời gian
          </Button>
        </div>

        {/* Modal Bộ lọc */}
        <Modal
          title="Bộ lọc doanh thu"
          open={isFilterModalOpen}
          onOk={() => {
            fetchRevenue();
            setIsFilterModalOpen(false);
          }}
          onCancel={() => setIsFilterModalOpen(false)}
          okText="Áp dụng"
          cancelText="Hủy"
        >
          <div className="space-y-4 pt-2">
            <div className="flex flex-col">
              <label className="text-sm font-medium text-gray-600 mb-1">Nhóm theo</label>
              <select
                className="border rounded-lg px-4 py-2 text-gray-700 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                value={groupBy}
                onChange={(e) => setGroupBy(e.target.value)}
              >
                <option value="day">Theo ngày</option>
                <option value="week">Theo tuần</option>
                <option value="month">Theo tháng</option>
                <option value="quarter">Theo quý</option>
              </select>
            </div>

            <div className="flex flex-col">
              <label className="text-sm font-medium text-gray-600 mb-1">Chọn năm</label>
              <select
                className="border rounded-lg px-4 py-2 text-gray-700 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                value={year}
                onChange={(e) => setYear(Number(e.target.value))}
              >
                {[2023, 2024, 2025, 2026, 2027].map((y) => (
                  <option key={y} value={y}>
                    Năm {y}
                  </option>
                ))}
              </select>
            </div>

            <div className="grid grid-cols-2 gap-4">
              <div className="flex flex-col">
                <label className="text-sm font-medium text-gray-600 mb-1">Từ ngày</label>
                <input
                  type="date"
                  className="border rounded-lg px-4 py-2 text-gray-700 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                  value={fromDate}
                  onChange={(e) => setFromDate(e.target.value)}
                />
              </div>
              <div className="flex flex-col">
                <label className="text-sm font-medium text-gray-600 mb-1">Đến ngày</label>
                <input
                  type="date"
                  className="border rounded-lg px-4 py-2 text-gray-700 focus:ring-2 focus:ring-emerald-400 focus:outline-none"
                  value={toDate}
                  onChange={(e) => setToDate(e.target.value)}
                />
              </div>
            </div>
          </div>
        </Modal>

        {/* Biểu đồ LineChart */}
        <div className="w-full h-96">
          <ResponsiveContainer width="100%" height="100%">
            <LineChart data={chartData}>
              <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" />
              <XAxis dataKey="label" tick={{ fontSize: 12 }} />
              <YAxis
                tickFormatter={(value) => `${(value / 1e6).toFixed(1)}tr`}
                tick={{ fontSize: 12 }}
              />
              <Tooltip
                formatter={(value: any) => [`${Number(value).toLocaleString()}₫`, "Doanh thu"]}
                contentStyle={{ borderRadius: "10px", borderColor: "#10B981" }}
              />
              <Line
                type="monotone"
                dataKey="total"
                stroke="#10B981"
                strokeWidth={3}
                dot={{ r: 4 }}
                activeDot={{ r: 6 }}
              />
            </LineChart>
          </ResponsiveContainer>
        </div>
      </Card>

      {/* Top sản phẩm bán chạy */}
      <Card className="p-6 bg-white shadow-md rounded-2xl">
        <h2 className="text-2xl font-semibold text-gray-700 mb-4">🔥 Top sản phẩm bán chạy</h2>
        <div className="space-y-3">
          {productBestsellers && productBestsellers.length > 0 ? (
            productBestsellers.map((product: IProductVariant) => (
              <div key={product.id} className="flex justify-between items-center border-b pb-2">
                <span className="text-gray-700 font-medium">{product.product?.title || "Sản phẩm"}</span>
                <span className="text-sm font-semibold text-emerald-600 bg-emerald-50 px-3 py-1 rounded-full">
                  {product.sold_quantity ?? 0} đã bán
                </span>
              </div>
            ))
          ) : (
            <p className="text-gray-400 text-sm">Chưa có dữ liệu sản phẩm bán chạy</p>
          )}
        </div>
      </Card>
    </div>
  );
};

export default Home;
