import instance from "../config/axios";

export interface IRevenueFilterParams {
  group_by?: string;
  year?: number;
  from_date?: string;
  to_date?: string;
}

// Tổng số lượng sách
export const getTotalBooks = async () => {
  try {
    const { data } = await instance.get("statistics/total-books");
    return data;
  } catch (error: any) {
    throw new Error(error?.response?.data?.message || "Lỗi khi lấy tổng số lượng sách");
  }
};

// Số lượng sách đã bán
export const getSoldBook = async () => {
  try {
    const { data } = await instance.get("statistics/sold-books");
    return data;
  } catch (error: any) {
    throw new Error(error?.response?.data?.message || "Lỗi khi lấy số lượng sách đã bán");
  }
};

// Số lượng sách còn trong kho
export const getInStock = async () => {
  try {
    const { data } = await instance.get("statistics/in-stock");
    return data;
  } catch (error: any) {
    throw new Error(error?.response?.data?.message || "Lỗi khi lấy số lượng tồn kho");
  }
};

// Doanh thu theo kỳ (ngày, tuần, tháng, quý)
export const getRevenueByPeriod = async (params?: IRevenueFilterParams) => {
  try {
    const { data } = await instance.get("statistics/revenue-by-period", { params });
    return data;
  } catch (error: any) {
    throw new Error(error?.response?.data?.message || "Lỗi khi lấy dữ liệu doanh thu");
  }
};

// Khách hàng đã mua hàng
export const getCustomers = async () => {
  try {
    const { data } = await instance.get("statistics/customers");
    return data;
  } catch (error: any) {
    throw new Error(error?.response?.data?.message || "Lỗi khi lấy danh sách khách hàng");
  }
};

// Tổng số lượng bình luận
export const getTotalReviews = async () => {
  try {
    const { data } = await instance.get("statistics/total-reviews");
    return data;
  } catch (error: any) {
    throw new Error(error?.response?.data?.message || "Lỗi khi lấy số lượng bình luận");
  }
};

// Thống kê đơn hàng theo trạng thái
export const getOrdersByStatus = async () => {
  try {
    const { data } = await instance.get("statistics/orders-by-status");
    return data;
  } catch (error: any) {
    throw new Error(error?.response?.data?.message || "Lỗi khi lấy thống kê đơn hàng");
  }
};