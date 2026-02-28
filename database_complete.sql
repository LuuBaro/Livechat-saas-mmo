-- ========================================
-- LIVE CHAT SAAS - COMPLETE DATABASE SCHEMA
-- PostgreSQL 14+
-- Author: System Architecture
-- Date: 2024
-- ========================================

-- Enable necessary extensions
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

-- Drop existing types and tables if exist (for clean installation)
DROP TABLE IF EXISTS conversation_tags CASCADE;
DROP TABLE IF EXISTS tags CASCADE;
DROP TABLE IF EXISTS notifications CASCADE;
DROP TABLE IF EXISTS agent_activity_logs CASCADE;
DROP TABLE IF EXISTS canned_responses CASCADE;
DROP TABLE IF EXISTS messages CASCADE;
DROP TABLE IF EXISTS conversations CASCADE;
DROP TABLE IF EXISTS visitors CASCADE;
DROP TABLE IF EXISTS project_agents CASCADE;
DROP TABLE IF EXISTS projects CASCADE;
DROP TABLE IF EXISTS users CASCADE;

DROP TYPE IF EXISTS user_role CASCADE;
DROP TYPE IF EXISTS conv_status CASCADE;
DROP TYPE IF EXISTS agent_status_type CASCADE;
DROP TYPE IF EXISTS message_type CASCADE;
DROP TYPE IF EXISTS activity_action CASCADE;

-- ========================================
-- 1. ENUM TYPES
-- ========================================

CREATE TYPE user_role AS ENUM ('system_owner', 'project_owner', 'agent');
CREATE TYPE conv_status AS ENUM ('pending', 'open', 'closed');
CREATE TYPE agent_status_type AS ENUM ('online', 'offline', 'busy');
CREATE TYPE message_type AS ENUM ('text', 'image', 'file', 'system');
CREATE TYPE activity_action AS ENUM ('login', 'logout', 'go_online', 'go_offline', 'go_busy');

-- ========================================
-- 2. USERS TABLE
-- ========================================

