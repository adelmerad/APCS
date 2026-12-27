# APCS - Algerian Port Community System
### Hackathon Project | Digital Control of Physical Flow

<div align="center">

[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel)](https://laravel.com)
[![React](https://img.shields.io/badge/React-19.2.0-61DAFB?style=for-the-badge&logo=react)](https://react.dev)
[![Python](https://img.shields.io/badge/Python-3.11+-3776AB?style=for-the-badge&logo=python)](https://python.org)
[![Docker](https://img.shields.io/badge/Docker-Ready-2496ED?style=for-the-badge&logo=docker)](https://docker.com)

**AI-powered terminal management system for port operations with intelligent booking, QR-based gate access, and real-time capacity monitoring**

[Quick Start](#-quick-start) • [Architecture](#-system-architecture) • [Features](#-features) • [API Docs](#-api-overview)

</div>

---

## 📋 Overview

APCS is a full-stack port terminal management solution that streamlines logistics operations through intelligent automation. The system consists of three integrated components working together:

- **React Frontend** - Modern UI with role-based dashboards
- **Laravel Backend** - Robust API with business logic
- **Python AI Service** - Intelligent assistant for operational queries

### The Problem
Traditional port operations suffer from manual booking processes, inefficient capacity utilization, lack of real-time visibility, and time-consuming gate operations.

### Our Solution
Automated booking with intelligent scheduling, QR code-based gate access, AI-powered assistance, real-time capacity monitoring, and role-based access control.

> **Status:** hackathon prototype. The backend and the AI service are real APIs. In the frontend, only the sign-in form calls the backend; the other pages show sample data.

---

## 🏗️ System Architecture

```mermaid
graph TB
    subgraph "Users"
        U1[Admin]
        U2[Operator]
        U3[Carrier]
    end
    
    subgraph "Frontend Layer"
        FE[React App :5173]
    end
    
    subgraph "Backend Layer"
        BE[Laravel API :8080]
        DB[(MySQL :3306)]
        BE <-->|SQL| DB
    end
    
    subgraph "AI Layer"
        AI[Python Service :8001]
        LLM[Gemini API]
        AI <-->|Inference| LLM
    end
    
    U1 & U2 & U3 -->|HTTPS| FE
    FE <-->|REST API| BE
    BE <-->|Chat, tool calls| AI
    
    style FE fill:#61DAFB,color:#000
    style BE fill:#FF2D20,color:#fff
    style AI fill:#3776AB,color:#fff
    style DB fill:#4479A1,color:#fff
```

### Data Flow

```mermaid
sequenceDiagram
    participant C as Carrier
    participant F as Frontend
    participant B as Backend
    participant D as Database
    participant A as AI Service
    
    Note over C,D: Booking Flow
    C->>F: Create booking
    F->>B: POST /api/booking
    B->>D: Check capacity
    D-->>B: Available
    B->>D: Save booking
    B-->>F: Booking created
    F-->>C: Confirmation
    
    Note over C,A: QR & Gate Entry
    C->>F: Generate QR
    F->>B: GET /api/gate/qr/{id}
    B->>D: Get booking
    B->>D: Create QR token
    B-->>F: QR string
    F-->>C: Display QR
    
    Note over F: Operator scans at the gate
    F->>B: POST /api/gate/scan
    B->>D: Validate QR
    B->>D: Update status
    B-->>F: Access granted
    
    Note over C,A: AI Assistant
    C->>F: "What are my bookings?"
    F->>B: POST /api/ai/generate
    B->>A: Conversation + user token
    A->>B: POST /api/internal/tools/user-bookings
    B->>D: Query bookings
    D-->>B: Booking data
    B-->>A: Results
    A->>A: Generate response
    A-->>B: Natural language answer
    B-->>F: Answer (saved in the chat)
    F-->>C: Display response
```

---

## ✨ Features

### 🎭 Role-Based Access

| Role | Capabilities |
|------|-------------|
| **Admin** | Configure capacity • View schedule and logs • Resolve incidents |
| **Operator** | Scan QR codes • Process gate entries • Complete shipments • Report incidents |
| **Carrier** | Create and reschedule bookings • Generate QR codes • Track status • Report incidents |

### 🚀 Core Capabilities

- **Smart Booking** - Dynamic timeslot selection with real-time capacity
- **QR Gate Access** - Secure one-time tokens for seamless entry
- **Late Arrival Handling** - Auto-reschedule to available late capacity slots
- **AI Assistant** - Natural language queries about bookings and schedules
- **Incident Management** - Track and resolve operational issues
- **Audit Logging** - Complete activity trail for compliance

---

## 🛠️ Tech Stack

### Frontend
React 19 • Vite 7 • React Router 7 • TailwindCSS 4 • Recharts • Lucide Icons

### Backend  
Laravel 12 • PHP 8.2+ • MySQL 8.4 • Sanctum token authentication

### AI Service
Python 3.11+ • FastAPI • Gemini (a Llama agent exists but is experimental and not enabled)

### Infrastructure
Docker • Docker Compose • Apache

---

## 🚀 Quick Start

### Prerequisites
```bash
Docker & Docker Compose
PHP 8.2+ & Composer
Node.js 20+
Git
A Gemini API key (for the AI assistant)
```

### Installation

**1. Clone the repository**
```bash
git clone https://github.com/adelmerad/APCS.git
cd APCS
```

**2. Backend**
```bash
cd apcs-backend
cp .env.example .env
# Edit .env: choose DB_PASSWORD

# The image copies the project folder, so do this before building
composer install
php artisan key:generate

docker compose up -d --build
docker compose exec app php artisan migrate
docker compose exec app php artisan db:init
# db:init creates admin@apcs.dz and asks for its name and password.
# For an operator: php artisan db:init --email=operator@apcs.dz --role=operator
```

**3. AI service**
```bash
cd ../ai-agent-service
cp .env.example .env
# Edit .env: GEMINI_API_KEY

docker build -t apcs-ai-service .
docker run -d --name ai-service -p 8001:8001 --env-file .env \
  --add-host=host.docker.internal:host-gateway apcs-ai-service
```

**4. Frontend**
```bash
cd ../apcs-frontend
npm install
cp .env.example .env
npm run dev
```

### Access Points

| Service | URL | Sign in |
|---------|-----|------------|
| **Frontend** | http://localhost:5173 | admin@apcs.dz with your `db:init` password, or the **Quick Demo Access** buttons (no backend needed) |
| **Backend API** | http://localhost:8080/api | - |
| **AI Service** | http://localhost:8001 | - |

---

## 🏗️ Component Architecture

### Frontend Structure

```mermaid
graph TB
    subgraph "Frontend - React SPA"
        A[App.jsx] --> B[Router]
        B --> C{Auth Check}
        
        C -->|Admin| D[Admin Pages]
        C -->|Operator| E[Operator Pages]
        C -->|Carrier| F[Carrier Pages]
        
        D --> D1[All pages except<br/>Create Booking]
        E --> E1[Operations<br/>Validate Bookings]
        F --> F1[Create Booking<br/>My Bookings<br/>Reschedule<br/>My Fleet]
        
        C -.-> G[AuthContext<br/>user and role]
        G --> H[api/axios.js<br/>POST /login]
    end
    
    style A fill:#61DAFB,color:#000
```

### Backend Architecture

```mermaid
graph LR
    subgraph "Laravel Backend"
        R[Routes] --> M{Middleware}
        M -->|Auth| C[Controllers]
        
        C --> C1[Auth]
        C --> C2[Booking]
        C --> C3[Gate]
        C --> C4[Admin]
        C --> C5[AI]
        C --> C6[Internal Tools]
        
        C1 & C2 & C3 & C4 & C5 --> MO[Models]
        
        MO --> M1[User<br/>Booking<br/>Timeslot<br/>QRCode<br/>Incident<br/>Log]
    end
    
    style R fill:#FF2D20,color:#fff
```

### AI Service Flow

```mermaid
graph TB
    A[POST /api/ai/generate] --> B[Parse Request]
    B --> C{Query Type}
    
    C -->|Booking Status| D[BookingStatusTool]
    C -->|User Bookings| E[UserBookingsTool]
    C -->|Port Schedule| F[PortScheduleTool]
    C -->|General| G[Direct LLM]
    
    D & E & F -->|HTTP| H[Backend API]
    H -->|Data| D & E & F
    
    D & E & F & G --> I[Context Builder]
    I --> J[LLM Provider]
    J --> K[Gemini]
    K --> L[Generate Response]
    L --> M[Return to User]
    
    style A fill:#3776AB,color:#fff
    style J fill:#10b981,color:#fff
```

---

## 📊 Database Schema

```mermaid
erDiagram
    USERS ||--o{ BOOKINGS : creates
    USERS ||--o{ INCIDENTS : reports
    TIMESLOTS ||--o{ BOOKINGS : receives
    BOOKINGS ||--o| QR_CODES : generates
    BOOKINGS ||--o{ INCIDENTS : has
    USERS ||--o{ CHATS : owns
    CHATS ||--o{ MESSAGES : contains
    
    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role
    }
    
    BOOKINGS {
        bigint id PK
        bigint user_id FK
        string truck_number
        bigint timeslot_id FK
        enum status
        timestamp created_at
    }
    
    TIMESLOTS {
        bigint id PK
        date date
        string hour_start
        int capacity
        int late_capacity
    }
    
    QR_CODES {
        bigint id PK
        bigint booking_id FK
        string qr UK
        timestamp used_at
    }
    
    INCIDENTS {
        bigint id PK
        bigint booking_id FK
        bigint reporter_id FK
        text message
        enum status
        text response
    }
```

---

## 🔄 Key Workflows

### Booking Lifecycle

```mermaid
stateDiagram-v2
    [*] --> pending: Carrier books (if the slot has room)
    pending --> in: QR scanned at the gate
    in --> out: Operator completes the shipment
    out --> [*]
    
    note right of pending
        The carrier can get the QR code,
        reschedule or delete the booking
    end note
```

### Late Arrival Logic

```mermaid
flowchart TD
    A[QR Scanned] --> B{On Time?}
    B -->|Yes| C[Normal Entry]
    B -->|No| D{Late Capacity<br/>Available?}
    D -->|Yes| E[Use Late Slot<br/>Same Hour]
    D -->|No| F[Find Next<br/>Available Slot]
    F --> G[Auto-Reschedule]
    C & E & G --> H[Update Status<br/>to in]
    H --> I[Log Event]
```

---

## 📡 API Overview

**Base URL:** `http://localhost:8080/api`

### Key Endpoints

| Category | Method | Endpoint | Auth | Description |
|----------|--------|----------|------|-------------|
| **Auth** | POST | `/login` | None | Authenticate |
| | POST | `/register` | None | Create a carrier account |
| **User** | GET | `/user/profile` | User | Get profile |
| **Booking** | POST | `/booking` | Carrier | Create booking |
| | GET | `/booking/{id}` | Admin | Get details |
| | PUT | `/booking/{id}/status` | Operator, Admin | Update status (`pending`, `in`, `out`) |
| | PUT | `/booking/{id}/reschedule` | Carrier | Reschedule |
| **Gate** | GET | `/gate/qr/{id}` | Carrier | Generate QR |
| | POST | `/gate/scan` | Operator | Scan QR |
| | POST | `/gate/complete` | Operator | Complete the shipment |
| **Admin** | GET | `/admin/schedule` | Admin | Get schedule |
| | POST | `/admin/config/capacity` | Admin | Set capacity |
| **Incidents** | POST | `/report` | Carrier, Operator | Report an incident |
| | GET | `/report/pending` | User | Pending incidents (carriers: their own) |
| | POST | `/report/solve` | Admin | Resolve an incident |
| **AI** | GET | `/chat` | User | New chat |
| | GET | `/chat/{id}/messages` | User | Read a chat |
| | POST | `/ai/generate` | User | Get AI response |
| **Internal** | POST | `/internal/tools/user-bookings` | User token (forwarded by the AI service) | Get the current user's bookings (AI) |

### Example Requests

**Create Booking**
```bash
curl -X POST http://localhost:8080/api/booking \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "truck_number": "TRK-001",
    "timeslot": {"date": "2026-02-07", "hour_start": "14"}
  }'
```

**Ask AI Assistant**
```bash
curl -X POST http://localhost:8080/api/ai/generate \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "chat_id": "chat_123",
    "message": "What are my bookings today?"
  }'
```

---

## 🎯 Use Cases

### 1. Daily Booking
1. Carrier creates booking for tomorrow at 14:00
2. The booking is accepted if the slot still has room
3. Carrier generates QR code
4. Driver shows QR at gate
5. Operator scans → status becomes `in`
6. After shipment, operator marks complete → status becomes `out`

### 2. Late Arrival
1. Truck scheduled for 14:00 arrives at 16:00
2. Operator scans QR
3. System detects late arrival
4. Auto-checks late capacity (2 slots available)
5. Uses a late slot of the booked hour
6. Updates booking status
7. Logs the event

### 3. AI Query
1. User asks: "Do I have bookings this week?"
2. AI service calls its `get_user_bookings` tool
3. Tool queries backend
4. Backend returns booking data
5. AI generates response: "You have 3 bookings: Monday 14:00, Wednesday 10:00, Friday 16:00"

---

## 🔧 Configuration

### Backend (.env)
```env
APP_URL=http://localhost:8080
DB_HOST=db
DB_DATABASE=apcs_terminal
DB_USERNAME=apcs_user
DB_PASSWORD=change_me

DEFAULT_CAPACITY=10
DEFAULT_LATE_CAPACITY=2

AI_SERVICE_URL=http://host.docker.internal:8001/api
```

### Frontend (.env)
```env
VITE_API_URL=http://localhost:8080/api
```

### AI Service (.env)
```env
API_BASE_URL=http://host.docker.internal:8080
GEMINI_API_KEY=your-gemini-key
```

---

## 🛠️ Common Commands

```bash
# Backend (from apcs-backend/)
docker compose exec app php artisan migrate
docker compose logs -f app
docker compose down
php artisan test

# AI service (from ai-agent-service/)
docker logs -f ai-service
pytest test/test_tool_security.py -v

# Frontend (from apcs-frontend/)
npm run lint
npm run build
```

---

## 🔍 Troubleshooting

**Database connection failed**
- Use `DB_HOST=db` not `localhost`
- Check: `docker compose ps`

**AI Service not responding**
- Check: `docker logs ai-service`
- Verify `GEMINI_API_KEY` in `ai-agent-service/.env`
- Verify `AI_SERVICE_URL` in `apcs-backend/.env`

**QR code refused at the gate**
- The booking must be `pending` and its hour must have started
- A QR code works only once

**Sign-in says the backend is not running**
- Check `VITE_API_URL` in `apcs-frontend/.env`, then restart `npm run dev`

---

## 📝 Key Features Summary

✅ **Automated Booking** - Smart scheduling with capacity management  
✅ **QR Gate Access** - Secure, one-time entry tokens  
✅ **Late Handling** - Auto-reschedule to available slots  
✅ **AI Assistant** - Natural language operational support  
✅ **Capacity Tracking** - Used and remaining places for each hour  
✅ **Incident Management** - Track and resolve issues  
✅ **Audit Logging** - Complete activity trail  
✅ **Role-Based Access** - Admin, Operator, Carrier permissions  

---

## 📂 Repository Structure

```
APCS/
├── apcs-frontend/      # React 19 web app — role-based dashboards
├── apcs-backend/       # Laravel 12 REST API — bookings, capacity, QR gate access
└── ai-agent-service/   # Python AI assistant — tool calling over the backend API
```

The original team repositories live in the [APCSLogistique](https://github.com/APCSLogistique) organization.

---

## 👥 Team

Built at **MicroHack 2026** (Micro Club × Algerian Port Community System) by:

- **Adel Merad** — [GitHub](https://github.com/adelmerad)
- **Wail Mansour Ouahchia** — [GitHub](https://github.com/wailman24)
- **Amine Ouattas** — [GitHub](https://github.com/SonerAmine)
- **Abderrahmane Barkou** — [GitHub](https://github.com/Imaaann) — AI agent service
- **Mohamed Amine Baziz**

---

<div align="center">

**APCS - Algerian Port Community System**

Hackathon Project | Built with ❤️ using Laravel + React + Python

[⬆ Back to Top](#apcs---algerian-port-community-system)

</div>
