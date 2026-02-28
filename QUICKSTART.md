# 🚀 HƯỚNG DẪN SETUP NHANH - Live Chat SaaS

## Cách 1: Tự động (Khuyến nghị)

### Chỉ cần chạy 1 lệnh:

```bash
cd livechat-saas
chmod +x setup.sh
./setup.sh
```

Script sẽ tự động:
- ✅ Tạo database PostgreSQL
- ✅ Import schema và seed data
- ✅ Cài đặt Python dependencies
- ✅ Cấu hình .env files
- ✅ Tạo các thư mục cần thiết

---

## Cách 2: Thủ công (Chi tiết từng bước)

### Bước 1: Setup Database (5 phút)

```bash
# 1. Đăng nhập PostgreSQL
sudo -u postgres psql

# 2. Trong PostgreSQL shell:
CREATE DATABASE livechat_saas;
CREATE USER livechat_user WITH PASSWORD 'your_password';
GRANT ALL PRIVILEGES ON DATABASE livechat_saas TO livechat_user;
\q

# 3. Import schema
psql -U livechat_user -d livechat_saas -f database_complete.sql
```

### Bước 2: Setup Backend (3 phút)

```bash
cd backend

# 1. Tạo virtual environment
python3 -m venv venv
source venv/bin/activate  # Windows: venv\Scripts\activate

# 2. Cài dependencies
pip install -r requirements.txt

# 3. Cấu hình .env
cp .env.example .env
nano .env  # Sửa DB_PASSWORD và SECRET_KEY

# 4. Tạo thư mục
mkdir -p uploads logs
```

### Bước 3: Setup Frontend (1 phút)

```bash
cd frontend

# Chỉnh sửa config/database.php
nano config/database.php
# Cập nhật: DB_PASSWORD
```

---

## Chạy Ứng Dụng

### Terminal 1: Chạy Backend
```bash
cd backend
source venv/bin/activate
python main.py
```

Backend chạy tại: **http://localhost:8000**

### Terminal 2: Chạy Frontend
```bash
cd frontend
php -S localhost:8080
```

Frontend chạy tại: **http://localhost:8080**

---

## Đăng Nhập

Mở trình duyệt: **http://localhost:8080/login.php**

### Tài khoản demo:

**Admin Hệ thống:**
- Email: `admin@livechat.com`
- Password: `Admin@123`

**Chủ Dự án:**
- Email: `owner1@company.com`
- Password: `Owner@123`

**Nhân viên Chat:**
- Email: `agent1@genzfashion.com`
- Password: `Agent@123`

---

## Kiểm tra

### 1. Test Backend API
```bash
# Health check
curl http://localhost:8000/health

# Login test
curl -X POST "http://localhost:8000/api/v1/auth/login" \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@livechat.com","password":"Admin@123"}'
```

### 2. Test Database
```bash
psql -U livechat_user -d livechat_saas

# Trong psql:
SELECT email, role FROM users;
SELECT name, project_key FROM projects;
```

### 3. Xem API Documentation
Mở trình duyệt: **http://localhost:8000/docs**

---

## Troubleshooting

### Lỗi: "Connection refused" (Database)
```bash
# Khởi động PostgreSQL
sudo systemctl start postgresql   # Linux
brew services start postgresql    # macOS
```

### Lỗi: "ModuleNotFoundError" (Python)
```bash
# Đảm bảo đã activate venv
source venv/bin/activate
pip install -r requirements.txt
```

### Lỗi: "Port 8000 already in use"
```bash
# Kill process đang dùng port
lsof -ti:8000 | xargs kill -9
```

---

## Cấu trúc File đã tạo

```
livechat-saas/
├── database_complete.sql          ← Database schema hoàn chỉnh
├── setup.sh                       ← Script setup tự động
├── README.md                      ← Tài liệu chi tiết
├── QUICKSTART.md                  ← File này
│
├── backend/
│   ├── main.py                    ← Entry point (chạy file này)
│   ├── requirements.txt           ← Python dependencies
│   ├── .env.example              ← Template config
│   ├── .env                       ← Config thực tế (tạo sau)
│   └── app/
│       ├── api/                   ← API endpoints
│       │   ├── auth.py           ← Login/logout
│       │   ├── conversations.py  ← Quản lý chat
│       │   └── dashboard.py      ← Thống kê
│       ├── core/                  ← Core functions
│       │   ├── config.py         ← App settings
│       │   ├── database.py       ← DB connection
│       │   └── security.py       ← JWT, password
│       ├── models/                ← Database models
│       └── schemas/               ← API schemas
│
└── frontend/
    ├── login.php                  ← Trang đăng nhập (BẮT ĐẦU TỪ ĐÂY)
    ├── config/
    │   └── database.php           ← Kết nối DB & API
    ├── pages/                     ← Các trang khác
    ├── includes/                  ← Components
    └── assets/                    ← CSS, JS, images
```

---

## URLs Quan Trọng

| Service | URL | Description |
|---------|-----|-------------|
| Frontend Login | http://localhost:8080/login.php | Trang đăng nhập |
| Backend API | http://localhost:8000/api/v1 | REST API |
| API Docs | http://localhost:8000/docs | Swagger UI |
| Socket.IO | http://localhost:8000/socket.io | WebSocket |
| Health Check | http://localhost:8000/health | Kiểm tra backend |

---

## Next Steps

Sau khi đăng nhập thành công, bạn cần:

1. **Tạo file dashboard.php** - Màn hình chính sau đăng nhập
2. **Kết nối Socket.IO** - Để nhận tin nhắn real-time
3. **Mapping các màn hình UI** - Từ file HTML sang PHP + API

---

**Cần hỗ trợ?** 
- Kiểm tra logs: `backend/logs/app.log`
- Xem database: `psql -U livechat_user -d livechat_saas`
- Test API: `http://localhost:8000/docs`
