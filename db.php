<?php
/**
 * 数据库抽象层 - SQLite
 * 替代原有的JSON文件存储，提供高性能数据持久化
 */

class Database {
    private static $instance = null;
    private $pdo = null;
    private $dbPath;

    private function __construct($dbPath) {
        $this->dbPath = $dbPath;
        $dir = dirname($dbPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        // SQLite 不仅需要 bot.db 可写，还需要 data 目录可写（创建 -journal/-wal/-shm）。
        // 如果目录/文件由 root 创建，直接运行 WS 会让后台 Web 用户无法访问数据库。
        if (!is_dir($dir) || !is_readable($dir) || !is_writable($dir)) {
            throw new RuntimeException('SQLite 数据目录不可写: ' . $dir . '；请让 Web/PHP 用户拥有 data 目录写权限，并使用同一用户运行 ws_client.php。');
        }
        if (file_exists($dbPath) && (!is_readable($dbPath) || !is_writable($dbPath))) {
            throw new RuntimeException('SQLite 数据库文件不可读写: ' . $dbPath . '；请修复文件属主/权限。');
        }
        $this->pdo = new PDO('sqlite:' . $dbPath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->exec('PRAGMA journal_mode = WAL');
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('PRAGMA busy_timeout = 5000');
        $this->ensureDataHtaccess($dir);
        $this->initTables();
    }

    /**
     * 自愈防护: data/.htaccess 缺失时自动补建 (拒绝 Apache 直接访问数据库/日志/会话文件)
     * 三层防护之一 (另两层: router.php 403 + nginx 配置见文档), 防止 bot.db 被匿名下载
     */
    private function ensureDataHtaccess($dir) {
        $ht = $dir . '/.htaccess';
        if (is_file($ht)) return;
        $content = "# 拒绝一切 Web 访问 (Apache 2.4+)\n"
                 . "# SQLite 数据库/日志/会话文件包含: 管理员密码哈希、机器人 AppSecret、会话 token、代发签名密钥\n"
                 . "Require all denied\n\n"
                 . "# Apache 2.2 兼容\n"
                 . "<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n";
        if (is_writable($dir)) {
            @file_put_contents($ht, $content);
            @chmod($ht, 0644);
        }
    }

    public static function getInstance($dbPath = null) {
        if (self::$instance === null) {
            if ($dbPath === null) {
                // 优先使用 APP_ROOT（支持二三级目录部署）
                $root = defined('APP_ROOT') ? APP_ROOT : __DIR__ . '/';
                $dbPath = $root . 'data/bot.db';
            }
            self::$instance = new self($dbPath);
        }
        return self::$instance;
    }

    /**
     * 断开并重新建立连接
     * fork 子进程必须调用：父进程创建的 PDO/SQLite 文件句柄不能被子进程共用，
     * 否则并发读写会出现 "database is locked" 或事务状态错乱。
     */
    public function reconnect() {
        $this->pdo = null;
        $this->pdo = new PDO('sqlite:' . $this->dbPath);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->exec('PRAGMA journal_mode = WAL');
        $this->pdo->exec('PRAGMA foreign_keys = ON');
        $this->pdo->exec('PRAGMA busy_timeout = 5000');
    }

    private function initTables() {
        $sqls = [
            // 管理员表
            "CREATE TABLE IF NOT EXISTS admin (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL,
                password TEXT NOT NULL,
                created_at TEXT DEFAULT (datetime('now','localtime'))
            )",

            // 机器人配置表
            "CREATE TABLE IF NOT EXISTS bots (
                appid TEXT PRIMARY KEY,
                secret TEXT NOT NULL,
                env TEXT DEFAULT '正式',
                ws_enabled INTEGER DEFAULT 0,
                ws_url TEXT DEFAULT '',
                enabled INTEGER DEFAULT 1,
                robot_qq TEXT DEFAULT '',
                owner_ids TEXT DEFAULT '[]',
                nickname TEXT DEFAULT '',
                avatar TEXT DEFAULT '',
                created_at TEXT DEFAULT (datetime('now','localtime'))
            )",

            // 通用键值存储表（替代JSON文件读写）
            "CREATE TABLE IF NOT EXISTS kv_store (
                namespace TEXT NOT NULL,
                key TEXT NOT NULL,
                value TEXT,
                updated_at TEXT DEFAULT (datetime('now','localtime')),
                PRIMARY KEY (namespace, key)
            )",

            // 插件启用状态表
            "CREATE TABLE IF NOT EXISTS plugin_status (
                appid TEXT NOT NULL,
                plugin_name TEXT NOT NULL,
                enabled INTEGER DEFAULT 1,
                PRIMARY KEY (appid, plugin_name)
            )",

