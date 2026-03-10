#!/bin/bash
# Start all services for Accident Detection and alert system

PROJECT_ROOT="$(cd "$(dirname "$0")" && pwd)"
cd "$PROJECT_ROOT"

echo "=== Accident Detection and alert system ==="

# Start PHP API (port 8000)
echo "Starting PHP API on http://localhost:8000"
php -S localhost:8000 -t . > /tmp/php-api.log 2>&1 &
PHP_PID=$!

# Start Node.js Realtime Server (port 4000)
echo "Starting Realtime Server on http://localhost:4000"
node server.js > /tmp/realtime-server.log 2>&1 &
NODE_PID=$!

# Start React Frontend (port 5173)
echo "Starting Frontend on http://localhost:5173"
cd frontend && npm run dev > /tmp/frontend.log 2>&1 &
FRONTEND_PID=$!
cd ..

echo ""
echo "Services started:"
echo "  - PHP API:        http://localhost:8000 (PID: $PHP_PID)"
echo "  - Realtime:       http://localhost:4000 (PID: $NODE_PID)"
echo "  - Frontend:       http://localhost:5173 (PID: $FRONTEND_PID)"
echo ""
echo "Press Ctrl+C to stop all services"
echo "Logs: /tmp/php-api.log, /tmp/realtime-server.log, /tmp/frontend.log"
echo ""

trap "kill $PHP_PID $NODE_PID $FRONTEND_PID 2>/dev/null; echo 'Stopped.'; exit" INT TERM
wait
