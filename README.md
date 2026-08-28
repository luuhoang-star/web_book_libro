# 📚 LIBRO - Website Bán Sách Trực Tuyến

**Libro** là nền tảng thương mại điện tử chuyên cung cấp sách trực tuyến, hỗ trợ mua sắm cho khách hàng và hệ thống quản trị toàn diện cho người quản lý.

---

## 🛠️ Công Nghệ Sử Dụng

- **Backend:** Laravel 10 (PHP 8.1+), MySQL, Laravel Sanctum, VNPay Payment Gateway.
- **Frontend:** React 18, TypeScript, Vite, Redux Toolkit, Tailwind CSS, Ant Design, Recharts.

---

## ✨ Tính Năng Chính

### 🛍️ Dành cho Khách hàng (Client)
- 🔍 **Tìm kiếm & Bộ lọc:** Tìm theo tên sách, tác giả, nhà xuất bản, thể loại, khoảng giá.
- 🛒 **Giỏ hàng & Đặt hàng:** Mua hàng linh hoạt (có đăng nhập hoặc khách vãng lai).
- 💳 **Thanh toán:** Hỗ trợ thanh toán khi nhận hàng (COD) và cổng thanh toán trực tuyến **VNPay**.
- 🎟️ **Mã giảm giá (Voucher):** Áp dụng mã giảm giá theo phần trăm hoặc số tiền cố định.
- ⭐ **Đánh giá & Bình luận:** Đánh giá số sao và nhận xét về sách đã mua.
- 📦 **Quản lý đơn hàng:** Tra cứu lịch sử đơn hàng, xem chi tiết và hủy đơn khi đang chờ duyệt.

### 🧑‍💼 Dành cho Quản trị viên (Admin)
- 📊 **Thống kê & Báo cáo:** Biểu đồ doanh thu theo ngày/tuần/tháng/quý, top sách bán chạy, tỷ lệ đơn hàng.
- 📖 **Quản lý Sách & Biến thể:** Thêm, sửa, ẩn sách và các biến thể loại bìa (bìa cứng, bìa mềm).
- 📑 **Quản lý Danh mục:** Tác giả, Nhà xuất bản, Thể loại, Ngôn ngữ, Loại bìa.
- 🚚 **Quản lý Đơn hàng:** Cập nhật trạng thái đơn theo quy trình (Tự động hoàn kho khi hủy).
- 🎫 **Quản lý Voucher & Đánh giá:** Tạo và kiểm soát mã khuyến mãi, duyệt đánh giá.
- 👥 **Quản lý Người dùng & Phân quyền:** Phân quyền Super Admin, Admin và Khách hàng.

---

## 🖥️ Giao Diện Demo

| Giao diện Người dùng (Client) | Giao diện Quản trị (Admin) |
| :---: | :---: |
| <img width="500" alt="Client Demo" src="https://github.com/user-attachments/assets/9a957612-b167-48a1-9653-46db8f9ff888" /> | <img width="500" alt="Admin Demo" src="https://github.com/user-attachments/assets/d31e4ff1-0cce-4dca-b42e-038eb9d8d43d" /> |

---

## 🚀 Hướng Dẫn Cài Đặt & Chạy Dự Án

### 📋 Yêu cầu môi trường
- PHP >= 8.1 & Composer
- Node.js >= 18 & npm
- MySQL / MariaDB

---

### 1️⃣ Cài đặt Backend (Laravel API)

```bash
# 1. Di chuyển vào thư mục backend
cd backend

# 2. Cài đặt các thư viện PHP
composer install

# 3. Tạo file cấu hình môi trường
cp .env.example .env

# 4. Tạo mã khóa ứng dụng
php artisan key:generate

# 5. Tạo symlink cho thư mục upload ảnh
php artisan storage:link

# 6. Cấu hình Database trong file .env và import dữ liệu từ file sql/
# (Hoặc chạy php artisan migrate)

# 7. Khởi chạy server API (Mặc định chạy tại http://127.0.0.1:8000)
php artisan serve
```

---

### 2️⃣ Cài đặt Frontend (React + Vite)

```bash
# 1. Di chuyển vào thư mục frontend
cd frontend

# 2. Cài đặt packages
npm install

# 3. Khởi chạy giao diện phát triển (Mặc định chạy tại http://localhost:5173)
npm run dev
```

---

## 🔑 Tài Khoản Mặc Định (Tham khảo)

- **Super Admin:** `sadmin@gmail.com` / Mật khẩu: `123456`
- **Khách hàng:** Đăng ký trực tiếp trên website hoặc sử dụng tài khoản có sẵn trong cơ sở dữ liệu.