CREATE TABLE users (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    avatar_url TEXT,
    role user_role DEFAULT 'agent',
    is_active BOOLEAN DEFAULT true,
    phone VARCHAR(20),
    timezone VARCHAR(50) DEFAULT 'Asia/Ho_Chi_Minh',
    language VARCHAR(10) DEFAULT 'vi',
    last_login TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- ========================================
-- 3. PROJECTS TABLE
-- ========================================

CREATE TABLE projects (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    name VARCHAR(255) NOT NULL,
    project_key VARCHAR(100) UNIQUE NOT NULL,
    owner_id UUID REFERENCES users(id) ON DELETE SET NULL,
    domain_whitelist TEXT[], -- Array of allowed domains
    settings JSONB DEFAULT '{
        "primary_color": "#137fec",
        "secondary_color": "#f6f7f8",
        "default_lang": "vi",
        "require_email": true,
        "require_phone": true,
        "require_name": true,
        "welcome_message": "Chào bạn! Chúng tôi có thể giúp gì cho bạn?",
        "offline_message": "Hiện tại chúng tôi đang offline. Vui lòng để lại tin nhắn.",
        "auto_assign": true,
        "show_agent_name": true,
        "show_agent_avatar": true,
        "widget_position": "bottom-right",
        "widget_size": "medium",
        "enable_file_upload": true,
        "enable_emoji": true,
        "enable_sound": true,
        "max_file_size": 10485760
    }'::jsonb,
    widget_script TEXT, -- Generated embed script
    is_active BOOLEAN DEFAULT true,
    plan_type VARCHAR(50) DEFAULT 'free', -- free, basic, pro, enterprise
    max_agents INTEGER DEFAULT 5,
    max_conversations_monthly INTEGER DEFAULT 1000,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- ========================================
-- 4. PROJECT_AGENTS TABLE
-- ========================================

CREATE TABLE project_agents (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    project_id UUID NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    agent_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    current_chat_count INTEGER DEFAULT 0,
    max_concurrent_chats INTEGER DEFAULT 5,
    status agent_status_type DEFAULT 'offline',
    auto_accept BOOLEAN DEFAULT true,
    joined_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    last_activity TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    UNIQUE(project_id, agent_id)
);

-- ========================================
-- 5. VISITORS TABLE
-- ========================================

CREATE TABLE visitors (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    project_id UUID NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    name VARCHAR(100),
    email VARCHAR(150),
    phone VARCHAR(20),
    ip_address INET,
    country VARCHAR(100),
    city VARCHAR(100),
    browser_info TEXT,
    device_type VARCHAR(50), -- desktop, mobile, tablet
    os_name VARCHAR(50),
    current_page TEXT,
    referrer TEXT,
    utm_source VARCHAR(100),
    utm_medium VARCHAR(100),
    utm_campaign VARCHAR(100),
    custom_fields JSONB DEFAULT '{}'::jsonb,
    first_seen TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    last_seen TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    total_visits INTEGER DEFAULT 1,
    total_conversations INTEGER DEFAULT 0
);

-- ========================================
-- 6. CONVERSATIONS TABLE
-- ========================================

CREATE TABLE conversations (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    project_id UUID NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    visitor_id UUID NOT NULL REFERENCES visitors(id) ON DELETE CASCADE,
    agent_id UUID REFERENCES users(id) ON DELETE SET NULL,
    status conv_status DEFAULT 'pending',
    subject VARCHAR(255),
    priority INTEGER DEFAULT 0, -- 0: normal, 1: high, 2: urgent
    is_unread_by_agent BOOLEAN DEFAULT true,
    is_unread_by_visitor BOOLEAN DEFAULT false,
    started_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    assigned_at TIMESTAMP WITH TIME ZONE,
    first_response_at TIMESTAMP WITH TIME ZONE,
    ended_at TIMESTAMP WITH TIME ZONE,
    duration_seconds INTEGER, -- Auto calculated
    message_count INTEGER DEFAULT 0,
    rating INTEGER CHECK (rating >= 1 AND rating <= 5),
    rating_comment TEXT,
    metadata JSONB DEFAULT '{}'::jsonb,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- ========================================
-- 7. MESSAGES TABLE
-- ========================================

CREATE TABLE messages (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    conversation_id UUID NOT NULL REFERENCES conversations(id) ON DELETE CASCADE,
    sender_id UUID REFERENCES users(id) ON DELETE SET NULL, -- NULL if visitor
    visitor_id UUID REFERENCES visitors(id) ON DELETE SET NULL, -- NULL if agent
    content TEXT NOT NULL,
    is_from_visitor BOOLEAN DEFAULT false,
    message_type message_type DEFAULT 'text',
    file_url TEXT,
    file_name VARCHAR(255),
    file_size INTEGER,
    file_type VARCHAR(100),
    is_read BOOLEAN DEFAULT false,
    read_at TIMESTAMP WITH TIME ZONE,
    metadata JSONB DEFAULT '{}'::jsonb,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- ========================================
-- 8. CANNED_RESPONSES TABLE
-- ========================================

CREATE TABLE canned_responses (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    project_id UUID NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    shortcut VARCHAR(50) NOT NULL,
    title VARCHAR(100) NOT NULL,
    content TEXT NOT NULL,
    category VARCHAR(50),
    is_active BOOLEAN DEFAULT true,
    usage_count INTEGER DEFAULT 0,
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    UNIQUE(project_id, shortcut)
);

-- ========================================
-- 9. TAGS TABLE
-- ========================================

CREATE TABLE tags (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    project_id UUID NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    tag_name VARCHAR(50) NOT NULL,
    color_code VARCHAR(7) DEFAULT '#137fec',
    description TEXT,
    is_active BOOLEAN DEFAULT true,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    UNIQUE(project_id, tag_name)
);

-- ========================================
-- 10. CONVERSATION_TAGS TABLE (Many-to-Many)
-- ========================================

CREATE TABLE conversation_tags (
    conversation_id UUID NOT NULL REFERENCES conversations(id) ON DELETE CASCADE,
    tag_id UUID NOT NULL REFERENCES tags(id) ON DELETE CASCADE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),
    PRIMARY KEY (conversation_id, tag_id)
);

-- ========================================
-- 11. NOTIFICATIONS TABLE
-- ========================================

CREATE TABLE notifications (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    user_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    project_id UUID REFERENCES projects(id) ON DELETE CASCADE,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    notification_type VARCHAR(50) DEFAULT 'info', -- info, warning, success, error
    link_to_conversation UUID REFERENCES conversations(id) ON DELETE SET NULL,
    is_read BOOLEAN DEFAULT false,
    read_at TIMESTAMP WITH TIME ZONE,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- ========================================
-- 12. AGENT_ACTIVITY_LOGS TABLE
-- ========================================

CREATE TABLE agent_activity_logs (
    id UUID PRIMARY KEY DEFAULT uuid_generate_v4(),
    agent_id UUID NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    project_id UUID REFERENCES projects(id) ON DELETE CASCADE,
    action_type activity_action NOT NULL,
    ip_address INET,
    user_agent TEXT,
    metadata JSONB DEFAULT '{}'::jsonb,
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW()
);

-- ========================================
-- INDEXES FOR PERFORMANCE
-- ========================================

-- Users indexes
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_active ON users(is_active);

-- Projects indexes
CREATE INDEX idx_projects_key ON projects(project_key);
CREATE INDEX idx_projects_owner ON projects(owner_id);
CREATE INDEX idx_projects_active ON projects(is_active);

-- Project Agents indexes
CREATE INDEX idx_project_agents_project ON project_agents(project_id);
CREATE INDEX idx_project_agents_agent ON project_agents(agent_id);
CREATE INDEX idx_project_agents_status ON project_agents(status);

-- Visitors indexes
CREATE INDEX idx_visitors_project ON visitors(project_id);
CREATE INDEX idx_visitors_email ON visitors(email);
CREATE INDEX idx_visitors_ip ON visitors(ip_address);
CREATE INDEX idx_visitors_last_seen ON visitors(last_seen DESC);

-- Conversations indexes
CREATE INDEX idx_conversations_project ON conversations(project_id);
CREATE INDEX idx_conversations_visitor ON conversations(visitor_id);
CREATE INDEX idx_conversations_agent ON conversations(agent_id);
CREATE INDEX idx_conversations_status ON conversations(status);
CREATE INDEX idx_conversations_created ON conversations(created_at DESC);
CREATE INDEX idx_conversations_updated ON conversations(updated_at DESC);
CREATE INDEX idx_conversations_project_status ON conversations(project_id, status);

-- Messages indexes
CREATE INDEX idx_messages_conversation ON messages(conversation_id);
CREATE INDEX idx_messages_created ON messages(created_at DESC);
CREATE INDEX idx_messages_sender ON messages(sender_id);
CREATE INDEX idx_messages_visitor ON messages(visitor_id);
CREATE INDEX idx_messages_is_read ON messages(is_read);

-- Canned Responses indexes
CREATE INDEX idx_canned_project ON canned_responses(project_id);
CREATE INDEX idx_canned_active ON canned_responses(is_active);

-- Tags indexes
CREATE INDEX idx_tags_project ON tags(project_id);

-- Notifications indexes
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_notifications_unread ON notifications(user_id, is_read);
CREATE INDEX idx_notifications_created ON notifications(created_at DESC);

-- Activity Logs indexes
CREATE INDEX idx_activity_agent ON agent_activity_logs(agent_id);
CREATE INDEX idx_activity_project ON agent_activity_logs(project_id);
CREATE INDEX idx_activity_created ON agent_activity_logs(created_at DESC);

-- ========================================
-- FUNCTIONS & TRIGGERS
-- ========================================

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Triggers for updated_at
CREATE TRIGGER update_users_updated_at BEFORE UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_projects_updated_at BEFORE UPDATE ON projects
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_conversations_updated_at BEFORE UPDATE ON conversations
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_canned_responses_updated_at BEFORE UPDATE ON canned_responses
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Function to update message count in conversations
CREATE OR REPLACE FUNCTION update_conversation_message_count()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        UPDATE conversations 
        SET message_count = message_count + 1,
            updated_at = NOW()
        WHERE id = NEW.conversation_id;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER update_message_count AFTER INSERT ON messages
    FOR EACH ROW EXECUTE FUNCTION update_conversation_message_count();

-- Function to update visitor total conversations
CREATE OR REPLACE FUNCTION update_visitor_conversation_count()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        UPDATE visitors 
        SET total_conversations = total_conversations + 1,
            last_seen = NOW()
        WHERE id = NEW.visitor_id;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER update_visitor_stats AFTER INSERT ON conversations
    FOR EACH ROW EXECUTE FUNCTION update_visitor_conversation_count();

-- Function to update agent current chat count
CREATE OR REPLACE FUNCTION update_agent_chat_count()
RETURNS TRIGGER AS $$
BEGIN
    IF TG_OP = 'INSERT' OR (TG_OP = 'UPDATE' AND NEW.status = 'open' AND OLD.status != 'open') THEN
        IF NEW.agent_id IS NOT NULL THEN
            UPDATE project_agents 
            SET current_chat_count = (
                SELECT COUNT(*) 
                FROM conversations 
                WHERE agent_id = NEW.agent_id 
                AND status IN ('open', 'pending')
            )
            WHERE agent_id = NEW.agent_id AND project_id = NEW.project_id;
        END IF;
    ELSIF TG_OP = 'UPDATE' AND NEW.status = 'closed' AND OLD.status != 'closed' THEN
        IF NEW.agent_id IS NOT NULL THEN
            UPDATE project_agents 
            SET current_chat_count = GREATEST(0, current_chat_count - 1)
            WHERE agent_id = NEW.agent_id AND project_id = NEW.project_id;
        END IF;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER update_agent_count AFTER INSERT OR UPDATE ON conversations
    FOR EACH ROW EXECUTE FUNCTION update_agent_chat_count();

-- ========================================
-- SEED DATA (Demo/Initial Data)
-- ========================================

-- 1. Create System Owner
INSERT INTO users (email, password_hash, full_name, role) VALUES
('admin@livechat.com', crypt('Admin@123', gen_salt('bf')), 'System Administrator', 'system_owner');

-- 2. Create Project Owners
INSERT INTO users (email, password_hash, full_name, role, phone) VALUES
('owner1@company.com', crypt('Owner@123', gen_salt('bf')), 'Nguyễn Văn Chủ', 'project_owner', '+84901234567'),
('owner2@company.com', crypt('Owner@123', gen_salt('bf')), 'Trần Thị Lan', 'project_owner', '+84902345678');

-- 3. Create Projects
INSERT INTO projects (name, project_key, owner_id, domain_whitelist, settings) VALUES
(
    'Shop Thời Trang GenZ',
    'GENZ-FASHION-2024',
    (SELECT id FROM users WHERE email = 'owner1@company.com'),
    ARRAY['genzfashion.com', 'www.genzfashion.com', 'localhost'],
    '{
        "primary_color": "#ff5722",
        "secondary_color": "#fff3e0",
        "default_lang": "vi",
        "require_email": true,
        "require_phone": true,
        "require_name": true,
        "welcome_message": "Chào bạn! GenZ Fashion sẵn sàng hỗ trợ bạn 24/7 ❤️",
        "offline_message": "Hiện shop đang offline. Để lại tin nhắn nhé!",
        "auto_assign": true,
        "show_agent_name": true,
        "show_agent_avatar": true,
        "widget_position": "bottom-right",
        "widget_size": "medium",
        "enable_file_upload": true,
        "enable_emoji": true,
        "enable_sound": true
    }'::jsonb
),
(
    'Công ty Phần mềm ABC',
    'ABC-SOFTWARE-2024',
    (SELECT id FROM users WHERE email = 'owner2@company.com'),
    ARRAY['abcsoftware.vn', 'www.abcsoftware.vn'],
    '{
        "primary_color": "#137fec",
        "secondary_color": "#f6f7f8",
        "default_lang": "vi",
        "require_email": true,
        "require_phone": false,
        "require_name": true,
        "welcome_message": "Xin chào! ABC Software hỗ trợ tư vấn miễn phí.",
        "offline_message": "Ngoài giờ làm việc. Vui lòng để lại thông tin!",
        "auto_assign": true,
        "show_agent_name": true,
        "show_agent_avatar": true
    }'::jsonb
);

-- 4. Create Agents
INSERT INTO users (email, password_hash, full_name, role, phone, avatar_url) VALUES
('agent1@genzfashion.com', crypt('Agent@123', gen_salt('bf')), 'Trần Thị Hoa', 'agent', '+84903456789', 'https://i.pravatar.cc/150?img=1'),
('agent2@genzfashion.com', crypt('Agent@123', gen_salt('bf')), 'Lê Văn Nam', 'agent', '+84904567890', 'https://i.pravatar.cc/150?img=2'),
('agent3@genzfashion.com', crypt('Agent@123', gen_salt('bf')), 'Phạm Thị Mai', 'agent', '+84905678901', 'https://i.pravatar.cc/150?img=3'),
('agent4@abcsoftware.vn', crypt('Agent@123', gen_salt('bf')), 'Hoàng Văn Bình', 'agent', '+84906789012', 'https://i.pravatar.cc/150?img=4'),
('agent5@abcsoftware.vn', crypt('Agent@123', gen_salt('bf')), 'Đỗ Thị Hương', 'agent', '+84907890123', 'https://i.pravatar.cc/150?img=5');

-- 5. Assign Agents to Projects
INSERT INTO project_agents (project_id, agent_id, status, max_concurrent_chats) VALUES
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    (SELECT id FROM users WHERE email = 'agent1@genzfashion.com'),
    'online',
    5
),
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    (SELECT id FROM users WHERE email = 'agent2@genzfashion.com'),
    'online',
    5
),
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    (SELECT id FROM users WHERE email = 'agent3@genzfashion.com'),
    'offline',
    3
),
(
    (SELECT id FROM projects WHERE project_key = 'ABC-SOFTWARE-2024'),
    (SELECT id FROM users WHERE email = 'agent4@abcsoftware.vn'),
    'online',
    8
),
(
    (SELECT id FROM projects WHERE project_key = 'ABC-SOFTWARE-2024'),
    (SELECT id FROM users WHERE email = 'agent5@abcsoftware.vn'),
    'busy',
    5
);

