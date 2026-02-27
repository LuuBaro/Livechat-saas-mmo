# Live Chat SaaS - Hệ Thống Chat Đa Thuê Hoàn Chỉnh

## 📋 Tổng Quan

Hệ thống Live Chat SaaS hoàn chỉnh với:
- **Backend**: Python FastAPI + Socket.IO + PostgreSQL
- **Frontend**: PHP (đang phát triển)
- **Database**: PostgreSQL 14+
- **Real-time**: Socket.IO
- **Authentication**: JWT

## 🚀 Hướng Dẫn Cài Đặt & Chạy

### Bước 1: Cài Đặt PostgreSQL

#### Trên Ubuntu/Debian:
```bash
sudo apt update
sudo apt install postgresql postgresql-contrib
sudo systemctl start postgresql
sudo systemctl enable postgresql
```

#### Trên macOS:
```bash
brew install postgresql
brew services start postgresql
```

#### Trên Windows:
Tải và cài đặt từ: https://www.postgresql.org/download/windows/

### Bước 2: Tạo Database

```bash
# Đăng nhập PostgreSQL
sudo -u postgres psql

# Trong PostgreSQL shell:
CREATE DATABASE livechat_saas;
CREATE USER livechat_user WITH PASSWORD 'your_secure_password';
GRANT ALL PRIVILEGES ON DATABASE livechat_saas TO livechat_user;
\q
```

### Bước 3: Import Database Schema

```bash
# Chạy file SQL để tạo toàn bộ schema
psql -U livechat_user -d livechat_saas -f database_complete.sql

# Hoặc nếu dùng postgres user:
sudo -u postgres psql -d livechat_saas -f database_complete.sql
```

### Bước 4: Setup Backend (Python)

```bash
cd livechat-saas/backend

# Tạo virtual environment (khuyên dùng)
python3 -m venv venv
source venv/bin/activate  # Trên Windows: venv\Scripts\activate

# Cài đặt dependencies
pip install -r requirements.txt

# Copy và cấu hình file .env
cp .env.example .env
nano .env  # Chỉnh sửa thông tin database
```

**Nội dung file `.env` cần chỉnh sửa:**
```env
DB_HOST=localhost
DB_PORT=5432
DB_NAME=livechat_saas
DB_USER=livechat_user
DB_PASSWORD=your_secure_password

SECRET_KEY=your-super-secret-key-change-this
APP_DEBUG=True
```

### Bước 5: Chạy Backend Server

```bash
cd livechat-saas/backend

# Chạy với uvicorn
python main.py

# Hoặc chạy trực tiếp:
uvicorn main:socket_app --host 0.0.0.0 --port 8000 --reload
```

Server sẽ chạy tại:
- **API Documentation**: http://localhost:8000/docs
- **API Endpoint**: http://localhost:8000/api/v1
- **Socket.IO**: http://localhost:8000/socket.io/
- **Health Check**: http://localhost:8000/health

### Bước 6: Test API

#### 1. Login
```bash
curl -X POST "http://localhost:8000/api/v1/auth/login" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@livechat.com",
    "password": "Admin@123"
  }'
```

Bạn sẽ nhận được `access_token`. Sao chép token này.

#### 2. Get Current User
```bash
curl -X GET "http://localhost:8000/api/v1/auth/me" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

#### 3. Get Dashboard Stats
```bash
# Lấy project_id từ database
curl -X GET "http://localhost:8000/api/v1/dashboard/stats/PROJECT_ID?days=30" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
```

### Bước 7: Kiểm tra Dữ liệu trong Database

```bash
# Kết nối PostgreSQL
psql -U livechat_user -d livechat_saas

# Kiểm tra users
SELECT email, full_name, role FROM users;

# Kiểm tra projects
SELECT name, project_key FROM projects;

# Kiểm tra conversations
SELECT id, status, started_at FROM conversations;
```

## 📁 Cấu Trúc Thư Mục

```
livechat-saas/
├── backend/
│   ├── app/
│   │   ├── api/
│   │   │   ├── auth.py              # Authentication endpoints
│   │   │   ├── conversations.py     # Conversation management
│   │   │   └── dashboard.py         # Dashboard statistics
│   │   ├── core/
│   │   │   ├── config.py            # App configuration
│   │   │   ├── database.py          # Database connection
│   │   │   └── security.py          # JWT & password utils
│   │   ├── models/
│   │   │   └── __init__.py          # SQLAlchemy models
│   │   ├── schemas/
│   │   │   └── __init__.py          # Pydantic schemas
│   │   └── services/
│   ├── uploads/                     # File uploads directory
│   ├── logs/                        # Application logs
│   ├── main.py                      # Main application entry
│   ├── requirements.txt             # Python dependencies
│   └── .env                         # Environment variables
├── frontend/                        # PHP Frontend (coming)
├── database_complete.sql            # Complete database schema
└── README.md                        # This file
```

## 🔑 Tài Khoản Mặc Định

Database đã được seed với các tài khoản sau:

### System Admin
- **Email**: admin@livechat.com
- **Password**: Admin@123
- **Role**: system_owner

### Project Owners
- **Email**: owner1@company.com
- **Password**: Owner@123
- **Role**: project_owner

- **Email**: owner2@company.com
- **Password**: Owner@123
- **Role**: project_owner

### Agents
- **Email**: agent1@genzfashion.com (và agent2, agent3, agent4, agent5)
- **Password**: Agent@123
- **Role**: agent

## 🎯 API Endpoints Chính

### Authentication
- `POST /api/v1/auth/login` - Đăng nhập
- `GET /api/v1/auth/me` - Thông tin user hiện tại
- `POST /api/v1/auth/logout` - Đăng xuất

### Conversations
- `GET /api/v1/conversations` - Danh sách hội thoại
- `GET /api/v1/conversations/{id}` - Chi tiết hội thoại
- `POST /api/v1/conversations` - Tạo hội thoại mới
- `PUT /api/v1/conversations/{id}` - Cập nhật hội thoại
- `GET /api/v1/conversations/{id}/messages` - Lấy tin nhắn

### Dashboard
- `GET /api/v1/dashboard/stats/{project_id}` - Thống kê dashboard
- `GET /api/v1/dashboard/agents/{project_id}` - Hiệu suất agents
- `GET /api/v1/dashboard/project/{project_id}` - Chi tiết project

## 🔌 Socket.IO Events

### Client → Server
- `connect` - Kết nối
- `join_room` - Tham gia room hội thoại
- `send_message` - Gửi tin nhắn
- `typing` - Đang gõ
- `agent_status_change` - Thay đổi trạng thái agent

### Server → Client
- `connection_established` - Xác nhận kết nối
- `new_message` - Tin nhắn mới
- `user_typing` - Người dùng đang gõ
- `agent_status_updated` - Cập nhật trạng thái agent

## 🧪 Testing với cURL

### Test Socket.IO Connection
```bash
# Cài đặt socket.io-client cho CLI testing
npm install -g socket.io-client

