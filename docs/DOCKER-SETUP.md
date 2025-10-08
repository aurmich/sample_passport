# 🐳 Docker Setup Guide - PassportTest

**Complete Docker environment with Nginx, MySQL, Redis, Varnish, Queue Workers, and Scheduler**

---

## 🎯 Quick Start

### Start All Services

```bash
# Build and start all containers
docker-compose up -d

# View logs
docker-compose logs -f

# View specific service logs
docker-compose logs -f app
docker-compose logs -f nginx
```

### Stop Services

```bash
# Stop all services
docker-compose down

# Stop and remove volumes (⚠️ destroys data)
docker-compose down -v
```

---

## 🏗️ Architecture

### Services Overview

```
┌─────────────────────────────────────────────────────┐
│                   Docker Network                     │
│                                                       │
│  ┌──────────┐    ┌──────────┐    ┌──────────────┐  │
│  │  Varnish │───▶│  Nginx   │───▶│  PHP-FPM     │  │
│  │  :8081   │    │  :8080   │    │  (app)       │  │
│  └──────────┘    └──────────┘    └──────┬───────┘  │
│                                          │           │
│                        ┌─────────────────┼──────┐   │
│                        │                 │      │   │
│                   ┌────▼────┐      ┌────▼────┐ │   │
│                   │  MySQL  │      │  Redis  │ │   │
│                   │  :3307  │      │  :6380  │ │   │
│                   └─────────┘      └─────────┘ │   │
│                                                 │   │
│                   ┌──────────────┐             │   │
│                   │ Queue Worker │─────────────┘   │
│                   └──────────────┘                 │
│                                                     │
│                   ┌──────────────┐                 │
│                   │  Scheduler   │                 │
│                   └──────────────┘                 │
│                                                     │
└─────────────────────────────────────────────────────┘
```

### Service Details

| Service | Container Name | Ports | Purpose |
|---------|---------------|-------|---------|
| **app** | passporttest-app | 9000 (internal) | Laravel PHP-FPM application |
| **nginx** | passporttest-nginx | 8080 (HTTP), 8443 (HTTPS) | Web server |
| **db** | passporttest-db | 3307 | MySQL 8.0 database |
| **redis** | passporttest-redis | 6380 | Cache and queue backend |
| **varnish** | passporttest-varnish | 8081 | HTTP cache layer |
| **queue** | passporttest-queue | - | Queue worker (background) |
| **scheduler** | passporttest-scheduler | - | Task scheduler (cron) |

---

## 🚀 Initial Setup

### 1. Environment Configuration

```bash
# Copy environment file
cp .env.example .env

# Update database connection
# DB_HOST=db
# DB_PORT=3306
# DB_DATABASE=passporttest
# DB_USERNAME=passporttest_user
# DB_PASSWORD=secret

# Update Redis connection
# REDIS_HOST=redis
# REDIS_PORT=6379
```

### 2. Build and Start

```bash
# Build images
docker-compose build

# Start services
docker-compose up -d

# Wait for services to be ready (about 30 seconds)
docker-compose ps
```

### 3. Application Setup

```bash
# Install dependencies
docker-compose exec app composer install

# Generate application key
docker-compose exec app php artisan key:generate

# Run migrations
docker-compose exec app php artisan migrate

# Run seeders
docker-compose exec app php artisan db:seed

# Generate Passport keys
docker-compose exec app php artisan passport:keys
docker-compose exec app php artisan passport:client --personal
```

### 4. Verify Installation

```bash
# Check services are running
docker-compose ps

# Test application
curl http://localhost:8080

# Test Varnish cache
curl http://localhost:8081

# Check logs
docker-compose logs -f app
```

---

## 📦 Container Details

### App Container (PHP 8.3-FPM)

**Image**: Custom Dockerfile  
**Base**: `php:8.3-fpm`

**Extensions Installed:**
- pdo_mysql
- pdo_sqlite
- mbstring
- exif
- pcntl
- bcmath
- gd
- zip
- pcov (for code coverage)
- redis

**Working Directory**: `/var/www`

**User**: `passporttest` (UID 1000)

### Nginx Container

**Image**: `nginx:alpine`