-- 6. Create Sample Visitors
INSERT INTO visitors (project_id, name, email, phone, ip_address, country, city, browser_info, device_type, os_name, current_page) VALUES
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    'Khách hàng A',
    'customer.a@gmail.com',
    '+84912345678',
    '118.70.128.1',
    'Vietnam',
    'Hồ Chí Minh',
    'Chrome 120.0.0',
    'mobile',
    'Android',
    'https://genzfashion.com/products/ao-thun'
),
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    'Nguyễn Văn B',
    'nguyen.van.b@yahoo.com',
    '+84923456789',
    '118.70.128.2',
    'Vietnam',
    'Hà Nội',
    'Safari 17.0',
    'desktop',
    'macOS',
    'https://genzfashion.com/checkout'
),
(
    (SELECT id FROM projects WHERE project_key = 'ABC-SOFTWARE-2024'),
    'Công ty XYZ',
    'contact@xyz.com',
    '+84934567890',
    '118.70.128.3',
    'Vietnam',
    'Đà Nẵng',
    'Firefox 121.0',
    'desktop',
    'Windows',
    'https://abcsoftware.vn/pricing'
);

-- 7. Create Sample Tags
INSERT INTO tags (project_id, tag_name, color_code, description) VALUES
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    'Hỏi giá',
    '#4CAF50',
    'Khách hàng hỏi về giá sản phẩm'
),
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    'Khiếu nại',
    '#F44336',
    'Khách hàng khiếu nại về sản phẩm/dịch vụ'
),
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    'Tư vấn',
    '#2196F3',
    'Tư vấn sản phẩm'
),
(
    (SELECT id FROM projects WHERE project_key = 'ABC-SOFTWARE-2024'),
    'Demo',
    '#FF9800',
    'Yêu cầu demo sản phẩm'
),
(
    (SELECT id FROM projects WHERE project_key = 'ABC-SOFTWARE-2024'),
    'Báo giá',
    '#9C27B0',
    'Yêu cầu báo giá dự án'
);

