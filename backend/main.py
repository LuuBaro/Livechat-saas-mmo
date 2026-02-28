"""
Live Chat SaaS - Main Application Entry Point
FastAPI + Socket.IO Backend
"""
from fastapi import FastAPI, Request
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
from fastapi.staticfiles import StaticFiles
import socketio
import os
from loguru import logger

from app.core.config import settings
from app.core.database import engine, Base
from app.api import auth, conversations, dashboard

# ========================================
# CREATE FASTAPI APP
# ========================================

app = FastAPI(
    title=settings.APP_NAME,
    description="Multi-tenant Live Chat SaaS Platform",
    version="1.0.0",
    debug=settings.APP_DEBUG
)

# ========================================
# CORS MIDDLEWARE
# ========================================

app.add_middleware(
    CORSMiddleware,
    allow_origins=settings.CORS_ORIGINS + ["*"],  # Allow all origins in development
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

# ========================================
# SOCKET.IO SERVER
# ========================================

sio = socketio.AsyncServer(
    async_mode='asgi',
    cors_allowed_origins='*',
    logger=True,
    engineio_logger=True
)

socket_app = socketio.ASGIApp(
    sio,
    other_asgi_app=app
)

# ========================================
# SOCKET.IO EVENTS
# ========================================

@sio.event
async def connect(sid, environ):
    """Handle client connection"""
    logger.info(f"Client connected: {sid}")
    await sio.emit('connection_established', {'sid': sid}, room=sid)

@sio.event
async def disconnect(sid):
    """Handle client disconnection"""
    logger.info(f"Client disconnected: {sid}")

@sio.event
async def join_room(sid, data):
    """Join a conversation room"""
    room = data.get('room')
    if room:
        sio.enter_room(sid, room)
        logger.info(f"Client {sid} joined room {room}")
        await sio.emit('joined_room', {'room': room}, room=sid)

@sio.event
async def leave_room(sid, data):
    """Leave a conversation room"""
    room = data.get('room')
    if room:
        sio.leave_room(sid, room)
        logger.info(f"Client {sid} left room {room}")

@sio.event
async def send_message(sid, data):
    """
    Handle incoming message from client
    Data structure:
    {
        "conversation_id": "uuid",
        "content": "message text",
        "is_from_visitor": true/false,
        "sender_id": "uuid" (optional, for agents),
        "visitor_id": "uuid" (optional, for visitors)
    }
    """
    try:
        from app.core.database import SessionLocal
        from app.models import Message, Conversation
        from datetime import datetime
        
        db = SessionLocal()
        
        # Create message in database
        message = Message(
            conversation_id=data['conversation_id'],
            content=data['content'],
            is_from_visitor=data.get('is_from_visitor', False),
            sender_id=data.get('sender_id'),
            visitor_id=data.get('visitor_id'),
            message_type=data.get('message_type', 'text')
        )
        
        db.add(message)
        
        # Update conversation
        conversation = db.query(Conversation).filter(
            Conversation.id == data['conversation_id']
        ).first()
        
        if conversation:
            conversation.updated_at = datetime.utcnow()
            
            # Update first response time if this is agent's first message
            if not data.get('is_from_visitor') and not conversation.first_response_at:
                conversation.first_response_at = datetime.utcnow()
        
        db.commit()
        db.refresh(message)
        
        # Broadcast message to conversation room
        room = f"conversation_{data['conversation_id']}"
        await sio.emit('new_message', {
            'id': str(message.id),
            'conversation_id': str(message.conversation_id),
            'content': message.content,
            'is_from_visitor': message.is_from_visitor,
            'sender_id': str(message.sender_id) if message.sender_id else None,
            'created_at': message.created_at.isoformat()
        }, room=room)
        
        # Also notify the specific recipient
        if not data.get('is_from_visitor'):
            # Message from agent, notify visitor
            visitor_room = f"visitor_{data.get('visitor_id')}"
            await sio.emit('new_message', {
                'id': str(message.id),
                'conversation_id': str(message.conversation_id),
                'content': message.content,
                'is_from_visitor': False,
                'created_at': message.created_at.isoformat()
            }, room=visitor_room)
        else:
            # Message from visitor, notify agent
            if conversation and conversation.agent_id:
                agent_room = f"agent_{conversation.agent_id}"
                await sio.emit('new_message', {
                    'id': str(message.id),
                    'conversation_id': str(message.conversation_id),
                    'content': message.content,
                    'is_from_visitor': True,
                    'visitor_id': str(data.get('visitor_id')),
                    'created_at': message.created_at.isoformat()
                }, room=agent_room)
        
        db.close()
        
    except Exception as e:
        logger.error(f"Error sending message: {str(e)}")
        await sio.emit('error', {'message': str(e)}, room=sid)

@sio.event
async def typing(sid, data):
    """Handle typing indicator"""
    room = f"conversation_{data.get('conversation_id')}"
    await sio.emit('user_typing', {
        'conversation_id': data.get('conversation_id'),
        'is_from_visitor': data.get('is_from_visitor', False)
    }, room=room, skip_sid=sid)

@sio.event
async def agent_status_change(sid, data):
    """
    Handle agent status change (online/offline/busy)
    """
    try:
        from app.core.database import SessionLocal
        from app.models import ProjectAgent
        
        db = SessionLocal()
        
        agent_id = data.get('agent_id')
        project_id = data.get('project_id')
        status = data.get('status')
        
        # Update agent status
        project_agent = db.query(ProjectAgent).filter(
            ProjectAgent.agent_id == agent_id,
            ProjectAgent.project_id == project_id
        ).first()
        
        if project_agent:
            from datetime import datetime
            project_agent.status = status
            project_agent.last_activity = datetime.utcnow()
            db.commit()
            
            # Broadcast status change to project room
            project_room = f"project_{project_id}"
            await sio.emit('agent_status_updated', {
                'agent_id': str(agent_id),
                'status': status
            }, room=project_room)
        
        db.close()
        
    except Exception as e:
        logger.error(f"Error updating agent status: {str(e)}")

# ========================================
# API ROUTES
# ========================================

# Include API routers
app.include_router(auth.router, prefix="/api/v1")
app.include_router(conversations.router, prefix="/api/v1")
app.include_router(dashboard.router, prefix="/api/v1")

# ========================================
# STATIC FILES & UPLOADS
# ========================================

# Create uploads directory if not exists
os.makedirs(settings.UPLOAD_DIR, exist_ok=True)
os.makedirs("./logs", exist_ok=True)

app.mount("/uploads", StaticFiles(directory=settings.UPLOAD_DIR), name="uploads")

# ========================================
# ROOT ENDPOINTS
# ========================================

@app.get("/")
async def root():
    """API Root endpoint"""
    return {
        "message": "Live Chat SaaS API",
        "version": "1.0.0",
        "status": "running",
        "docs": "/docs",
        "socket_io": "/socket.io/"
    }

@app.get("/health")
async def health_check():
    """Health check endpoint"""
    try:
        from app.core.database import SessionLocal
        db = SessionLocal()
        db.execute("SELECT 1")
        db.close()
        db_status = "healthy"
    except Exception as e:
        db_status = f"unhealthy: {str(e)}"
    
    return {
        "status": "healthy",
        "database": db_status
    }

# ========================================
# EXCEPTION HANDLERS
# ========================================

@app.exception_handler(Exception)
async def global_exception_handler(request: Request, exc: Exception):
    """Global exception handler"""
    logger.error(f"Global error: {str(exc)}")
    return JSONResponse(
        status_code=500,
        content={
            "message": "Internal server error",
            "detail": str(exc) if settings.APP_DEBUG else "An error occurred"
        }
    )

# ========================================
# STARTUP & SHUTDOWN EVENTS
# ========================================

@app.on_event("startup")
async def startup_event():
    """Run on application startup"""
    logger.info("=" * 50)
    logger.info(f"Starting {settings.APP_NAME}")
    logger.info(f"Environment: {settings.APP_ENV}")
    logger.info(f"Debug Mode: {settings.APP_DEBUG}")
    logger.info("=" * 50)

@app.on_event("shutdown")
async def shutdown_event():
    """Run on application shutdown"""
    logger.info("Shutting down application...")

# ========================================
# MAIN ENTRY POINT
# ========================================

if __name__ == "__main__":
    import uvicorn
    
    uvicorn.run(
        "main:socket_app",  # Use socket_app instead of app for Socket.IO support
        host=settings.APP_HOST,
        port=settings.APP_PORT,
        reload=settings.APP_DEBUG,
        log_level=settings.LOG_LEVEL.lower()
    )