**Configuration**: `docker/nginx/conf.d/default.conf`

**Features:**
- PHP-FPM integration
- Gzip compression
- 100MB upload limit
- Static file serving
- Laravel-friendly routing

**Ports:**
- 8080 → HTTP
- 8443 → HTTPS (requires SSL certificates)

### MySQL Container

**Image**: `mysql:8.0`

**Credentials:**
- Database: `passporttest`
- User: `passporttest_user`
- Password: `secret`
- Root Password: `root_secret`

**Port**: 3307 (external) → 3306 (internal)

**Volume**: `db-data` (persistent storage)

### Redis Container

**Image**: `redis:alpine`

**Port**: 6380 (external) → 6379 (internal)

**Volume**: `redis-data` (persistent storage)

**Uses:**
- Cache backend
- Queue backend
- Session storage

### Varnish Container

**Image**: `varnish:stable`

**Configuration**: `docker/varnish/default.vcl`

**Port**: 8081

**Features:**
- Static file caching (1 hour TTL)
- Cookie filtering
- Cache headers (X-Cache)
- Backend: nginx:80

**Memory**: 256MB

### Queue Worker Container

**Command**: `php artisan queue:work --tries=3 --timeout=90`

**Features:**
- Automatic job retry (3 attempts)
- 90-second timeout
- Continuous processing

### Scheduler Container

**Command**: `php artisan schedule:work`

**Features:**
- Runs scheduled tasks
- Equivalent to cron jobs
- No external cron needed

---

## 🔧 Common Operations

### Running Commands

```bash
# Artisan commands
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed
docker-compose exec app php artisan cache:clear

# Composer commands
docker-compose exec app composer install
docker-compose exec app composer update
docker-compose exec app composer dump-autoload

# NPM commands (if needed)
docker-compose exec app npm install
docker-compose exec app npm run build

# Run tests
docker-compose exec app composer test

# Code quality
docker-compose exec app composer analyse
```

### Database Operations

```bash
# Access MySQL CLI
docker-compose exec db mysql -u passporttest_user -psecret passporttest

# Backup database
docker-compose exec db mysqldump -u root -proot_secret passporttest > backup.sql

# Restore database
docker-compose exec -T db mysql -u root -proot_secret passporttest < backup.sql

# View database logs
docker-compose logs -f db
```

### Redis Operations

```bash
# Access Redis CLI
docker-compose exec redis redis-cli

# Clear all cache
docker-compose exec redis redis-cli FLUSHALL

# View Redis stats
docker-compose exec redis redis-cli INFO

# Monitor Redis commands
docker-compose exec redis redis-cli MONITOR
```

### Varnish Operations

```bash
# Check Varnish status
docker-compose exec varnish varnishstat

# Clear Varnish cache
docker-compose exec varnish varnishadm "ban req.url ~ ."

# View Varnish log
docker-compose logs -f varnish

# Test cache headers
curl -I http://localhost:8081
```

### Queue Operations

```bash
# View queue worker logs
docker-compose logs -f queue

# Restart queue worker
docker-compose restart queue

# Check queue status
docker-compose exec app php artisan queue:work --stop-when-empty

# Clear failed jobs
docker-compose exec app php artisan queue:flush
```

---

## 🔍 Debugging

### View Logs

```bash
# All services
docker-compose logs -f

# Specific service
docker-compose logs -f app
docker-compose logs -f nginx
docker-compose logs -f db

# Last 100 lines
docker-compose logs --tail=100 app

# Follow from specific time
docker-compose logs --since 2h app
```

### Shell Access

```bash
# Access app container
docker-compose exec app bash

# Access as root
docker-compose exec -u root app bash

# Access nginx container
docker-compose exec nginx sh

# Access MySQL container
docker-compose exec db bash
```

### Performance Monitoring

```bash
# Container resource usage
docker stats

# Specific container
docker stats passporttest-app

# Disk usage
docker system df

# Network inspection
docker network inspect passporttest_passporttest-network
```

---

## 🛠️ Customization

### Modify PHP Configuration

Edit `docker/php/local.ini`:

```ini
upload_max_filesize=100M
post_max_size=100M
memory_limit=512M
max_execution_time=300
```

Apply changes:
```bash
docker-compose restart app queue scheduler
```

### Modify Nginx Configuration

Edit `docker/nginx/conf.d/default.conf`:

```nginx
server {
    # Your custom configuration
}
```

Apply changes:
```bash
docker-compose restart nginx
```

### Modify Varnish Configuration

Edit `docker/varnish/default.vcl`:

```vcl
vcl 4.0;
# Your custom VCL
```

Apply changes:
```bash
docker-compose restart varnish
```

---

## 🔒 Security Best Practices

### Production Configuration

1. **Change default passwords**
   ```env
   DB_PASSWORD=<strong-random-password>
   REDIS_PASSWORD=<strong-random-password>
   ```

2. **Use HTTPS**
   - Add SSL certificates to `docker/nginx/ssl/`
   - Update nginx configuration for HTTPS

3. **Restrict ports**
   - Remove external port mappings in production
   - Use reverse proxy instead

4. **Environment variables**
   - Never commit `.env` file
   - Use Docker secrets for sensitive data

5. **Network isolation**
   - Create separate networks for different services
   - Limit service communication

---

## 📊 Monitoring & Health Checks

### Service Health

```bash
# Check all services
docker-compose ps

# Should show all as "Up"
```

### Application Health

```bash
# Test web server
curl http://localhost:8080

# Test API
curl http://localhost:8080/api/ping

# Test with cache
curl -H "X-Forwarded-Proto: https" http://localhost:8081/api/ping
```

### Database Health

```bash
# Check MySQL is responsive
docker-compose exec db mysqladmin -u root -proot_secret ping

# Check database size
docker-compose exec db mysql -u root -proot_secret -e "SELECT table_schema AS 'Database', ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'Size (MB)' FROM information_schema.TABLES GROUP BY table_schema;"
```

---

## 🚨 Troubleshooting

### Service Won't Start

```bash
# Check service status
docker-compose ps

# View error logs
docker-compose logs <service-name>

# Rebuild specific service
docker-compose build --no-cache <service-name>
docker-compose up -d <service-name>
```

### Permission Issues

```bash
# Fix Laravel storage permissions
docker-compose exec -u root app chown -R passporttest:passporttest /var/www/storage /var/www/bootstrap/cache
docker-compose exec app chmod -R 775 storage bootstrap/cache
```

### Database Connection Issues

```bash
# Verify database is running
docker-compose ps db

# Check database logs
docker-compose logs db

# Test connection from app
docker-compose exec app php artisan tinker
# >>> DB::connection()->getPdo();
```

### Port Conflicts

If ports are already in use:

```yaml
# Edit docker-compose.yml
services:
  nginx:
    ports:
      - "8090:80"  # Change 8080 to 8090
```

---

## 🔄 Updates & Maintenance

### Update Dependencies

```bash
# Update Composer packages
docker-compose exec app composer update

# Update NPM packages
docker-compose exec app npm update
```

### Rebuild Containers

```bash
# Rebuild all containers
docker-compose build --no-cache

# Rebuild specific service
docker-compose build --no-cache app
```

### Clean Up

```bash
# Remove stopped containers
docker-compose down

# Remove volumes (⚠️ destroys data)
docker-compose down -v

# Remove all unused Docker resources
docker system prune -a --volumes
```

---

## 📚 Additional Resources

### Docker Documentation

- [Docker Compose](https://docs.docker.com/compose/)
- [Dockerfile Reference](https://docs.docker.com/engine/reference/builder/)
- [Docker Networks](https://docs.docker.com/network/)

### Laravel + Docker

- [Laravel Sail](https://laravel.com/docs/sail) (alternative)
- [Laradock](https://laradock.io/) (alternative)

### Project Documentation

- [README.md](../README.md)
- [INDEX.md](./INDEX.md)
- [COMPREHENSIVE-QUALITY-TOOLS-2025-10-08.md](./COMPREHENSIVE-QUALITY-TOOLS-2025-10-08.md)

---

**Last Updated**: 2025-10-08  
**Docker Compose Version**: 3.8  
**PHP Version**: 8.3