-- 8. Create Sample Conversations
INSERT INTO conversations (project_id, visitor_id, agent_id, status, subject, priority, started_at) VALUES
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    (SELECT id FROM visitors WHERE email = 'customer.a@gmail.com'),
    (SELECT id FROM users WHERE email = 'agent1@genzfashion.com'),
    'open',
    'Hỏi về áo thun size M',
    0,
    NOW() - INTERVAL '30 minutes'
),
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    (SELECT id FROM visitors WHERE email = 'nguyen.van.b@yahoo.com'),
    (SELECT id FROM users WHERE email = 'agent2@genzfashion.com'),
    'closed',
    'Thanh toán đơn hàng',
    1,
    NOW() - INTERVAL '2 hours'
),
(
    (SELECT id FROM projects WHERE project_key = 'ABC-SOFTWARE-2024'),
    (SELECT id FROM visitors WHERE email = 'contact@xyz.com'),
    (SELECT id FROM users WHERE email = 'agent4@abcsoftware.vn'),
    'open',
    'Tư vấn giải pháp CRM',
    2,
    NOW() - INTERVAL '15 minutes'
);

-- 9. Create Sample Messages
INSERT INTO messages (conversation_id, visitor_id, content, is_from_visitor, message_type, created_at) VALUES
(
    (SELECT id FROM conversations LIMIT 1 OFFSET 0),
    (SELECT id FROM visitors WHERE email = 'customer.a@gmail.com'),
    'Cho em hỏi áo thun này còn size M không ạ?',
    true,
    'text',
    NOW() - INTERVAL '30 minutes'
),
(
    (SELECT id FROM conversations LIMIT 1 OFFSET 0),
    NULL,
    'Dạ có ạ. Size M vẫn còn hàng bạn nhé!',
    false,
    'text',
    NOW() - INTERVAL '29 minutes'
);

