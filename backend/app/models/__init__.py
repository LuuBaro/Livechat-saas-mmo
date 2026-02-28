"""
SQLAlchemy Models - Mapping to PostgreSQL Database
"""
from sqlalchemy import (
    Column, String, Integer, Boolean, DateTime, Text, 
    ForeignKey, Table, ARRAY, Enum as SQLEnum, CheckConstraint,
    func, Index
)
from sqlalchemy.dialects.postgresql import UUID, INET, JSONB
from sqlalchemy.orm import relationship
from app.core.database import Base
import enum
import uuid
from datetime import datetime

# ========================================
# ENUMS
# ========================================

class UserRole(str, enum.Enum):
    SYSTEM_OWNER = "system_owner"
    PROJECT_OWNER = "project_owner"
    AGENT = "agent"

class ConversationStatus(str, enum.Enum):
    PENDING = "pending"
    OPEN = "open"
    CLOSED = "closed"

class AgentStatus(str, enum.Enum):
    ONLINE = "online"
    OFFLINE = "offline"
    BUSY = "busy"

class MessageType(str, enum.Enum):
    TEXT = "text"
    IMAGE = "image"
    FILE = "file"
    SYSTEM = "system"

class ActivityAction(str, enum.Enum):
    LOGIN = "login"
    LOGOUT = "logout"
    GO_ONLINE = "go_online"
    GO_OFFLINE = "go_offline"
    GO_BUSY = "go_busy"

# ========================================
# ASSOCIATION TABLES
# ========================================

conversation_tags = Table(
    'conversation_tags',
    Base.metadata,
    Column('conversation_id', UUID(as_uuid=True), ForeignKey('conversations.id', ondelete='CASCADE'), primary_key=True),
    Column('tag_id', UUID(as_uuid=True), ForeignKey('tags.id', ondelete='CASCADE'), primary_key=True),
    Column('created_at', DateTime(timezone=True), server_default=func.now())
)

# ========================================
# MODELS
# ========================================

class User(Base):
    __tablename__ = "users"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    email = Column(String(255), unique=True, nullable=False, index=True)
    password_hash = Column(Text, nullable=False)
    full_name = Column(String(100), nullable=False)
    avatar_url = Column(Text)
    role = Column(SQLEnum(UserRole), default=UserRole.AGENT, index=True)
    is_active = Column(Boolean, default=True, index=True)
    phone = Column(String(20))
    timezone = Column(String(50), default='Asia/Ho_Chi_Minh')
    language = Column(String(10), default='vi')
    last_login = Column(DateTime(timezone=True))
    created_at = Column(DateTime(timezone=True), server_default=func.now())
    updated_at = Column(DateTime(timezone=True), server_default=func.now(), onupdate=func.now())
    
    # Relationships
    owned_projects = relationship("Project", back_populates="owner", foreign_keys="Project.owner_id")
    project_assignments = relationship("ProjectAgent", back_populates="agent")
    conversations = relationship("Conversation", back_populates="agent", foreign_keys="Conversation.agent_id")
    messages = relationship("Message", back_populates="sender", foreign_keys="Message.sender_id")
    notifications = relationship("Notification", back_populates="user")
    activity_logs = relationship("AgentActivityLog", back_populates="agent")
    canned_responses = relationship("CannedResponse", back_populates="creator")


class Project(Base):
    __tablename__ = "projects"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    name = Column(String(255), nullable=False)
    project_key = Column(String(100), unique=True, nullable=False, index=True)
    owner_id = Column(UUID(as_uuid=True), ForeignKey('users.id', ondelete='SET NULL'))
    domain_whitelist = Column(ARRAY(Text))
    settings = Column(JSONB, default={})
    widget_script = Column(Text)
    is_active = Column(Boolean, default=True, index=True)
    plan_type = Column(String(50), default='free')
    max_agents = Column(Integer, default=5)
    max_conversations_monthly = Column(Integer, default=1000)
    created_at = Column(DateTime(timezone=True), server_default=func.now())
    updated_at = Column(DateTime(timezone=True), server_default=func.now(), onupdate=func.now())
    
    # Relationships
    owner = relationship("User", back_populates="owned_projects", foreign_keys=[owner_id])
    agents = relationship("ProjectAgent", back_populates="project")
    visitors = relationship("Visitor", back_populates="project")
    conversations = relationship("Conversation", back_populates="project")
    tags = relationship("Tag", back_populates="project")
    canned_responses = relationship("CannedResponse", back_populates="project")
    notifications = relationship("Notification", back_populates="project")
    activity_logs = relationship("AgentActivityLog", back_populates="project")


