"""
Conversations API Endpoints
"""
from fastapi import APIRouter, Depends, HTTPException, Query
from sqlalchemy.orm import Session, joinedload
from sqlalchemy import func, desc, and_, or_
from typing import List, Optional
from uuid import UUID

from app.core.database import get_db
from app.api.auth import get_current_active_user
from app.models import (
    User, Conversation, Message, Visitor, ProjectAgent,
    ConversationStatus, Tag, conversation_tags
)
from app.schemas import (
    ConversationCreate, ConversationUpdate, ConversationResponse,
    ConversationDetailResponse, ConversationListResponse,
    MessageResponse, VisitorResponse, UserResponse, TagResponse
)

router = APIRouter(prefix="/conversations", tags=["Conversations"])

# ========================================
# ENDPOINTS
# ========================================

@router.get("", response_model=ConversationListResponse)
async def get_conversations(
    project_id: Optional[UUID] = None,
    status: Optional[ConversationStatus] = None,
    agent_id: Optional[UUID] = None,
    page: int = Query(1, ge=1),
    page_size: int = Query(20, ge=1, le=100),
    search: Optional[str] = None,
    current_user: User = Depends(get_current_active_user),
    db: Session = Depends(get_db)
):
    """
    Get list of conversations with pagination and filters
    """
    query = db.query(Conversation)
    
    # Apply filters
    if project_id:
        query = query.filter(Conversation.project_id == project_id)
    
    if status:
        query = query.filter(Conversation.status == status)
    
    if agent_id:
        query = query.filter(Conversation.agent_id == agent_id)
    
    # For agents, only show their assigned conversations
    if current_user.role.value == "agent":
        query = query.filter(Conversation.agent_id == current_user.id)
    
    # Search by subject or visitor name/email
    if search:
        query = query.join(Visitor).filter(
            or_(
                Conversation.subject.ilike(f"%{search}%"),
                Visitor.name.ilike(f"%{search}%"),
                Visitor.email.ilike(f"%{search}%")
            )
        )
    
    # Count total
    total = query.count()
    
    # Pagination
    offset = (page - 1) * page_size
    conversations = query.order_by(desc(Conversation.updated_at))\
        .offset(offset)\
        .limit(page_size)\
        .all()
    
    # Build detailed response
    conversation_details = []
    for conv in conversations:
        # Get last message
        last_message = db.query(Message)\
            .filter(Message.conversation_id == conv.id)\
            .order_by(desc(Message.created_at))\
            .first()
        
        # Get visitor
        visitor = db.query(Visitor).filter(Visitor.id == conv.visitor_id).first()
        
        # Get agent
        agent = db.query(User).filter(User.id == conv.agent_id).first() if conv.agent_id else None
        
        # Get tags
        tags = db.query(Tag).join(conversation_tags).filter(
            conversation_tags.c.conversation_id == conv.id
        ).all()
        
        conv_detail = ConversationDetailResponse(
            **ConversationResponse.from_orm(conv).dict(),
            visitor=VisitorResponse.from_orm(visitor) if visitor else None,
            agent=UserResponse.from_orm(agent) if agent else None,
            last_message=MessageResponse.from_orm(last_message) if last_message else None,
            tags=[TagResponse.from_orm(tag) for tag in tags]
        )
        conversation_details.append(conv_detail)
    
    return ConversationListResponse(
        total=total,
        page=page,
        page_size=page_size,
        data=conversation_details
    )


@router.get("/{conversation_id}", response_model=ConversationDetailResponse)
async def get_conversation(
    conversation_id: UUID,
    current_user: User = Depends(get_current_active_user),
    db: Session = Depends(get_db)
):
    """
    Get single conversation details
    """
    conversation = db.query(Conversation).filter(
        Conversation.id == conversation_id
    ).first()
    
    if not conversation:
        raise HTTPException(status_code=404, detail="Conversation not found")
    
    # Check permission
    if current_user.role.value == "agent" and conversation.agent_id != current_user.id:
        raise HTTPException(status_code=403, detail="Not authorized to access this conversation")
    
    # Get related data
    visitor = db.query(Visitor).filter(Visitor.id == conversation.visitor_id).first()
    agent = db.query(User).filter(User.id == conversation.agent_id).first() if conversation.agent_id else None
    last_message = db.query(Message).filter(Message.conversation_id == conversation_id)\
        .order_by(desc(Message.created_at)).first()
    tags = db.query(Tag).join(conversation_tags).filter(
        conversation_tags.c.conversation_id == conversation_id
    ).all()
    
    return ConversationDetailResponse(
        **ConversationResponse.from_orm(conversation).dict(),
        visitor=VisitorResponse.from_orm(visitor) if visitor else None,
        agent=UserResponse.from_orm(agent) if agent else None,
        last_message=MessageResponse.from_orm(last_message) if last_message else None,
        tags=[TagResponse.from_orm(tag) for tag in tags]
    )


