"""
Pydantic Schemas for Request/Response validation
"""
from pydantic import BaseModel, EmailStr, Field, validator
from typing import Optional, List, Dict, Any
from datetime import datetime
from uuid import UUID
from enum import Enum

# ========================================
# ENUMS
# ========================================

class UserRole(str, Enum):
    SYSTEM_OWNER = "system_owner"
    PROJECT_OWNER = "project_owner"
    AGENT = "agent"

class ConversationStatus(str, Enum):
    PENDING = "pending"
    OPEN = "open"
    CLOSED = "closed"

class AgentStatus(str, Enum):
    ONLINE = "online"
    OFFLINE = "offline"
    BUSY = "busy"

class MessageType(str, Enum):
    TEXT = "text"
    IMAGE = "image"
    FILE = "file"
    SYSTEM = "system"

# ========================================
# AUTH SCHEMAS
# ========================================

class LoginRequest(BaseModel):
    email: EmailStr
    password: str

class LoginResponse(BaseModel):
    access_token: str
    token_type: str = "bearer"
    user: 'UserResponse'

class TokenPayload(BaseModel):
    sub: str  # user_id
    email: str
    role: UserRole
    exp: datetime

# ========================================
# USER SCHEMAS
# ========================================

class UserBase(BaseModel):
    email: EmailStr
    full_name: str
    phone: Optional[str] = None
    avatar_url: Optional[str] = None
    timezone: str = "Asia/Ho_Chi_Minh"
    language: str = "vi"

class UserCreate(UserBase):
    password: str
    role: UserRole = UserRole.AGENT

class UserUpdate(BaseModel):
    full_name: Optional[str] = None
    phone: Optional[str] = None
    avatar_url: Optional[str] = None
    timezone: Optional[str] = None
    language: Optional[str] = None
    is_active: Optional[bool] = None

class UserResponse(UserBase):
    id: UUID
    role: UserRole
    is_active: bool
    last_login: Optional[datetime]
    created_at: datetime
    
    class Config:
        from_attributes = True

# ========================================
# PROJECT SCHEMAS
# ========================================

class ProjectBase(BaseModel):
    name: str
    domain_whitelist: Optional[List[str]] = []
    settings: Optional[Dict[str, Any]] = {}

class ProjectCreate(ProjectBase):
    project_key: str
    owner_id: UUID

class ProjectUpdate(BaseModel):
    name: Optional[str] = None
    domain_whitelist: Optional[List[str]] = None
    settings: Optional[Dict[str, Any]] = None
    is_active: Optional[bool] = None

class ProjectResponse(ProjectBase):
    id: UUID
    project_key: str
    owner_id: Optional[UUID]
    is_active: bool
    plan_type: str
    max_agents: int
    created_at: datetime
    
    class Config:
        from_attributes = True

class ProjectDetailResponse(ProjectResponse):
    total_agents: int = 0
    online_agents: int = 0
    total_visitors: int = 0
    total_conversations: int = 0
    pending_conversations: int = 0

# ========================================
# VISITOR SCHEMAS
# ========================================

class VisitorBase(BaseModel):
    name: Optional[str] = None
    email: Optional[str] = None
    phone: Optional[str] = None
    current_page: Optional[str] = None
    custom_fields: Optional[Dict[str, Any]] = {}

class VisitorCreate(VisitorBase):
    project_id: UUID
    ip_address: Optional[str] = None
    country: Optional[str] = None
    city: Optional[str] = None
    browser_info: Optional[str] = None
    device_type: Optional[str] = None
    os_name: Optional[str] = None
    referrer: Optional[str] = None
    utm_source: Optional[str] = None
    utm_medium: Optional[str] = None
    utm_campaign: Optional[str] = None

class VisitorResponse(VisitorBase):
    id: UUID
    project_id: UUID
    ip_address: Optional[str]
    country: Optional[str]
    city: Optional[str]
    device_type: Optional[str]
    first_seen: datetime
    last_seen: datetime
    total_visits: int
    total_conversations: int
    
    class Config:
        from_attributes = True

# ========================================
# CONVERSATION SCHEMAS
# ========================================

class ConversationBase(BaseModel):
    subject: Optional[str] = None
    priority: int = 0

class ConversationCreate(ConversationBase):
    project_id: UUID
    visitor_id: UUID

class ConversationUpdate(BaseModel):
    agent_id: Optional[UUID] = None
    status: Optional[ConversationStatus] = None
    subject: Optional[str] = None
    priority: Optional[int] = None
    rating: Optional[int] = None
    rating_comment: Optional[str] = None

