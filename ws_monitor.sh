#!/bin/bash
# ================================================================
# WebSocket 守护进程监控脚本
# 通过 cron 定时任务运行，不受 PHP disable_functions 限制
#
# 功能:
#   1. 检测 ws_start.flag → 启动 WS 守护进程
#   2. 检测 ws_stop.flag  → 停止 WS 守护进程
#   3. 自动重启：如果开启了自动启动且进程已死，自动重启
#
# 安装方法 (宝塔面板 → 计划任务 → 添加任务):
#   任务类型: Shell脚本
#   任务名称: WS守护进程监控
#   执行周期: 每N分钟 (建议1分钟)
#   脚本内容: /bin/bash /www/wwwroot/你的路径/ws_monitor.sh
#
# 或者通过 SSH 添加 crontab:
#   crontab -e
#   * * * * * /bin/bash /www/wwwroot/jcy.lvlong.xyz/xin/ws_monitor.sh >> /www/wwwroot/jcy.lvlong.xyz/xin/data/logs/ws_monitor.log 2>&1
# ================================================================

# 自动检测脚本所在目录（兼容各种安装路径）
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
APP_DIR="$SCRIPT_DIR"

# 关键文件路径
PID_FILE="$APP_DIR/data/ws_master.pid"
LOG_FILE="$APP_DIR/data/logs/ws_daemon.log"
MONITOR_LOG="$APP_DIR/data/logs/ws_monitor.log"
START_FLAG="$APP_DIR/data/ws_start.flag"
STOP_FLAG="$APP_DIR/data/ws_stop.flag"
AUTOSTART_FILE="$APP_DIR/data/ws_autostart.flag"
STATUS_FILE="$APP_DIR/data/ws_monitor_status.json"
WORKERS_FILE="$APP_DIR/data/ws_workers.pids"

# 确保目录存在
mkdir -p "$APP_DIR/data/logs" 2>/dev/null

# 权限策略：Web/PHP 与 WS 必须使用同一运行用户，避免 root 运行 WS 后
# SQLite/WAL/日志/PID 文件变成 root 属主，进而导致后台出现
# "PDOException: unable to open database file"。
WWW_USER=""
for candidate in www www-data nginx apache; do
    if id "$candidate" >/dev/null 2>&1; then
        WWW_USER="$candidate"
        break
    fi
done

# 创建目录并仅设置合理权限；不要使用 chmod -R 777。
mkdir -p "$APP_DIR/data/logs" 2>/dev/null
if [ -n "$WWW_USER" ] && [ "$(id -u)" = "0" ]; then
    chown -R "$WWW_USER":"$WWW_USER" "$APP_DIR/data" 2>/dev/null || chown -R "$WWW_USER" "$APP_DIR/data" 2>/dev/null
fi
chmod 750 "$APP_DIR/data" 2>/dev/null
chmod 750 "$APP_DIR/data/logs" 2>/dev/null

# 查找 PHP 可执行文件：必须 >= 7.4，多个版本时取最高的那个。
# 注意：宝塔同时装 5.6 和 7.4/8.x 时，/www/server/php/*/bin/php 按字典序展开是
# 56、72、74、80…，旧逻辑会直接拿到 5.6，ws_client.php 里的 ?? 语法在 5.6 下
# 会直接 Parse error（unexpected '?'），守护进程根本起不来。
PHP_MIN_ID=70400

php_id() {
    "$1" -r 'echo PHP_VERSION_ID;' 2>/dev/null | tr -dc '0-9'
}

find_php() {
    local best="" best_id=0 path id
    for path in /www/server/php/*/bin/php /usr/local/bin/php /usr/bin/php /opt/remi/php*/root/usr/bin/php; do
        [ -x "$path" ] || continue
        id=$(php_id "$path")
        [ -z "$id" ] && continue
        if [ "$id" -ge "$PHP_MIN_ID" ] && [ "$id" -gt "$best_id" ]; then
            best="$path"
            best_id="$id"
        fi
    done
    if [ -n "$best" ]; then
        echo "$best"
        return 0
    fi
    path=$(command -v php 2>/dev/null)
    if [ -n "$path" ] && [ -x "$path" ]; then
        id=$(php_id "$path")
        if [ -n "$id" ] && [ "$id" -ge "$PHP_MIN_ID" ]; then
            echo "$path"
            return 0
        fi
    fi
    return 1
}