# Test connection
socket.io-client "http://localhost:8000"
```

### Test Message Sending
```javascript
const io = require('socket.io-client');
const socket = io('http://localhost:8000');

socket.on('connect', () => {
    console.log('Connected!');
    
    // Join conversation room
    socket.emit('join_room', {
        room: 'conversation_YOUR_CONVERSATION_ID'
    });
    
    // Send message
    socket.emit('send_message', {
        conversation_id: 'YOUR_CONVERSATION_ID',
        content: 'Test message',
        is_from_visitor: true,
        visitor_id: 'YOUR_VISITOR_ID'
    });
});

socket.on('new_message', (data) => {
    console.log('New message:', data);
});
```

## 📊 Database Queries Hữu Ích

```sql
-- Xem tất cả conversations với thông tin visitor
SELECT 
    c.id,
    c.status,
    c.started_at,
    v.name as visitor_name,
    v.email as visitor_email,
    u.full_name as agent_name
FROM conversations c
LEFT JOIN visitors v ON c.visitor_id = v.id
LEFT JOIN users u ON c.agent_id = u.id
ORDER BY c.started_at DESC
LIMIT 10;

-- Thống kê theo project
SELECT 
    p.name,
    COUNT(DISTINCT c.id) as total_conversations,
    COUNT(DISTINCT v.id) as total_visitors,
    AVG(c.rating) as avg_rating
FROM projects p
LEFT JOIN conversations c ON p.id = c.project_id
LEFT JOIN visitors v ON p.id = v.project_id
GROUP BY p.id, p.name;

-- Hiệu suất agents
SELECT 
    u.full_name,
    COUNT(c.id) as total_chats,
    AVG(c.rating) as avg_rating,
    AVG(EXTRACT(EPOCH FROM (c.ended_at - c.started_at))/60) as avg_duration_minutes
FROM users u
JOIN conversations c ON u.id = c.agent_id
WHERE u.role = 'agent' AND c.ended_at IS NOT NULL
GROUP BY u.id, u.full_name
ORDER BY total_chats DESC;
```

## 🐛 Troubleshooting

### Lỗi: "psycopg2.OperationalError: could not connect"
```bash
# Kiểm tra PostgreSQL đang chạy
sudo systemctl status postgresql

# Khởi động lại nếu cần
sudo systemctl restart postgresql

# Kiểm tra thông tin kết nối trong .env
```

### Lỗi: "ModuleNotFoundError"
```bash
# Đảm bảo đã activate virtual environment
source venv/bin/activate

# Cài lại dependencies
pip install -r requirements.txt
```

### Lỗi: "Port 8000 already in use"
```bash
# Tìm và kill process đang dùng port 8000
lsof -ti:8000 | xargs kill -9

# Hoặc chạy trên port khác
uvicorn main:socket_app --port 8001
```

## 📝 TODO - Next Steps

### Backend (Đang hoàn thiện)
- [x] Database schema hoàn chỉnh
- [x] Authentication API
- [x] Conversations API
- [x] Dashboard API
- [x] Socket.IO real-time messaging
- [ ] File upload API
- [ ] Canned responses API
- [ ] Tags management API
- [ ] Notifications API
- [ ] Email notifications
- [ ] Rate limiting
- [ ] API documentation

### Frontend (Sắp tới)
- [ ] Login page integration
- [ ] Agent dashboard
- [ ] Conversation interface
- [ ] Admin panel
- [ ] Project settings
- [ ] Widget embed code generator
- [ ] Real-time updates with Socket.IO client

## 📞 Support

Nếu gặp vấn đề, hãy kiểm tra:
1. PostgreSQL đã chạy chưa
2. Database đã import schema chưa
3. File .env đã cấu hình đúng chưa
4. Dependencies đã cài đầy đủ chưa

---
**Version**: 1.0.0  
**Last Updated**: 2024
"# Livechat-saas-mmo" 
