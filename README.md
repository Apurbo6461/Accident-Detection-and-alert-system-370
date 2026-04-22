# Accident Detection and alert system

A full-stack application for accident reporting, nearest hospital lookup, and real-time ambulance tracking.

## Structure

- `config/db.php` - MySQL database configuration
- `models/` - PHP models (Accident, Hospital)
- `endpoints/` - PHP REST API (accidents, hospitals, notifications)
- `server.js` - Node.js realtime Socket.IO microservice
- `frontend/` - React + Vite app with LiveMap (Leaflet)
- `schema.sql` - MySQL schema

## Prerequisites

- **PHP 7.4+** (PDO SQLite built-in, or PDO MySQL for MySQL)
- **Node.js 18+**
- **npm**

## Setup

### 1. Database

**SQLite (default)** – No setup needed. Tables and sample hospitals are created automatically on first run.

**MySQL** – Edit `config/db.local.php`, set `$use_sqlite = false` and `$db_pass = 'your_password'`, then run:

```bash
mysql -u root -p < schema.sql
```

### 2. Backend (PHP API)

Start the PHP built-in server (document root = project root):

```bash
php -S localhost:8000 -t .
```

API endpoints:
- `GET/POST/PUT http://localhost:8000/backend/accidents.php`
- `GET/POST http://localhost:8000/backend/hospitals.php`
- `GET/POST http://localhost:8000/backend/notifications.php`

### 3. Realtime Server (Node.js)

```bash
npm install
node server.js
```

Runs on port 4000. Optional: set `REDIS_URL` in `.env` for Redis pub/sub.

### 4. Frontend (React)

```bash
cd frontend
npm install
npm run dev
```

Frontend runs at http://localhost:5173

### 5. Quick Start (all services)

```bash
chmod +x start.sh
./start.sh
```

Then open http://localhost:5173

## Environment Variables

Copy `.env.example` to `.env` and adjust:

- `VITE_API_BASE_URL` - PHP API URL (default: http://localhost:8000)
- `VITE_SOCKET_URL` - Realtime server URL (default: http://localhost:4000)
- `PORT` - Realtime server port (default: 4000)
- `REDIS_URL` - Optional Redis URL for realtime pub/sub

## Features

- **Admin login** – Dispatch ambulance, alert hospitals, alert police, update accident status
- **User login** – Report accidents (location, time, severity)
- **User registration** – New users can register to report accidents
- **Admin dashboard** – View accidents, alert nearest hospitals, alert nearest police stations, dispatch ambulance, update report status
- **User dashboard** – Report accident, view own reports, live map
- **Live map** – View ambulance positions via Socket.IO

## Default accounts (MySQL/SQLite)

- **Admin:** admin@admin.com / admin123 (Name: Admin User)
- **User:** user@test.com / user123 (Name: user)
-**Doctor:** doctor@hospital.com / doctor123
-**Doctor:** cardio@hospital.com / cardio123
-**Doctor:** trauma@hospital.com / trauma123
-**Doctor:** neuro@hospital.com / neuro123



For MySQL, run `php create-test-user.php` after `schema-additions.sql`.

## Docker (optional)

```bash
docker-compose up -d
```

Starts Redis and the realtime server. PHP and MySQL must still run locally or elsewhere.
