# Notifications: server setup

| Process | Purpose | If it stops |
|---|---|---|
| cron → `schedule:run` | policy expiry check (every 15 min), heartbeat | no expiry notices |
| `horizon` | runs queued jobs, including live push | no live push, no queued jobs |
| `reverb:start` | WebSocket server | bell updates only on page load or tab return |

Replace `APP_PATH` with the folder holding `artisan` (run `pwd` there) and `APP_USER` with the app's user.

## 1. Code and `.env`

Deploy the code, run `composer install --no-dev`, then set:

```env
BROADCAST_CONNECTION=reverb
QUEUE_CONNECTION=redis
REVERB_APP_ID=      # any number
REVERB_APP_KEY=     # openssl rand -hex 10
REVERB_APP_SECRET=  # openssl rand -hex 32
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080
HEARTBEAT_URL=      # step 5
```

Check that port 8080 is free (`ss -ltnp | grep :8080`). If not, use another port in both port settings and in the proxy.

```bash
php artisan config:cache && php artisan route:cache
php artisan horizon:terminate   # Supervisor starts it again with the new code
```

## 2. Cron (`crontab -e` as APP_USER)

```
* * * * * cd APP_PATH && php artisan schedule:run >> storage/logs/schedule.log 2>&1
```

`No scheduled commands are ready to run` is normal between due times.

## 3. Supervisor: `/etc/supervisor/conf.d/survey-reverb.conf`

Horizon needs its own entry (see `HORIZON_QUEUE_SETUP.md`).

```ini
[program:survey-reverb]
command=/usr/bin/php APP_PATH/artisan reverb:start
directory=APP_PATH
user=APP_USER
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=APP_PATH/storage/logs/reverb.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl status
```

## 4. Web server proxy (Nginx, inside the HTTPS `server` block of the API domain)

```nginx
location /app/ {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_read_timeout 120s;
}
```

```bash
sudo nginx -t && sudo systemctl reload nginx
```

## 5. Failure alerts

Create a check in an uptime monitor that expects pings (Healthchecks.io, or an Uptime Kuma "Push" monitor): period 5 minutes, grace 10 minutes. Put its URL in `HEARTBEAT_URL`, run `php artisan config:cache`, and add an email or chat alert in the monitor.

Pings stop when cron, Redis, Horizon or Reverb stops. It does not cover the web server proxy, or an error inside the expiry command (see `storage/logs`).

## 6. Frontend

In `survey-frontend/.env.production`, set `VITE_REVERB_APP_KEY` to the server's `REVERB_APP_KEY` and `VITE_REVERB_HOST` to that server's API domain (staging and production differ). Then build and deploy. While the key is empty, live push is off. Never put the secret in the frontend.

## 7. Verify

1. `php artisan schedule:list` shows the expiry command (`*/15`) and `HeartbeatJob` (`*/5`).
2. In the browser's Network tab (filter "WS"), `/app/...` has status 101.
3. Stay on the page, then trigger a notification (for example `php artisan policy:send-expiry-notices` with a policy due). The bell updates within seconds.
4. `php artisan queue:failed` shows no failed broadcast jobs.