            // WebSocket 多机器人：每个机器人一条连接状态（独立子进程上报，避免并发覆盖）
            "CREATE TABLE IF NOT EXISTS ws_bot_status (
                appid TEXT PRIMARY KEY,
                status TEXT DEFAULT 'unknown',
                message TEXT DEFAULT '',
                pid INTEGER DEFAULT 0,
                updated_at TEXT DEFAULT (datetime('now','localtime'))
            )",

            // 自定义 API（后台可视化配置的触发 → 请求 → 取值 → 发送）
            "CREATE TABLE IF NOT EXISTS custom_apis (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL DEFAULT '',
                category TEXT DEFAULT '',
                icon TEXT DEFAULT '',
                description TEXT DEFAULT '',
                enabled INTEGER DEFAULT 1,
                trigger_type TEXT DEFAULT 'message',
                event_type TEXT DEFAULT '',
                event_filter TEXT DEFAULT '',
                trigger TEXT DEFAULT '',
                match_mode TEXT DEFAULT 'exact',
                scope TEXT DEFAULT 'all',
                permission TEXT DEFAULT 'all',
                method TEXT DEFAULT 'GET',
                url TEXT DEFAULT '',
                headers TEXT DEFAULT '',
                body TEXT DEFAULT '',
                timeout INTEGER DEFAULT 20,
                parse TEXT DEFAULT 'json',
                extracts TEXT DEFAULT '[]',
                reply_type TEXT DEFAULT 'text',
                reply_template TEXT DEFAULT '',
                error_template TEXT DEFAULT '',
                created_at TEXT DEFAULT (datetime('now','localtime')),
                updated_at TEXT DEFAULT (datetime('now','localtime'))
            )",

            // 消息日志表
            "CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                appid TEXT NOT NULL,
                direction TEXT NOT NULL,
                source_type TEXT,
                target_id TEXT,
                user_id TEXT,
                content_type TEXT,
                content TEXT,
                message_id TEXT,
                raw_data TEXT,
                user_name TEXT DEFAULT '',
                user_avatar TEXT DEFAULT '',
                group_nickname TEXT DEFAULT '',
                created_at TEXT DEFAULT (datetime('now','localtime'))
            )",
            "CREATE INDEX IF NOT EXISTS idx_messages_appid ON messages(appid)",
            "CREATE INDEX IF NOT EXISTS idx_messages_target ON messages(target_id)",
            "CREATE INDEX IF NOT EXISTS idx_messages_direction ON messages(direction)",
            "CREATE INDEX IF NOT EXISTS idx_messages_created ON messages(created_at)",

            // 系统日志表
            "CREATE TABLE IF NOT EXISTS system_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                appid TEXT,
                log_type TEXT NOT NULL,
                content TEXT,
                level TEXT DEFAULT 'INFO',
                created_at TEXT DEFAULT (datetime('now','localtime'))
            )",
            "CREATE INDEX IF NOT EXISTS idx_syslogs_appid ON system_logs(appid)",
            "CREATE INDEX IF NOT EXISTS idx_syslogs_type ON system_logs(log_type)",
            "CREATE INDEX IF NOT EXISTS idx_syslogs_created ON system_logs(created_at)",

            // 事件去重表
            // 事件去重表：按 (appid, event_id) 唯一。
            // 不能只用 event_id：多个机器人可能收到同一个事件 ID（同群同一条消息），
            // 共用主键会让第二个机器人把事件当成"重复"直接丢弃，表现为插件全部不触发。
            "CREATE TABLE IF NOT EXISTS event_dedup (
                appid TEXT NOT NULL DEFAULT '',
                event_id TEXT NOT NULL,
                created_at TEXT DEFAULT (datetime('now','localtime')),
                PRIMARY KEY (appid, event_id)
            )",

            // 会话表
            "CREATE TABLE IF NOT EXISTS sessions (
                token TEXT PRIMARY KEY,
                ip TEXT,
                created_at TEXT DEFAULT (datetime('now','localtime')),
                expires_at TEXT
            )",

            // IP访问记录表
            "CREATE TABLE IF NOT EXISTS ip_records (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ip TEXT NOT NULL,
                success INTEGER DEFAULT 0,
                created_at TEXT DEFAULT (datetime('now','localtime'))
            )",
            "CREATE INDEX IF NOT EXISTS idx_iprecords_ip ON ip_records(ip)",

            // 统计表
            "CREATE TABLE IF NOT EXISTS statistics (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                appid TEXT,
                stat_date TEXT,
                active_users INTEGER DEFAULT 0,
                active_groups INTEGER DEFAULT 0,
                total_messages INTEGER DEFAULT 0,
                receive_count INTEGER DEFAULT 0,
                send_count INTEGER DEFAULT 0,
                detail TEXT,
                UNIQUE(appid, stat_date)
            )",

            // 用户表
            "CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                appid TEXT NOT NULL,
                user_id TEXT NOT NULL,
                nickname TEXT DEFAULT '',
                avatar TEXT DEFAULT '',
                remark TEXT DEFAULT '',
                first_seen TEXT DEFAULT (datetime('now','localtime')),
                last_active TEXT DEFAULT (datetime('now','localtime')),
                UNIQUE(appid, user_id)
            )",

            // 群组表
            "CREATE TABLE IF NOT EXISTS groups (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                appid TEXT NOT NULL,
                group_id TEXT NOT NULL,
                group_name TEXT DEFAULT '',
                union_group_openid TEXT DEFAULT '',
                remark TEXT DEFAULT '',
                custom_avatar TEXT DEFAULT '',
                status TEXT DEFAULT 'active',
                dismissed_at TEXT DEFAULT '',
                first_seen TEXT DEFAULT (datetime('now','localtime')),
                last_active TEXT DEFAULT (datetime('now','localtime')),
                UNIQUE(appid, group_id)
            )",

            // 群备注表
            "CREATE TABLE IF NOT EXISTS group_remarks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                appid TEXT NOT NULL,
                group_id TEXT NOT NULL,
                name TEXT,
                qq TEXT,
                UNIQUE(appid, group_id, name)
            )",

            // AI配置表
            "CREATE TABLE IF NOT EXISTS ai_config (
                id INTEGER PRIMARY KEY,
                base_url TEXT DEFAULT '',
                api_key TEXT DEFAULT '',
                model TEXT DEFAULT 'gpt-4o-mini'
            )",

            // 系统设置表
            "CREATE TABLE IF NOT EXISTS settings (
                key TEXT PRIMARY KEY,
                value TEXT,
                updated_at TEXT DEFAULT (datetime('now','localtime'))
            )",

            // 插件市场安装记录（用于更新检测/卸载）
            "CREATE TABLE IF NOT EXISTS market_installed (
                plugin_name TEXT PRIMARY KEY,
                slug TEXT DEFAULT '',
                version TEXT DEFAULT '',
                sha256 TEXT DEFAULT '',
                source TEXT DEFAULT '',
                installed_at TEXT DEFAULT (datetime('now','localtime')),
                updated_at TEXT DEFAULT (datetime('now','localtime'))
            )",
        ];

        foreach ($sqls as $sql) {
            $this->pdo->exec($sql);
        }

        // ==================== 数据库迁移：为已有表添加新字段 ====================
        $this->migrateColumns();

        // ==================== 数据库迁移：事件去重改为按机器人隔离 ====================
        $this->migrateEventDedup();

        // 插入默认AI配置
        $count = $this->pdo->query("SELECT COUNT(*) FROM ai_config")->fetchColumn();
        if ($count == 0) {
            $this->pdo->prepare("INSERT INTO ai_config (id, base_url, api_key, model) VALUES (1, '', '', 'gpt-4o-mini')")->execute();
        }
    }

    /**
     * 数据库迁移：检查并添加缺失的列
     * 确保 SQLite 已有表能获得新增字段
     */
    private function migrateColumns() {
        $migrations = [
            'users' => [
                'remark' => "ALTER TABLE users ADD COLUMN remark TEXT DEFAULT ''",
                'avatar' => "ALTER TABLE users ADD COLUMN avatar TEXT DEFAULT ''",
            ],
            'groups' => [
                'remark'         => "ALTER TABLE groups ADD COLUMN remark TEXT DEFAULT ''",
                'custom_avatar'  => "ALTER TABLE groups ADD COLUMN custom_avatar TEXT DEFAULT ''",
                'status'         => "ALTER TABLE groups ADD COLUMN status TEXT DEFAULT 'active'",
                'dismissed_at'   => "ALTER TABLE groups ADD COLUMN dismissed_at TEXT DEFAULT ''",
                // 官方 20261116 新增：群统一标识（绑定 3 方应用后可用于跨应用关联群 openid）
                'union_group_openid' => "ALTER TABLE groups ADD COLUMN union_group_openid TEXT DEFAULT ''",
                'group_finger_memo'  => "ALTER TABLE groups ADD COLUMN group_finger_memo TEXT DEFAULT ''",
                'group_class_text'   => "ALTER TABLE groups ADD COLUMN group_class_text TEXT DEFAULT ''",
                'group_tags'         => "ALTER TABLE groups ADD COLUMN group_tags TEXT DEFAULT ''",
                'group_member_num'   => "ALTER TABLE groups ADD COLUMN group_member_num INTEGER DEFAULT 0",
                'info_updated_at'    => "ALTER TABLE groups ADD COLUMN info_updated_at TEXT DEFAULT ''",
            ],
            'bots' => [
                'robot_qq'  => "ALTER TABLE bots ADD COLUMN robot_qq TEXT DEFAULT ''",
                'owner_ids' => "ALTER TABLE bots ADD COLUMN owner_ids TEXT DEFAULT '[]'",
                'nickname'  => "ALTER TABLE bots ADD COLUMN nickname TEXT DEFAULT ''",
                'avatar'    => "ALTER TABLE bots ADD COLUMN avatar TEXT DEFAULT ''",
            ],
            'messages' => [
                'is_retracted' => "ALTER TABLE messages ADD COLUMN is_retracted INTEGER DEFAULT 0",
                'user_name' => "ALTER TABLE messages ADD COLUMN user_name TEXT DEFAULT ''",
                'user_avatar' => "ALTER TABLE messages ADD COLUMN user_avatar TEXT DEFAULT ''",
                'group_nickname' => "ALTER TABLE messages ADD COLUMN group_nickname TEXT DEFAULT ''",
            ],
            'custom_apis' => [
                'trigger_type' => "ALTER TABLE custom_apis ADD COLUMN trigger_type TEXT DEFAULT 'message'",
                'event_type'   => "ALTER TABLE custom_apis ADD COLUMN event_type TEXT DEFAULT ''",
                'event_filter' => "ALTER TABLE custom_apis ADD COLUMN event_filter TEXT DEFAULT ''",
            ],
        ];

        foreach ($migrations as $table => $columns) {
            // 获取表的所有列名
            $stmt = $this->pdo->query("PRAGMA table_info({$table})");
            if ($stmt === false) continue; // 表不存在则跳过
            $existingCols = [];
            while ($row = $stmt->fetch()) {
                $existingCols[] = $row['name'];
            }

            foreach ($columns as $colName => $alterSql) {
                if (!in_array($colName, $existingCols)) {
                    try {
                        $this->pdo->exec($alterSql);
                    } catch (Exception $e) {
                        // 列可能已存在，忽略错误
                    }
                }
            }
        }
    }

    /**
     * 迁移 event_dedup：旧库主键是 event_id，多机器人会互相顶掉事件。
     * SQLite 不能直接改主键，这里重建表；去重数据只保留 3 天，丢失无影响。
     */
    private function migrateEventDedup() {
        try {
            $cols = $this->pdo->query("PRAGMA table_info(event_dedup)")->fetchAll();
            if (empty($cols)) return;

            $pk = [];
            foreach ($cols as $c) {
                if (intval($c['pk']) > 0) $pk[intval($c['pk'])] = $c['name'];
            }
            ksort($pk);
            if (count($pk) === 2 && $pk[1] === 'appid' && $pk[2] === 'event_id') {
                return; // 已是新结构
            }

            $this->pdo->exec('BEGIN IMMEDIATE');
            $this->pdo->exec("ALTER TABLE event_dedup RENAME TO event_dedup_old");
            $this->pdo->exec("CREATE TABLE event_dedup (
                appid TEXT NOT NULL DEFAULT '',
                event_id TEXT NOT NULL,
                created_at TEXT DEFAULT (datetime('now','localtime')),
                PRIMARY KEY (appid, event_id)
            )");
            // 旧数据的 appid 可能是 NULL，统一成空串；同一 event_id 只保留一条
            $this->pdo->exec("INSERT OR IGNORE INTO event_dedup (appid, event_id, created_at)
                SELECT COALESCE(appid, ''), event_id, created_at FROM event_dedup_old");
            $this->pdo->exec("DROP TABLE event_dedup_old");
            $this->pdo->exec('COMMIT');
        } catch (Throwable $e) {
            try { $this->pdo->exec('ROLLBACK'); } catch (Throwable $e2) {}
        }
    }

    public function getPdo() {
        return $this->pdo;
    }

    // 通用查询
    public function query($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function fetch($sql, $params = []) {
        return $this->query($sql, $params)->fetch();
    }

    public function fetchAll($sql, $params = []) {
        return $this->query($sql, $params)->fetchAll();
    }

    public function fetchColumn($sql, $params = []) {
        return $this->query($sql, $params)->fetchColumn();
    }

    public function execute($sql, $params = []) {
        return $this->query($sql, $params)->rowCount();
    }

    public function lastInsertId() {
        return $this->pdo->lastInsertId();
    }

    // KV存储 - 替代原 写()/读() 函数
    public function kvSet($namespace, $key, $value) {
        // 兼容原版：原版用json_encode存整个文件，单个值直接存原始类型
        // JSON_UNESCAPED_SLASHES: 存储 URL 不再被转义为 \/ (保持 / 原样, 与解码行为无关)
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } elseif (is_bool($value)) {
            $value = $value ? '1' : '0';
        } elseif (is_null($value)) {
            $value = '';
        } else {
            $value = (string)$value;
        }
        $this->execute(
            "INSERT OR IGNORE INTO kv_store (namespace, key, value, updated_at) VALUES (?, ?, ?, datetime('now','localtime'))",
            [$namespace, $key, $value]
        );
        return $this->execute(
            "UPDATE kv_store SET value = ?, updated_at = datetime('now','localtime') WHERE namespace = ? AND key = ?",
            [$value, $namespace, $key]
        );
    }

    public function kvGet($namespace, $key, $default = null) {
        $row = $this->fetch("SELECT value FROM kv_store WHERE namespace = ? AND key = ?", [$namespace, $key]);
        if ($row === false) return $default;
        $val = $row['value'];
        // 尝试json_decode，但仅在值看起来像JSON时才解码
        if ($val !== null && $val !== '' && ($val[0] === '{' || $val[0] === '[')) {
            $decoded = json_decode($val, true);
            if ($decoded !== null) return $decoded;
        }
        // 尝试还原数字类型（含布尔兼容：1/0 在PHP弱类型中等价于true/false）
        // 安全限制: 仅当无前导零且长度≤15位时才转为int，
        // 避免openid/AppID/雪花消息ID等长纯数字字符串被错误转换丢失前导零或精度
        if (is_numeric($val) && $val !== '') {
            if (strpos($val, '.') === false
                && ctype_digit(ltrim($val, '-'))
                && strlen(ltrim($val, '-')) <= 15
                && (strlen($val) === 1 || $val[0] !== '0')
                && (string)(int)$val === $val) {
                return (int)$val;
            }
            $floatVal = (float)$val;
            if ((string)$floatVal === $val) {
                return $floatVal;
            }
        }
        return $val;
    }

    public function kvGetAll($namespace) {
        $rows = $this->fetchAll("SELECT key, value FROM kv_store WHERE namespace = ?", [$namespace]);
        $result = [];
        foreach ($rows as $row) {
            $decoded = json_decode($row['value'], true);
            $result[$row['key']] = $decoded !== null ? $decoded : $row['value'];
        }
        return $result;
    }

    public function kvDelete($namespace, $key) {
        return $this->execute("DELETE FROM kv_store WHERE namespace = ? AND key = ?", [$namespace, $key]);
    }

    public function kvDeleteNamespace($namespace) {
        return $this->execute("DELETE FROM kv_store WHERE namespace = ?", [$namespace]);
    }

    // 设置管理
    public function setSetting($key, $value) {
        $value = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string)$value;
        $this->execute(
            "INSERT OR IGNORE INTO settings (key, value, updated_at) VALUES (?, ?, datetime('now','localtime'))",
            [$key, $value]
        );
        return $this->execute(
            "UPDATE settings SET value = ?, updated_at = datetime('now','localtime') WHERE key = ?",
            [$value, $key]
        );
    }

    public function getSetting($key, $default = null) {
        $row = $this->fetch("SELECT value FROM settings WHERE key = ?", [$key]);
        if ($row === false) return $default;
        $decoded = json_decode($row['value'], true);
        return $decoded !== null ? $decoded : $row['value'];
    }

    public function getAllSettings() {
        $rows = $this->fetchAll("SELECT key, value FROM settings");
        $result = [];
        foreach ($rows as $row) {
            $decoded = json_decode($row['value'], true);
            $result[$row['key']] = $decoded !== null ? $decoded : $row['value'];
        }
        return $result;
    }
}

// 全局辅助函数
function db() {
    return Database::getInstance();
}