class ProjectAgent(Base):
    __tablename__ = "project_agents"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    project_id = Column(UUID(as_uuid=True), ForeignKey('projects.id', ondelete='CASCADE'), nullable=False, index=True)
    agent_id = Column(UUID(as_uuid=True), ForeignKey('users.id', ondelete='CASCADE'), nullable=False, index=True)
    current_chat_count = Column(Integer, default=0)
    max_concurrent_chats = Column(Integer, default=5)
    status = Column(SQLEnum(AgentStatus), default=AgentStatus.OFFLINE, index=True)
    auto_accept = Column(Boolean, default=True)
    joined_at = Column(DateTime(timezone=True), server_default=func.now())
    last_activity = Column(DateTime(timezone=True), server_default=func.now())
    
    # Relationships
    project = relationship("Project", back_populates="agents")
    agent = relationship("User", back_populates="project_assignments")
    
    __table_args__ = (
        Index('idx_project_agent_unique', 'project_id', 'agent_id', unique=True),
    )


class Visitor(Base):
    __tablename__ = "visitors"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    project_id = Column(UUID(as_uuid=True), ForeignKey('projects.id', ondelete='CASCADE'), nullable=False, index=True)
    name = Column(String(100))
    email = Column(String(150), index=True)
    phone = Column(String(20))
    ip_address = Column(INET, index=True)
    country = Column(String(100))
    city = Column(String(100))
    browser_info = Column(Text)
    device_type = Column(String(50))
    os_name = Column(String(50))
    current_page = Column(Text)
    referrer = Column(Text)
    utm_source = Column(String(100))
    utm_medium = Column(String(100))
    utm_campaign = Column(String(100))
    custom_fields = Column(JSONB, default={})
    first_seen = Column(DateTime(timezone=True), server_default=func.now())
    last_seen = Column(DateTime(timezone=True), server_default=func.now(), index=True)
    total_visits = Column(Integer, default=1)
    total_conversations = Column(Integer, default=0)
    
    # Relationships
    project = relationship("Project", back_populates="visitors")
    conversations = relationship("Conversation", back_populates="visitor")
    messages = relationship("Message", back_populates="visitor_sender")


class Conversation(Base):
    __tablename__ = "conversations"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    project_id = Column(UUID(as_uuid=True), ForeignKey('projects.id', ondelete='CASCADE'), nullable=False, index=True)
    visitor_id = Column(UUID(as_uuid=True), ForeignKey('visitors.id', ondelete='CASCADE'), nullable=False, index=True)
    agent_id = Column(UUID(as_uuid=True), ForeignKey('users.id', ondelete='SET NULL'), index=True)
    status = Column(SQLEnum(ConversationStatus), default=ConversationStatus.PENDING, index=True)
    subject = Column(String(255))
    priority = Column(Integer, default=0)
    is_unread_by_agent = Column(Boolean, default=True)
    is_unread_by_visitor = Column(Boolean, default=False)
    started_at = Column(DateTime(timezone=True), server_default=func.now())
    assigned_at = Column(DateTime(timezone=True))
    first_response_at = Column(DateTime(timezone=True))
    ended_at = Column(DateTime(timezone=True))
    duration_seconds = Column(Integer)
    message_count = Column(Integer, default=0)
    rating = Column(Integer, CheckConstraint('rating >= 1 AND rating <= 5'))
    rating_comment = Column(Text)
    metadata = Column(JSONB, default={})
    created_at = Column(DateTime(timezone=True), server_default=func.now(), index=True)
    updated_at = Column(DateTime(timezone=True), server_default=func.now(), onupdate=func.now(), index=True)
    
    # Relationships
    project = relationship("Project", back_populates="conversations")
    visitor = relationship("Visitor", back_populates="conversations")
    agent = relationship("User", back_populates="conversations", foreign_keys=[agent_id])
    messages = relationship("Message", back_populates="conversation", cascade="all, delete-orphan")
    tags = relationship("Tag", secondary=conversation_tags, back_populates="conversations")
    
    __table_args__ = (
        Index('idx_conv_project_status', 'project_id', 'status'),
    )


