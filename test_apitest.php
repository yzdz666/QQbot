<?php
/**
 * 接口调试清单测试
 * 运行：php test_apitest.php
 */
date_default_timezone_set('Asia/Shanghai');

$pass = 0; $fail = 0; $failures = [];
function ok($name, $cond, $extra = '') {
    global $pass, $fail, $failures;
    if ($cond) { $pass++; echo "  [PASS] {$name}\n"; }
    else { $fail++; $failures[] = $name; echo "  [FAIL] {$name}" . ($extra !== '' ? " - {$extra}" : '') . "\n"; }
}

define('APP_ROOT', __DIR__ . '/');
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/function.php';

echo "== 接口清单 ==\n";
$catalog = 官方接口清单();
ok('清单条目 >= 90', count($catalog) >= 90, (string)count($catalog));

$byKey = [];
$badMethod = [];
$badPath = [];
$dup = [];
foreach ($catalog as $item) {
    if (!in_array($item['method'], ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], true)) $badMethod[] = $item['method'];
    if (!isset($item['path']) || $item['path'] === '' || $item['path'][0] !== '/' || strpos($item['path'], '//') !== false) $badPath[] = $item['path'] ?? '';
    $key = $item['method'] . ' ' . $item['path'];
    if (isset($byKey[$key])) $dup[] = $key;
    $byKey[$key] = true;
}
ok('请求方法都合法', empty($badMethod), implode(',', $badMethod));
ok('路径都以 / 开头且没有 //', empty($badPath), implode(',', $badPath));
ok('没有重复的 method+path', empty($dup), implode(',', $dup));

ok('包含群公告接口', isset($byKey['GET /v2/groups/{group_openid}/announces']));
ok('包含群信息接口', isset($byKey['GET /v2/groups/{group_openid}/info']));
ok('包含获取群成员列表', isset($byKey['GET /v2/groups/{group_openid}/members']));
ok('包含 Access Token 接口', isset($byKey['POST /app/getAppAccessToken']));
ok('包含网关地址接口', isset($byKey['GET /gateway']));
ok('包含发送群消息接口', isset($byKey['POST /v2/groups/{group_openid}/messages']));

$groups = [];
foreach ($catalog as $item) $groups[$item['group']] = true;
ok('分组数量 >= 15', count($groups) >= 15, (string)count($groups));

$ann = null;
foreach ($catalog as $item) {
    if ($item['method'] === 'GET' && $item['path'] === '/v2/groups/{group_openid}/announces') { $ann = $item; break; }
}
ok('群公告有默认查询参数', !empty($ann['query']), json_encode($ann['query'] ?? null));
ok('群公告默认 limit=10', $ann && in_array(['limit', '10'], $ann['query'], true));

echo "== 群公告函数 ==\n";
ok('获取群公告 函数存在', function_exists('获取群公告'));
$r = 获取群公告(['appid' => 'X', 'secret' => 'Y', 'env' => '正式'], '');
ok('空群 OpenID 返回失败', empty($r['ok']) && $r['error'] !== '');

echo "\n========================================\n";
echo "通过 {$pass} 项，失败 {$fail} 项\n";
if ($fail) { foreach ($failures as $f) echo "  - {$f}\n"; exit(1); }
echo "========================================\n";