# 没找到合格 PHP 时，把实际找到的版本写进日志，方便排查
any_php_version() {
    local path
    for path in /www/server/php/*/bin/php /usr/local/bin/php /usr/bin/php; do
        [ -x "$path" ] || continue
        echo "$path $("$path" -r 'echo PHP_VERSION;' 2>/dev/null)"
        return 0
    done
    path=$(command -v php 2>/dev/null)
    [ -n "$path" ] && echo "$path $("$path" -r 'echo PHP_VERSION;' 2>/dev/null)"
}

PHP_BIN=$(find_php)
if [ -z "$PHP_BIN" ]; then
    FOUND_PHP=$(any_php_version)
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] 错误: 没有找到 PHP >= 7.4 的可执行文件（查到的: ${FOUND_PHP:-无}）" >> "$MONITOR_LOG"
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] 请在宝塔「网站 → PHP 版本」确认已安装 7.4/8.x，或手动指定 PHP_BIN 路径" >> "$MONITOR_LOG"
    printf '{"running":false,"pid":0,"message":"php_version_too_low","last_check":"%s"}\n' \
        "$(date '+%Y-%m-%d %H:%M:%S')" > "$STATUS_FILE" 2>/dev/null
    exit 1
fi

PHP_VER=$("$PHP_BIN" -r 'echo PHP_VERSION;' 2>/dev/null)
# nohup 缺失时直接后台执行，避免 "nohup: not found" 导致守护进程起不来
NOHUP="$(command -v nohup 2>/dev/null)"

# 写入状态文件（供网页读取）
write_status() {
    local running=$1
    local pid=$2
    local msg=$3
    cat > "$STATUS_FILE" << EOF
{"running":$running,"pid":$pid,"message":"$msg","last_check":"$(date '+%Y-%m-%d %H:%M:%S')"}
EOF
}

# 检查进程是否存活
is_running() {
    if [ ! -f "$PID_FILE" ]; then
        return 1
    fi
    local pid=$(cat "$PID_FILE" 2>/dev/null)
    if [ -z "$pid" ]; then
        return 1
    fi
    # 必须确认是本项目的 ws_client.php，避免 PID 复用导致误判
    if [ -d "/proc/$pid" ]; then
        local cmdline=$(cat "/proc/$pid/cmdline" 2>/dev/null | tr '\0' ' ')
        if echo "$cmdline" | grep -q "ws_client.php"; then
            return 0
        fi
        return 1
    fi
    if ps -p "$pid" > /dev/null 2>&1; then
        return 0
    fi
    return 1
}

# 停止所有机器人子进程（先子后主，避免主进程被 kill 后子进程变孤儿继续收消息）
stop_workers() {
    local pids=""
    if [ -f "$WORKERS_FILE" ]; then
        pids=$(awk -F '\t' '{print $2}' "$WORKERS_FILE" 2>/dev/null)
    fi
    for f in "$APP_DIR"/data/ws_worker_*.pid; do
        [ -f "$f" ] || continue
        pids="$pids $(cat "$f" 2>/dev/null)"
    done
    pids=$(echo "$pids" | tr ' ' '\n' | grep -E '^[0-9]+$' | sort -u)
    [ -z "$pids" ] && return 0

    for p in $pids; do
        if [ -d "/proc/$p" ] && grep -q "ws_client.php" "/proc/$p/cmdline" 2>/dev/null; then
            kill -15 "$p" 2>/dev/null
        fi
    done
    local waited=0
    while [ $waited -lt 3 ]; do
        sleep 1
        waited=$((waited + 1))
        local left=0
        for p in $pids; do
            [ -d "/proc/$p" ] && left=$((left + 1))
        done
        [ $left -eq 0 ] && break
    done
    for p in $pids; do
        [ -d "/proc/$p" ] && kill -9 "$p" 2>/dev/null
    done
    rm -f "$APP_DIR"/data/ws_worker_*.pid 2>/dev/null
    rm -f "$WORKERS_FILE" 2>/dev/null
    return 0
}

# 获取当前 PID
get_pid() {
    if [ -f "$PID_FILE" ]; then
        cat "$PID_FILE" 2>/dev/null
    fi
}

# 启动守护进程
start_daemon() {
    if is_running; then
        local pid=$(get_pid)
        # 不写日志：cron 可能每几秒跑一次，重复的“已在运行”会把日志刷满
        write_status true "$pid" "already_running"
        return 0
    fi

    # 清理旧 PID/子进程列表文件（守护进程启动时会清理残留子进程）
    rm -f "$PID_FILE" 2>/dev/null
    rm -f "$WORKERS_FILE" 2>/dev/null

    echo "[$(date '+%Y-%m-%d %H:%M:%S')] 正在启动 WebSocket 守护进程（PHP $PHP_VER: $PHP_BIN）..." >> "$MONITOR_LOG"

    # 提前建好日志并交给 Web 用户：cron 以 root 运行时，>> 重定向会创建 root 属主
    # 的日志文件，之后以 www 身份运行的子进程再往同一文件追加就会 Permission denied。
    touch "$LOG_FILE" 2>/dev/null
    if [ -n "$WWW_USER" ] && [ "$(id -u)" = "0" ]; then
        chown "$WWW_USER":"$WWW_USER" "$LOG_FILE" 2>/dev/null || chown "$WWW_USER" "$LOG_FILE" 2>/dev/null
    fi
    chmod 660 "$LOG_FILE" 2>/dev/null

    # 使用与 Web/PHP 相同的用户启动，避免 root 创建 SQLite/WAL/PID 文件。
    if [ "$(id -u)" = "0" ] && [ -n "$WWW_USER" ] && command -v runuser >/dev/null 2>&1; then
        runuser -u "$WWW_USER" -- $NOHUP "$PHP_BIN" "$APP_DIR/ws_client.php" >> "$LOG_FILE" 2>&1 &
    elif [ "$(id -u)" = "0" ] && [ -n "$WWW_USER" ] && command -v su >/dev/null 2>&1; then
        su -s /bin/bash "$WWW_USER" -c "$NOHUP '$PHP_BIN' '$APP_DIR/ws_client.php' >> '$LOG_FILE' 2>&1 &" &
    else
        $NOHUP "$PHP_BIN" "$APP_DIR/ws_client.php" >> "$LOG_FILE" 2>&1 &
    fi
    local shell_pid=$!

    # 写入初始 PID（PHP 启动后会覆盖为自己的 PID）
    echo "$shell_pid" > "$PID_FILE"

    # 等待 PHP 进程初始化
    sleep 2

    # 验证进程是否启动成功
    if is_running; then
        local pid=$(get_pid)
        echo "[$(date '+%Y-%m-%d %H:%M:%S')] 启动成功 (PID:$pid)" >> "$MONITOR_LOG"
        write_status true "$pid" "started_by_monitor"
    else
        echo "[$(date '+%Y-%m-%d %H:%M:%S')] 启动失败，请检查日志: $LOG_FILE" >> "$MONITOR_LOG"
        # 把守护进程日志的最后几行带进监控日志，PHP 版本过低 / 语法错误一眼可见
        if [ -f "$LOG_FILE" ]; then
            tail -n 5 "$LOG_FILE" 2>/dev/null | while IFS= read -r line; do
                [ -n "$line" ] && echo "[$(date '+%Y-%m-%d %H:%M:%S')]   $line" >> "$MONITOR_LOG"
            done
            if tail -n 5 "$LOG_FILE" 2>/dev/null | grep -q "unexpected '\?'"; then
                echo "[$(date '+%Y-%m-%d %H:%M:%S')] 原因: 日志里有 unexpected '?'，通常是命令行 PHP 低于 7.4（当前 $PHP_BIN $PHP_VER）" >> "$MONITOR_LOG"
            fi
        fi
        write_status false 0 "start_failed"
        # 清理无效 PID 文件
        rm -f "$PID_FILE" 2>/dev/null
    fi
}

# 停止守护进程
stop_daemon() {
    local pid=$(get_pid)
    if [ -z "$pid" ]; then
        echo "[$(date '+%Y-%m-%d %H:%M:%S')] 守护进程未运行（无PID文件），检查残留子进程" >> "$MONITOR_LOG"
        stop_workers
        write_status false 0 "not_running"
        return 0
    fi

    if ! is_running; then
        echo "[$(date '+%Y-%m-%d %H:%M:%S')] 进程 $pid 已不存在，清理 PID 文件与残留子进程" >> "$MONITOR_LOG"
        stop_workers
        rm -f "$PID_FILE" 2>/dev/null
        write_status false 0 "already_stopped"
        return 0
    fi

    echo "[$(date '+%Y-%m-%d %H:%M:%S')] 正在停止守护进程 (PID:$pid)..." >> "$MONITOR_LOG"

    # 先停所有机器人子进程，再停守护进程
    stop_workers

    # 发送 SIGTERM
    kill -15 "$pid" 2>/dev/null

    # 等待最多 5 秒
    local waited=0
    while [ $waited -lt 5 ]; do
        sleep 1
        waited=$((waited + 1))
        if ! is_running; then
            break
        fi
    done

    # 如果还没退出，强制杀死
    if is_running; then
        echo "[$(date '+%Y-%m-%d %H:%M:%S')] SIGTERM 超时，发送 SIGKILL" >> "$MONITOR_LOG"
        kill -9 "$pid" 2>/dev/null
        sleep 1
    fi

    # 再停一次子进程（防止检查期间有新拉起的）
    stop_workers

    rm -f "$PID_FILE" 2>/dev/null
    rm -f "$WORKERS_FILE" 2>/dev/null
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] 守护进程已停止" >> "$MONITOR_LOG"
    write_status false 0 "stopped_by_monitor"
}

# 日志过大时原地截断，只保留最后 1MB（避免 ws_daemon.log 无限增长拖垮后台）
rotate_log_if_large() {
    local file="$1"
    local max_bytes=${2:-20971520}
    local keep_bytes=${3:-1048576}
    [ -f "$file" ] || return 0
    local size
    size=$(stat -c%s "$file" 2>/dev/null || wc -c < "$file" 2>/dev/null || echo 0)
    [ -z "$size" ] && return 0
    [ "$size" -le "$max_bytes" ] && return 0
    local tmp="${file}.rotate.$$"
    if tail -c "$keep_bytes" "$file" > "$tmp" 2>/dev/null; then
        cat "$tmp" > "$file" 2>/dev/null || true
    fi
    rm -f "$tmp" 2>/dev/null
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] 日志超过 $((max_bytes / 1024 / 1024))MB（当前 ${size} 字节），已截断并保留最后 $((keep_bytes / 1024))KB: $(basename "$file")" >> "$MONITOR_LOG"
}

# ==================== 主逻辑 ====================

# 0. 日志轮转（放在最前面，任何模式都生效）
rotate_log_if_large "$LOG_FILE"

# 1. 检查停止请求（最高优先级）
if [ -f "$STOP_FLAG" ]; then
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] 收到网页停止请求" >> "$MONITOR_LOG"
    stop_daemon
    rm -f "$STOP_FLAG" 2>/dev/null
    # 停止时也移除自动启动标记（用户主动停止，不自动重启）
    rm -f "$AUTOSTART_FILE" 2>/dev/null
    exit 0
fi

# 2. 检查启动请求
if [ -f "$START_FLAG" ]; then
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] 收到网页启动请求" >> "$MONITOR_LOG"
    start_daemon
    rm -f "$START_FLAG" 2>/dev/null
    # 启动成功后写入自动启动标记（保持运行）
    if is_running; then
        touch "$AUTOSTART_FILE" 2>/dev/null
    fi
    exit 0
fi

# 3. 自动重启检查
if [ -f "$AUTOSTART_FILE" ]; then
    if is_running; then
        # 进程正常运行，更新状态
        CURR_PID=$(get_pid)
        write_status true "$CURR_PID" "running"
    else
        echo "[$(date '+%Y-%m-%d %H:%M:%S')] 自动重启：进程已死，正在重启..." >> "$MONITOR_LOG"
        start_daemon
    fi
else
    # 未开启自动启动，仅更新状态
    if is_running; then
        CURR_PID=$(get_pid)
        write_status true "$CURR_PID" "running"
    else
        write_status false 0 "stopped"
    fi
fi
