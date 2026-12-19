<?php
/**
 * 官方接口调试 / 一键测试 API
 * POST action=debug  单次请求
 * POST action=run    批量测试（仅只读接口）
 */
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Shanghai');

require_once dirname(__DIR__, 2) . '/function.php';
require_once dirname(__DIR__, 2) . '/auth.php';

Auth::requireWriteProtection();
if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => '未登录或会话已过期'], JSON_UNESCAPED_UNICODE);
    exit;
}
// 认证完成，释放 Session 锁，避免批量接口测试期间阻塞其它后台请求
Auth::releaseSessionLock();

$action = $_POST['action'] ?? 'debug';
$appid = trim($_POST['appid'] ?? '');
if ($appid === '') {
    echo json_encode(['success' => false, 'message' => '请先选择机器人'], JSON_UNESCAPED_UNICODE);
    exit;
}
$bot = getBot($appid);
if (!$bot) {
    echo json_encode(['success' => false, 'message' => '机器人不存在'], JSON_UNESCAPED_UNICODE);
    exit;
}

/** 直接请求 token 接口（不走缓存） */
function apitest_fetch_token($bot) {
    $ch = curl_init(getApiTokenUrl());
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'appId' => $bot['appid'],
            'clientSecret' => $bot['secret'],
        ]),
    ]);
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $http = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
    curl_close($ch);
    return ['ok' => ($err === '' && $http >= 200 && $http < 300), 'http' => $http, 'body' => (string)$body, 'json' => json_decode((string)$body, true), 'error' => $err];
}