-- Update sender_id for agent messages
UPDATE messages 
SET sender_id = (SELECT id FROM users WHERE email = 'agent1@genzfashion.com')
WHERE is_from_visitor = false 
AND conversation_id = (SELECT id FROM conversations LIMIT 1 OFFSET 0);

-- 10. Create Canned Responses
INSERT INTO canned_responses (project_id, shortcut, title, content, category, created_by) VALUES
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    '/chao',
    'Chào mừng',
    'Chào bạn! GenZ Fashion rất vui được hỗ trợ bạn. Bạn cần tư vấn gì không ạ?',
    'Greeting',
    (SELECT id FROM users WHERE email = 'agent1@genzfashion.com')
),
(
    (SELECT id FROM projects WHERE project_key = 'GENZ-FASHION-2024'),
    '/gia',
    'Hỏi giá',
    'Bạn cho mình biết sản phẩm cụ thể để mình báo giá chính xác nhất nhé!',
    'Sales',
    (SELECT id FROM users WHERE email = 'agent1@genzfashion.com')
),
(
    (SELECT id FROM projects WHERE project_key = 'ABC-SOFTWARE-2024'),
    '/demo',
    'Lịch demo',
    'Cảm ơn bạn quan tâm đến sản phẩm. Mình sẽ sắp xếp lịch demo cho bạn. Bạn tiện thời gian nào?',
    'Sales',
    (SELECT id FROM users WHERE email = 'agent4@abcsoftware.vn')
);

