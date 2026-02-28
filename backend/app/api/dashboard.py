"""
Dashboard & Statistics API Endpoints
"""
from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session
from sqlalchemy import func, and_, case
from typing import List
from uuid import UUID
from datetime import datetime, timedelta

from app.core.database import get_db
from app.api.auth import get_current_active_user
from app.models import (
    User, Project, Conversation, Message, Visitor, 
    ProjectAgent, ConversationStatus, AgentStatus
)
from app.schemas import (
    DashboardStats, AgentPerformance, ProjectDetailResponse
)

router = APIRouter(prefix="/dashboard", tags=["Dashboard"])

@router.get("/stats/{project_id}", response_model=DashboardStats)
async def get_dashboard_stats(
    project_id: UUID,
    days: int = 30,
    current_user: User = Depends(get_current_active_user),
    db: Session = Depends(get_db)
):
    """
    Get dashboard statistics for a project
    """
    # Date range
    start_date = datetime.utcnow() - timedelta(days=days)
    
    # Total conversations
    total_conversations = db.query(func.count(Conversation.id))\
        .filter(
            Conversation.project_id == project_id,
            Conversation.created_at >= start_date
        ).scalar()
    
    # Conversations by status
    pending_conversations = db.query(func.count(Conversation.id))\
        .filter(
            Conversation.project_id == project_id,
            Conversation.status == ConversationStatus.PENDING
        ).scalar()
    
    open_conversations = db.query(func.count(Conversation.id))\
        .filter(
            Conversation.project_id == project_id,
            Conversation.status == ConversationStatus.OPEN
        ).scalar()
    
    closed_conversations = db.query(func.count(Conversation.id))\
        .filter(
            Conversation.project_id == project_id,
            Conversation.status == ConversationStatus.CLOSED,
            Conversation.created_at >= start_date
        ).scalar()
    
    # Total visitors
    total_visitors = db.query(func.count(Visitor.id))\
        .filter(
            Visitor.project_id == project_id,
            Visitor.last_seen >= start_date
        ).scalar()
    
    # Total messages
    total_messages = db.query(func.count(Message.id))\
        .join(Conversation)\
        .filter(
            Conversation.project_id == project_id,
            Message.created_at >= start_date
        ).scalar()
    
    # Agent stats
    online_agents = db.query(func.count(ProjectAgent.id))\
        .filter(
            ProjectAgent.project_id == project_id,
            ProjectAgent.status == AgentStatus.ONLINE
        ).scalar()
    
    offline_agents = db.query(func.count(ProjectAgent.id))\
        .filter(
            ProjectAgent.project_id == project_id,
            ProjectAgent.status == AgentStatus.OFFLINE
        ).scalar()
    
    # Average response time (in seconds)
    avg_response = db.query(
        func.avg(
            func.extract('epoch', Conversation.first_response_at - Conversation.started_at)
        )
    ).filter(
        Conversation.project_id == project_id,
        Conversation.first_response_at.isnot(None),
        Conversation.created_at >= start_date
    ).scalar()
    
    # Average rating
    avg_rating = db.query(func.avg(Conversation.rating))\
        .filter(
            Conversation.project_id == project_id,
            Conversation.rating.isnot(None),
            Conversation.created_at >= start_date
        ).scalar()
    
    return DashboardStats(
        total_conversations=total_conversations or 0,
        pending_conversations=pending_conversations or 0,
        open_conversations=open_conversations or 0,
        closed_conversations=closed_conversations or 0,
        total_visitors=total_visitors or 0,
        total_messages=total_messages or 0,
        online_agents=online_agents or 0,
        offline_agents=offline_agents or 0,
        avg_response_time=float(avg_response) if avg_response else None,
        avg_rating=float(avg_rating) if avg_rating else None
    )


@router.get("/agents/{project_id}", response_model=List[AgentPerformance])
async def get_agent_performance(
    project_id: UUID,
    days: int = 30,
    current_user: User = Depends(get_current_active_user),
    db: Session = Depends(get_db)
):
    """
    Get agent performance statistics
    """
    start_date = datetime.utcnow() - timedelta(days=days)
    
    # Query agent performance
    results = db.query(
        User.id,
        User.full_name,
        User.email,
        ProjectAgent.status,
        ProjectAgent.current_chat_count,
        func.count(Conversation.id).label('total_conversations'),
        func.count(
            case((Conversation.status == ConversationStatus.CLOSED, 1))
        ).label('closed_conversations'),
        func.round(func.avg(Conversation.rating), 2).label('avg_rating'),
        func.round(
            func.avg(
                func.extract('epoch', Conversation.ended_at - Conversation.started_at) / 60
            ), 2
        ).label('avg_duration_minutes')
    ).join(
        ProjectAgent, User.id == ProjectAgent.agent_id
    ).outerjoin(
        Conversation,
        and_(
            Conversation.agent_id == User.id,
            Conversation.created_at >= start_date
        )
    ).filter(
        ProjectAgent.project_id == project_id
    ).group_by(
        User.id,
        User.full_name,
        User.email,
        ProjectAgent.status,
        ProjectAgent.current_chat_count
    ).all()
    
    # Build response
    performance_list = []
    for row in results:
        performance_list.append(AgentPerformance(
            agent_id=row[0],
            full_name=row[1],
            email=row[2],
            status=row[3],
            current_chat_count=row[4],
            total_conversations=row[5] or 0,
            closed_conversations=row[6] or 0,
            avg_rating=float(row[7]) if row[7] else None,
            avg_duration_minutes=float(row[8]) if row[8] else None
        ))
    
    return performance_list


@router.get("/project/{project_id}", response_model=ProjectDetailResponse)
async def get_project_details(
    project_id: UUID,
    current_user: User = Depends(get_current_active_user),
    db: Session = Depends(get_db)
):
    """
    Get detailed project information with statistics
    """
    project = db.query(Project).filter(Project.id == project_id).first()
    
    if not project:
        raise HTTPException(status_code=404, detail="Project not found")
    
    # Get statistics
    total_agents = db.query(func.count(ProjectAgent.id))\
        .filter(ProjectAgent.project_id == project_id).scalar()
    
    online_agents = db.query(func.count(ProjectAgent.id))\
        .filter(
            ProjectAgent.project_id == project_id,
            ProjectAgent.status == AgentStatus.ONLINE
        ).scalar()
    
    total_visitors = db.query(func.count(Visitor.id))\
        .filter(Visitor.project_id == project_id).scalar()
    
    total_conversations = db.query(func.count(Conversation.id))\
        .filter(Conversation.project_id == project_id).scalar()
    
    pending_conversations = db.query(func.count(Conversation.id))\
        .filter(
            Conversation.project_id == project_id,
            Conversation.status == ConversationStatus.PENDING
        ).scalar()
    
    from app.schemas import ProjectResponse
    
    return ProjectDetailResponse(
        **ProjectResponse.from_orm(project).dict(),
        total_agents=total_agents or 0,
        online_agents=online_agents or 0,
        total_visitors=total_visitors or 0,
        total_conversations=total_conversations or 0,
        pending_conversations=pending_conversations or 0
    )