class Message(Base):
    __tablename__ = "messages"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    conversation_id = Column(UUID(as_uuid=True), ForeignKey('conversations.id', ondelete='CASCADE'), nullable=False, index=True)
    sender_id = Column(UUID(as_uuid=True), ForeignKey('users.id', ondelete='SET NULL'))
    visitor_id = Column(UUID(as_uuid=True), ForeignKey('visitors.id', ondelete='SET NULL'))
    content = Column(Text, nullable=False)
    is_from_visitor = Column(Boolean, default=False)
    message_type = Column(SQLEnum(MessageType), default=MessageType.TEXT)
    file_url = Column(Text)
    file_name = Column(String(255))
    file_size = Column(Integer)
    file_type = Column(String(100))
    is_read = Column(Boolean, default=False, index=True)
    read_at = Column(DateTime(timezone=True))
    metadata = Column(JSONB, default={})
    created_at = Column(DateTime(timezone=True), server_default=func.now(), index=True)
    
    # Relationships
    conversation = relationship("Conversation", back_populates="messages")
    sender = relationship("User", back_populates="messages", foreign_keys=[sender_id])
    visitor_sender = relationship("Visitor", back_populates="messages", foreign_keys=[visitor_id])


class CannedResponse(Base):
    __tablename__ = "canned_responses"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    project_id = Column(UUID(as_uuid=True), ForeignKey('projects.id', ondelete='CASCADE'), nullable=False, index=True)
    shortcut = Column(String(50), nullable=False)
    title = Column(String(100), nullable=False)
    content = Column(Text, nullable=False)
    category = Column(String(50))
    is_active = Column(Boolean, default=True, index=True)
    usage_count = Column(Integer, default=0)
    created_by = Column(UUID(as_uuid=True), ForeignKey('users.id', ondelete='SET NULL'))
    created_at = Column(DateTime(timezone=True), server_default=func.now())
    updated_at = Column(DateTime(timezone=True), server_default=func.now(), onupdate=func.now())
    
    # Relationships
    project = relationship("Project", back_populates="canned_responses")
    creator = relationship("User", back_populates="canned_responses")
    
    __table_args__ = (
        Index('idx_canned_project_shortcut', 'project_id', 'shortcut', unique=True),
    )


class Tag(Base):
    __tablename__ = "tags"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    project_id = Column(UUID(as_uuid=True), ForeignKey('projects.id', ondelete='CASCADE'), nullable=False, index=True)
    tag_name = Column(String(50), nullable=False)
    color_code = Column(String(7), default='#137fec')
    description = Column(Text)
    is_active = Column(Boolean, default=True)
    created_at = Column(DateTime(timezone=True), server_default=func.now())
    
    # Relationships
    project = relationship("Project", back_populates="tags")
    conversations = relationship("Conversation", secondary=conversation_tags, back_populates="tags")
    
    __table_args__ = (
        Index('idx_tag_project_name', 'project_id', 'tag_name', unique=True),
    )


class Notification(Base):
    __tablename__ = "notifications"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    user_id = Column(UUID(as_uuid=True), ForeignKey('users.id', ondelete='CASCADE'), nullable=False, index=True)
    project_id = Column(UUID(as_uuid=True), ForeignKey('projects.id', ondelete='CASCADE'))
    title = Column(String(255), nullable=False)
    content = Column(Text, nullable=False)
    notification_type = Column(String(50), default='info')
    link_to_conversation = Column(UUID(as_uuid=True), ForeignKey('conversations.id', ondelete='SET NULL'))
    is_read = Column(Boolean, default=False)
    read_at = Column(DateTime(timezone=True))
    created_at = Column(DateTime(timezone=True), server_default=func.now(), index=True)
    
    # Relationships
    user = relationship("User", back_populates="notifications")
    project = relationship("Project", back_populates="notifications")
    
    __table_args__ = (
        Index('idx_notification_user_read', 'user_id', 'is_read'),
    )


class AgentActivityLog(Base):
    __tablename__ = "agent_activity_logs"
    
    id = Column(UUID(as_uuid=True), primary_key=True, default=uuid.uuid4)
    agent_id = Column(UUID(as_uuid=True), ForeignKey('users.id', ondelete='CASCADE'), nullable=False, index=True)
    project_id = Column(UUID(as_uuid=True), ForeignKey('projects.id', ondelete='CASCADE'), index=True)
    action_type = Column(SQLEnum(ActivityAction), nullable=False)
    ip_address = Column(INET)
    user_agent = Column(Text)
    metadata = Column(JSONB, default={})
    created_at = Column(DateTime(timezone=True), server_default=func.now(), index=True)
    
    # Relationships
    agent = relationship("User", back_populates="activity_logs")
    project = relationship("Project", back_populates="activity_logs")