// ==================== 单次调试 ====================
if ($action === 'debug') {
    $method = strtoupper(trim($_POST['method'] ?? 'GET'));
    if (!in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        echo json_encode(['success' => false, 'message' => '不支持的请求方法'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $path = trim((string)($_POST['path'] ?? ''));
    // 只允许站内路径，禁止 //host 形式跳到别的域名
    if ($path === '' || $path[0] !== '/' || strpos($path, '//') !== false || preg_match('/[\s\x00-\x1f]/', $path)) {
        echo json_encode(['success' => false, 'message' => '路径必须以 / 开头，且不能包含 // 或空白字符'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $body = (string)($_POST['body'] ?? '');
    if ($method === 'GET') {
        $body = '';
    } elseif (trim($body) !== '') {
        $decoded = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            echo json_encode(['success' => false, 'message' => '请求体不是合法 JSON：' . json_last_error_msg()], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    $t0 = microtime(true);
    if ($path === '/app/getAppAccessToken') {
        $res = apitest_fetch_token($bot);
    } else {
        $res = botApiCall($bot, $method, $path, trim($body) === '' ? null : $body, 20);
    }
    $ms = intval(round((microtime(true) - $t0) * 1000));

    echo json_encode([
        'success' => true,
        'data' => [
            'ok' => !empty($res['ok']),
            'http' => intval($res['http'] ?? 0),
            'ms' => $ms,
            'size' => strlen((string)($res['body'] ?? '')),
            'body' => (string)($res['body'] ?? ''),
            'json' => $res['json'] ?? null,
            'error' => (string)($res['error'] ?? ''),
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ==================== 一键测试（只读接口） ====================
$ctx = [
    'group_id'   => trim($_POST['group_id'] ?? ''),
    'user_id'    => trim($_POST['user_id'] ?? ''),
    'guild_id'   => trim($_POST['guild_id'] ?? ''),
    'channel_id' => trim($_POST['channel_id'] ?? ''),
    'message_id' => trim($_POST['message_id'] ?? ''),
];
if ($ctx['group_id'] === '') {
    try {
        $row = db()->fetch("SELECT group_id FROM groups WHERE appid = ? AND group_id <> '' ORDER BY last_active DESC LIMIT 1", [$appid]);
        if ($row) $ctx['group_id'] = (string)$row['group_id'];
    } catch (Throwable $e) {}
}
if ($ctx['user_id'] === '') {
    try {
        $row = db()->fetch("SELECT user_id FROM users WHERE appid = ? AND user_id <> '' ORDER BY last_active DESC LIMIT 1", [$appid]);
        if ($row) $ctx['user_id'] = (string)$row['user_id'];
    } catch (Throwable $e) {}
}
if ($ctx['message_id'] === '') {
    try {
        $row = db()->fetch("SELECT message_id FROM messages WHERE appid = ? AND message_id <> '' ORDER BY id DESC LIMIT 1", [$appid]);
        if ($row) $ctx['message_id'] = (string)$row['message_id'];
    } catch (Throwable $e) {}
}

$only = isset($_POST['only']) && $_POST['only'] !== '' ? intval($_POST['only']) : -1;
$catalog = 官方接口清单();
$results = [];
$summary = ['ok' => 0, 'fail' => 0, 'skip' => 0, 'total' => 0];

foreach ($catalog as $idx => $item) {
    if ($only >= 0 && $only !== $idx) continue;

    $status = 'skip';
    $http = 0;
    $ms = 0;
    $message = '';
    $path = $item['path'];

    // 一键测试只跑只读 GET + token，写操作只展示不执行
    $isToken = ($item['method'] === 'POST' && $path === '/app/getAppAccessToken');
    if ($item['method'] !== 'GET' && !$isToken) {
        $message = '写操作，仅在「接口调试」手动发送';
    } else {
        $missing = [];
        // 目录里用 {group_openid}/{user_openid} 占位，上下文键名是 group_id/user_id
        $needMap = ['group_openid' => 'group_id', 'user_openid' => 'user_id'];
        foreach (($item['need'] ?? []) as $field) {
            $ctxKey = $needMap[$field] ?? $field;
            if (trim((string)($ctx[$ctxKey] ?? '')) === '') $missing[] = $field;
        }
        if (!empty($missing)) {
            $message = '缺少参数：' . implode(', ', $missing);
        } else {
            $path = strtr($path, [
                '{group_openid}' => rawurlencode($ctx['group_id']),
                '{user_openid}'  => rawurlencode($ctx['user_id']),
                '{guild_id}'     => rawurlencode($ctx['guild_id']),
                '{channel_id}'   => rawurlencode($ctx['channel_id']),
                '{message_id}'   => rawurlencode($ctx['message_id']),
            ]);
            // 附上默认查询参数
            if (!empty($item['query']) && is_array($item['query'])) {
                $qs = [];
                foreach ($item['query'] as $kv) $qs[] = rawurlencode($kv[0]) . '=' . rawurlencode($kv[1]);
                if ($qs) $path .= (strpos($path, '?') === false ? '?' : '&') . implode('&', $qs);
            }
            $t0 = microtime(true);
            $res = $isToken ? apitest_fetch_token($bot) : botApiCall($bot, $item['method'], $path, null, 12);
            $ms = intval(round((microtime(true) - $t0) * 1000));
            $http = intval($res['http'] ?? 0);
            if (!empty($res['ok'])) {
                $status = 'ok';
                $message = '正常';
            } else {
                $status = 'fail';
                $msg = (string)($res['error'] ?? '');
                if (is_array($res['json'] ?? null)) {
                    $detail = $res['json']['message'] ?? ($res['json']['msg'] ?? '');
                    $code = $res['json']['code'] ?? '';
                    if ($detail !== '') $msg = $detail;
                    if ($code !== '') $msg .= ($msg !== '' ? ' ' : '') . "（code {$code}）";
                }
                if ($msg === '') $msg = 'HTTP ' . $http;
                $message = trim($msg);
            }
        }
    }

    $summary[$status]++;
    $summary['total']++;
    $results[] = [
        'index'  => $idx,
        'group'  => $item['group'] ?? '其它',
        'name'   => $item['name'],
        'method' => $item['method'],
        'path'   => $path,
        'status' => $status,
        'http'   => $http,
        'ms'     => $ms,
        'message' => $message,
    ];
}

echo json_encode([
    'success' => true,
    'data' => [
        'bot' => ['appid' => $bot['appid'], 'nickname' => $bot['nickname'] ?? ''],
        'ctx' => $ctx,
        'results' => $results,
        'summary' => $summary,
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
