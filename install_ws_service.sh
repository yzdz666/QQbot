#!/bin/bash
set -e
APP_DIR="$(cd "$(dirname "$0")" && pwd)"

# 选择 PHP CLI：必须是 7.4+，多版本时取最高的。
# 宝塔的 `php` 常常指向 5.6，直接用它会在 ws_client.php 报 unexpected '?'。
if [ -z "${PHP_BIN:-}" ]; then
  best=""; best_id=0
  for path in /www/server/php/*/bin/php /usr/local/bin/php /usr/bin/php; do
    [ -x "$path" ] || continue
    id=$("$path" -r 'echo PHP_VERSION_ID;' 2>/dev/null | tr -dc '0-9' || true)
    [ -z "$id" ] && continue
    if [ "$id" -ge 70400 ] && [ "$id" -gt "$best_id" ]; then best="$path"; best_id=$id; fi
  done
  PHP_BIN="$best"
fi
[ -x "${PHP_BIN:-}" ] || { echo "未找到 PHP >= 7.4 的 CLI，请手动指定，例如：PHP_BIN=/www/server/php/74/bin/php bash install_ws_service.sh"; exit 1; }
echo "使用 PHP: $PHP_BIN ($("$PHP_BIN" -r 'echo PHP_VERSION;'))"
WEB_USER="${WEB_USER:-}"
if [ -z "$WEB_USER" ]; then
  for u in www www-data nginx apache; do id "$u" >/dev/null 2>&1 && { WEB_USER="$u"; break; }; done
fi
[ -n "$WEB_USER" ] || { echo "未找到 Web 用户，请使用 WEB_USER=www 执行"; exit 1; }
mkdir -p "$APP_DIR/data/logs"
chown -R "$WEB_USER":"$WEB_USER" "$APP_DIR/data"
chmod 750 "$APP_DIR/data" "$APP_DIR/data/logs" || true
SERVICE=/etc/systemd/system/qqbot-ws.service
cat > "$SERVICE" <<EOF
[Unit]
Description=QQbot WebSocket Client
After=network-online.target
Wants=network-online.target

[Service]
Type=simple
User=$WEB_USER
Group=$WEB_USER
WorkingDirectory=$APP_DIR
ExecStart=$PHP_BIN $APP_DIR/ws_client.php
Restart=on-failure
RestartSec=5
KillSignal=SIGTERM
TimeoutStopSec=20
StandardOutput=append:$APP_DIR/data/logs/ws_daemon.log
StandardError=append:$APP_DIR/data/logs/ws_daemon.log

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable --now qqbot-ws.service
systemctl --no-pager --full status qqbot-ws.service || true
echo "安装完成：systemctl status qqbot-ws.service"
