# Laravel B2B E-commerce (Papel) — Setup Instructions

## Prerequisites

- **Docker Desktop** installed and running
- Git for version control
- Node.js 18+

---

## Quick Start (5 minutes)

```bash
# 1. Navigate to your project directory (e.g., `cd b2b-app`)

# 2. Build and start Docker containers (MySQL, Redis, API, Socket.io)
docker-compose up -d --build

# 3. Install backend dependencies (composer)
docker-compose exec b2bapp-api composer install

# 4. Install frontend/socket dependencies (npm)
docker-compose exec b2bapp-socket npm install

# 5. Configure Laravel environment
docker-compose exec b2bapp-api cp .env.example .env
docker-compose exec b2bapp-api php artisan key:generate

# 6. Setup database — run migrations and seed sample data
docker-compose exec b2bapp-api php artisan migrate
docker-compose exec b2bapp-api php artisan db:seed

# 7. Verify all services are running
docker-compose ps
```

---

## Access Points (After Setup)

| Service             | URL                              | Description                    |
|---------------------|----------------------------------|--------------------------------|
| **API**             | `http://localhost:8000/api/v1`   | RESTful API with Sanctum auth  |
| **Socket.io Server**| `http://localhost:3000`          | Real-time event broadcasting   |
| **MySQL**           | `localhost:3306`                 | Database (container internal)  |
| **Redis**           | `localhost:6379`                 | Cache & pub/sub broker         |

---

## Testing Setup Integrations

### Redis Connection Test (Direct PHP)
Create a temporary test script inside the API container that connects to Redis directly — avoids facades entirely so it won't produce "object cannot be converted to string" errors:

```php
// Run this as a one-liner inside the API container
docker-compose exec b2bapp-api bash -c 'php -r "\$redis = new Redis(); try { \$redis->connect(\"localhost\", 6379); echo \"Redis OK\n\"; } catch (Exception \$e) { echo \"FAIL: \".\$e->getMessage().\"\n\"; exit(1); }"'
```

If it outputs `FAIL`, the container can't reach Redis. Restart the redis container and check logs:
```bash
docker-compose restart b2bapp-redis
docker-compose logs b2bapp-redis --tail=50
```

### Socket.io Client Test (in a separate terminal)
```javascript
const io = require('socket.io-client');
io.connect('http://localhost:3000').on('order.status.updated', (data) => {
  console.log(`Order ${data.orderId} → ${data.status}`);
});
```

---

## Troubleshooting

**Port conflicts** — modify ports in `docker-compose.yml` and rebuild (`docker-compose up -d --build`).

**Database connection errors:**
```bash
docker-compose logs b2bapp-mysql
docker-compose restart b2bapp-mysql
```

**Redis issues:**
```bash
docker-compose ps | grep redis
docker-compose restart b2bapp-redis
```

**Stale caches / routes:**
```bash
docker-compose exec b2bapp-api php artisan cache:clear
docker-compose exec b2bapp-api php artisan config:clear
docker-compose exec b2bapp-api php artisan route:clear
```

---

## License

This is a technical exercise project for evaluation purposes.