@router.post("", response_model=ConversationResponse)
async def create_conversation(
    conversation_data: ConversationCreate,
    db: Session = Depends(get_db)
):
    """
    Create new conversation (usually from widget)
    """
    # Auto-assign agent if enabled
    agent_id = None
    project_settings = db.execute(
        "SELECT settings FROM projects WHERE id = :project_id",
        {"project_id": conversation_data.project_id}
    ).fetchone()
    
    if project_settings and project_settings[0].get('auto_assign', True):
        # Find agent with lowest current chat count
        available_agent = db.query(ProjectAgent)\
            .filter(
                and_(
                    ProjectAgent.project_id == conversation_data.project_id,
                    ProjectAgent.status == 'online',
                    ProjectAgent.current_chat_count < ProjectAgent.max_concurrent_chats
                )
            )\
            .order_by(ProjectAgent.current_chat_count)\
            .first()
        
        if available_agent:
            agent_id = available_agent.agent_id
    
    # Create conversation
    conversation = Conversation(
        project_id=conversation_data.project_id,
        visitor_id=conversation_data.visitor_id,
        agent_id=agent_id,
        subject=conversation_data.subject,
        priority=conversation_data.priority,
        status=ConversationStatus.OPEN if agent_id else ConversationStatus.PENDING
    )
    
    if agent_id:
        from datetime import datetime
        conversation.assigned_at = datetime.utcnow()
    
    db.add(conversation)
    db.commit()
    db.refresh(conversation)
    
    return ConversationResponse.from_orm(conversation)


@router.put("/{conversation_id}", response_model=ConversationResponse)
async def update_conversation(
    conversation_id: UUID,
    update_data: ConversationUpdate,
    current_user: User = Depends(get_current_active_user),
    db: Session = Depends(get_db)
):
    """
    Update conversation (assign agent, close, etc.)
    """
    conversation = db.query(Conversation).filter(
        Conversation.id == conversation_id
    ).first()
    
    if not conversation:
        raise HTTPException(status_code=404, detail="Conversation not found")
    
    # Update fields
    if update_data.agent_id is not None:
        conversation.agent_id = update_data.agent_id
        from datetime import datetime
        conversation.assigned_at = datetime.utcnow()
        if conversation.status == ConversationStatus.PENDING:
            conversation.status = ConversationStatus.OPEN
    
    if update_data.status is not None:
        conversation.status = update_data.status
        if update_data.status == ConversationStatus.CLOSED:
            from datetime import datetime
            conversation.ended_at = datetime.utcnow()
            if conversation.started_at:
                duration = (conversation.ended_at - conversation.started_at).total_seconds()
                conversation.duration_seconds = int(duration)
    
    if update_data.subject is not None:
        conversation.subject = update_data.subject
    
    if update_data.priority is not None:
        conversation.priority = update_data.priority
    
    if update_data.rating is not None:
        conversation.rating = update_data.rating
    
    if update_data.rating_comment is not None:
        conversation.rating_comment = update_data.rating_comment
    
    db.commit()
    db.refresh(conversation)
    
    return ConversationResponse.from_orm(conversation)


@router.get("/{conversation_id}/messages", response_model=List[MessageResponse])
async def get_conversation_messages(
    conversation_id: UUID,
    limit: int = Query(100, ge=1, le=500),
    offset: int = Query(0, ge=0),
    current_user: User = Depends(get_current_active_user),
    db: Session = Depends(get_db)
):
    """
    Get messages for a conversation
    """
    # Check conversation exists and user has access
    conversation = db.query(Conversation).filter(
        Conversation.id == conversation_id
    ).first()
    
    if not conversation:
        raise HTTPException(status_code=404, detail="Conversation not found")
    
    if current_user.role.value == "agent" and conversation.agent_id != current_user.id:
        raise HTTPException(status_code=403, detail="Not authorized")
    
    # Get messages
    messages = db.query(Message)\
        .filter(Message.conversation_id == conversation_id)\
        .order_by(Message.created_at)\
        .offset(offset)\
        .limit(limit)\
        .all()
    
    return [MessageResponse.from_orm(msg) for msg in messages]


@router.post("/{conversation_id}/assign")
async def assign_conversation(
    conversation_id: UUID,
    agent_id: UUID,
    current_user: User = Depends(get_current_active_user),
    db: Session = Depends(get_db)
):
    """
    Manually assign conversation to agent
    """
    conversation = db.query(Conversation).filter(
        Conversation.id == conversation_id
    ).first()
    
    if not conversation:
        raise HTTPException(status_code=404, detail="Conversation not found")
    
    # Check if agent is available
    agent = db.query(ProjectAgent).filter(
        and_(
            ProjectAgent.agent_id == agent_id,
            ProjectAgent.project_id == conversation.project_id
        )
    ).first()
    
    if not agent:
        raise HTTPException(status_code=404, detail="Agent not found in this project")
    
    # Assign
    from datetime import datetime
    conversation.agent_id = agent_id
    conversation.assigned_at = datetime.utcnow()
    conversation.status = ConversationStatus.OPEN
    
    db.commit()
    
    return {"message": "Conversation assigned successfully"}
