const express = require('express');
const http = require('http');
const socketIO = require('socket.io');
const Redis = require('ioredis');
const cors = require('cors');

const app = express();
const server = http.createServer(app);
const io = socketIO(server, {
    cors: {
        origin: "*",
        methods: ["GET", "POST"]
    }
});

// Redis configuration
const redisHost = process.env.REDIS_HOST || 'localhost';
const redisPort = process.env.REDIS_PORT || 6379;

// Create Redis clients for pub/sub
const redis = new Redis({
    host: redisHost,
    port: redisPort,
    retryStrategy: (times) => {
        const delay = Math.min(times * 50, 2000);
        return delay;
    }
});

const subscriber = new Redis({
    host: redisHost,
    port: redisPort,
    retryStrategy: (times) => {
        const delay = Math.min(times * 50, 2000);
        return delay;
    }
});

// Subscribe to socket events channel
subscriber.subscribe('socket-events', (err) => {
    if (err) {
        console.error('Failed to subscribe to socket-events channel:', err);
    } else {
        console.log('Subscribed to socket-events channel');
    }
});

// Handle incoming Redis messages
subscriber.on('message', (channel, message) => {
    if (channel === 'socket-events') {
        try {
            const { event, data, rooms } = JSON.parse(message);

            console.log(`Received event: ${event}`, data);

            if (rooms && rooms.length > 0) {
                rooms.forEach(room => {
                    io.to(room).emit(event, data);
                    console.log(`Emitted ${event} to room: ${room}`);
                });
            } else {
                io.emit(event, data);
                console.log(`Emitted ${event} to all clients`);
            }
        } catch (err) {
            console.error('Error processing Redis message:', err);
        }
    }
});

// Socket.io connection handling
io.on('connection', (socket) => {
    console.log('Client connected:', socket.id);

    // Join customer room
    socket.on('join_customer', (customerId) => {
        const roomName = `customer:${customerId}`;
        socket.join(roomName);
        console.log(`Socket ${socket.id} joined room: ${roomName}`);

        socket.emit('room_joined', {
            room: roomName,
            message: `Successfully joined customer room`
        });
    });

    // Join admin room
    socket.on('join_admin', () => {
        const roomName = 'admin:all';
        socket.join(roomName);
        console.log(`Socket ${socket.id} joined room: ${roomName}`);

        socket.emit('room_joined', {
            room: roomName,
            message: 'Successfully joined admin room'
        });
    });

    // Leave room
    socket.on('leave_room', (roomName) => {
        socket.leave(roomName);
        console.log(`Socket ${socket.id} left room: ${roomName}`);

        socket.emit('room_left', {
            room: roomName,
            message: `Successfully left room`
        });
    });

    // Disconnect handling
    socket.on('disconnect', () => {
        console.log('Client disconnected:', socket.id);
    });

    // Error handling
    socket.on('error', (err) => {
        console.error('Socket error:', err);
    });
});

// Health check endpoint
app.get('/health', (req, res) => {
    res.json({
        status: 'healthy',
        timestamp: new Date().toISOString(),
        connected_clients: io.engine.clientsCount,
        redis_connected: redis.status === 'ready'
    });
});

// Start server
const PORT = process.env.PORT || 3000;
server.listen(PORT, () => {
    console.log(`Socket.io server running on port ${PORT}`);
});

// Graceful shutdown
process.on('SIGTERM', () => {
    console.log('SIGTERM received, shutting down gracefully...');
    server.close(() => {
        console.log('Server closed');
        redis.quit();
        subscriber.quit();
        process.exit(0);
    });
});

process.on('SIGINT', () => {
    console.log('SIGINT received, shutting down gracefully...');
    server.close(() => {
        console.log('Server closed');
        redis.quit();
        subscriber.quit();
        process.exit(0);
    });
});