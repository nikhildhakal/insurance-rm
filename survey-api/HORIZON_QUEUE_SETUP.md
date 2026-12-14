# Horizon Queue Setup

Use Redis + Horizon for surveyor assignment notifications and email.

## Local

1. Set:
```env
QUEUE_CONNECTION=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=
```

2. Clear cache:
```bash
php artisan config:clear
php artisan config:cache
```

3. Run Horizon:
```bash
php artisan horizon
```

## Server

1. Install Redis if needed:
```bash
sudo apt install redis-server
sudo systemctl enable --now redis-server
```

2. Make sure `.env` has:
```env
QUEUE_CONNECTION=redis
REDIS_CLIENT=phpredis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PASSWORD=your-redis-password
```

3. Install / refresh deps:
```bash
composer install --no-dev
php artisan config:cache
php artisan migrate --force
```

4. Create Supervisor file:
```bash
nano /etc/supervisor/conf.d/survey-horizon.conf
```

Example:
```ini
[program:survey-horizon]
process_name=%(program_name)s
command=/usr/bin/php /home/REAL_PATH/artisan horizon
directory=/home/REAL_PATH
autostart=true
autorestart=true
user=www-data
redirect_stderr=true
stdout_logfile=/home/REAL_PATH/storage/logs/horizon.log
stopwaitsecs=3600
```

Replace `REAL_PATH` with the folder that contains `artisan`.

5. Load it:
```bash
mkdir -p /home/REAL_PATH/storage/logs
supervisorctl reread
supervisorctl update
supervisorctl start survey-horizon
supervisorctl status
```

## Check

```bash
redis-cli ping
tail -f /home/REAL_PATH/storage/logs/horizon.log
tail -f /home/REAL_PATH/storage/logs/laravel.log
php artisan horizon:status
```

If `redis-cli ping` returns `NOAUTH`, the Redis server requires a password and your `.env` must set `REDIS_PASSWORD` to that password.

If you do not want Redis auth on local, use local Redis with no password or fall back to `QUEUE_CONNECTION=database` for development only.

## What should happen

- `POST /api/assign-surveyor` saves fast.
- The job goes to Redis queue `notifications`.
- Horizon processes it in background.
- Notification is stored in `notifications` table.
- Email is sent via SMTP.