-- 11. Tag conversations
INSERT INTO conversation_tags (conversation_id, tag_id) VALUES
(
    (SELECT id FROM conversations LIMIT 1 OFFSET 0),
    (SELECT id FROM tags WHERE tag_name = 'Hỏi giá' LIMIT 1)
),
(
    (SELECT id FROM conversations LIMIT 1 OFFSET 2),
    (SELECT id FROM tags WHERE tag_name = 'Demo' LIMIT 1)
);

-- ========================================
-- USEFUL VIEWS FOR REPORTING
-- ========================================

-- View: Agent Performance
CREATE OR REPLACE VIEW agent_performance AS
SELECT 
    u.id as agent_id,
    u.full_name,
    u.email,
    pa.project_id,
    p.name as project_name,
    pa.status,
    pa.current_chat_count,
    COUNT(DISTINCT c.id) as total_conversations,
    COUNT(DISTINCT CASE WHEN c.status = 'closed' THEN c.id END) as closed_conversations,
    COUNT(DISTINCT CASE WHEN c.rating IS NOT NULL THEN c.id END) as rated_conversations,
    ROUND(AVG(c.rating), 2) as avg_rating,
    ROUND(AVG(EXTRACT(EPOCH FROM (c.ended_at - c.started_at))/60), 2) as avg_duration_minutes