class ConversationResponse(ConversationBase):
    id: UUID
    project_id: UUID
    visitor_id: UUID
    agent_id: Optional[UUID]
    status: ConversationStatus
    is_unread_by_agent: bool
    is_unread_by_visitor: bool
    started_at: datetime
    message_count: int
    rating: Optional[int]
    created_at: datetime
    updated_at: datetime
    
    class Config:
        from_attributes = True

class ConversationDetailResponse(ConversationResponse):
    visitor: Optional[VisitorResponse]
    agent: Optional[UserResponse]
    last_message: Optional['MessageResponse']
    tags: List['TagResponse'] = []

# ========================================
# MESSAGE SCHEMAS
# ========================================

class MessageBase(BaseModel):
    content: str
    message_type: MessageType = MessageType.TEXT

class MessageCreate(MessageBase):
    conversation_id: UUID
    is_from_visitor: bool = False
    sender_id: Optional[UUID] = None
    visitor_id: Optional[UUID] = None
    file_url: Optional[str] = None
    file_name: Optional[str] = None
    file_size: Optional[int] = None
    file_type: Optional[str] = None

class MessageResponse(MessageBase):
    id: UUID
    conversation_id: UUID
    sender_id: Optional[UUID]
    visitor_id: Optional[UUID]
    is_from_visitor: bool
    file_url: Optional[str]
    file_name: Optional[str]
    is_read: bool
    created_at: datetime
    
    class Config:
        from_attributes = True

# ========================================
# TAG SCHEMAS
# ========================================

class TagBase(BaseModel):
    tag_name: str
    color_code: str = "#137fec"
    description: Optional[str] = None

class TagCreate(TagBase):
    project_id: UUID

class TagResponse(TagBase):
    id: UUID
    project_id: UUID
    is_active: bool
    created_at: datetime
    
    class Config:
        from_attributes = True

# ========================================
# CANNED RESPONSE SCHEMAS
# ========================================

class CannedResponseBase(BaseModel):
    shortcut: str
    title: str
    content: str
    category: Optional[str] = None

class CannedResponseCreate(CannedResponseBase):
    project_id: UUID

class CannedResponseResponse(CannedResponseBase):
    id: UUID
    project_id: UUID
    is_active: bool
    usage_count: int
    created_at: datetime
    
    class Config:
        from_attributes = True

# ========================================
# PROJECT AGENT SCHEMAS
# ========================================

class ProjectAgentCreate(BaseModel):
    project_id: UUID
    agent_id: UUID
    max_concurrent_chats: int = 5

class ProjectAgentUpdate(BaseModel):
    status: Optional[AgentStatus] = None
    max_concurrent_chats: Optional[int] = None
    auto_accept: Optional[bool] = None

class ProjectAgentResponse(BaseModel):
    id: UUID
    project_id: UUID
    agent_id: UUID
    status: AgentStatus
    current_chat_count: int
    max_concurrent_chats: int
    auto_accept: bool
    joined_at: datetime
    
    class Config:
        from_attributes = True

class AgentWithStatsResponse(UserResponse):
    status: AgentStatus
    current_chat_count: int
    max_concurrent_chats: int
    total_conversations: int = 0
    closed_conversations: int = 0
    avg_rating: Optional[float] = None

# ========================================
# NOTIFICATION SCHEMAS
# ========================================

class NotificationCreate(BaseModel):
    user_id: UUID
    project_id: Optional[UUID] = None
    title: str
    content: str
    notification_type: str = "info"
    link_to_conversation: Optional[UUID] = None

class NotificationResponse(BaseModel):
    id: UUID
    user_id: UUID
    title: str
    content: str
    notification_type: str
    is_read: bool
    created_at: datetime
    
    class Config:
        from_attributes = True

# ========================================
# STATISTICS SCHEMAS
# ========================================

class DashboardStats(BaseModel):
    total_conversations: int = 0
    pending_conversations: int = 0
    open_conversations: int = 0
    closed_conversations: int = 0
    total_visitors: int = 0
    total_messages: int = 0
    online_agents: int = 0
    offline_agents: int = 0
    avg_response_time: Optional[float] = None
    avg_rating: Optional[float] = None

class AgentPerformance(BaseModel):
    agent_id: UUID
    full_name: str
    email: str
    status: AgentStatus
    total_conversations: int
    closed_conversations: int
    avg_rating: Optional[float]
    avg_duration_minutes: Optional[float]
    current_chat_count: int

class ConversationListResponse(BaseModel):
    total: int
    page: int
    page_size: int
    data: List[ConversationDetailResponse]

# Update forward references
ConversationDetailResponse.model_rebuild()
LoginResponse.model_rebuild()