FROM users u
JOIN project_agents pa ON u.id = pa.agent_id
JOIN projects p ON pa.project_id = p.id
LEFT JOIN conversations c ON c.agent_id = u.id AND c.project_id = pa.project_id
WHERE u.role = 'agent'
GROUP BY u.id, u.full_name, u.email, pa.project_id, p.name, pa.status, pa.current_chat_count;

-- View: Project Statistics
CREATE OR REPLACE VIEW project_statistics AS
SELECT 
    p.id,
    p.name,
    p.project_key,
    COUNT(DISTINCT pa.agent_id) as total_agents,
    COUNT(DISTINCT CASE WHEN pa.status = 'online' THEN pa.agent_id END) as online_agents,
    COUNT(DISTINCT v.id) as total_visitors,
    COUNT(DISTINCT c.id) as total_conversations,
    COUNT(DISTINCT CASE WHEN c.status = 'pending' THEN c.id END) as pending_conversations,
    COUNT(DISTINCT CASE WHEN c.status = 'open' THEN c.id END) as open_conversations,
    COUNT(DISTINCT CASE WHEN c.status = 'closed' THEN c.id END) as closed_conversations,
    ROUND(AVG(c.rating), 2) as avg_rating,
    COUNT(DISTINCT m.id) as total_messages
FROM projects p
LEFT JOIN project_agents pa ON p.id = pa.project_id
LEFT JOIN visitors v ON p.id = v.project_id
LEFT JOIN conversations c ON p.id = c.project_id
LEFT JOIN messages m ON c.id = m.conversation_id
WHERE p.is_active = true
GROUP BY p.id, p.name, p.project_key;

-- ========================================
-- COMPLETION MESSAGE
-- ========================================

DO $$
BEGIN
    RAISE NOTICE '========================================';
    RAISE NOTICE 'DATABASE SETUP COMPLETED SUCCESSFULLY!';
    RAISE NOTICE '========================================';
    RAISE NOTICE 'Default Accounts Created:';
    RAISE NOTICE '1. System Admin: admin@livechat.com / Admin@123';
    RAISE NOTICE '2. Project Owner 1: owner1@company.com / Owner@123';
    RAISE NOTICE '3. Project Owner 2: owner2@company.com / Owner@123';
    RAISE NOTICE '4. Agents: agent1-5@[domain].com / Agent@123';
    RAISE NOTICE '========================================';
    RAISE NOTICE 'Sample Projects:';
    RAISE NOTICE '1. Shop Thời Trang GenZ (Key: GENZ-FASHION-2024)';
    RAISE NOTICE '2. Công ty Phần mềm ABC (Key: ABC-SOFTWARE-2024)';
    RAISE NOTICE '========================================';
END $$;
