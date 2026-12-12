<?php
/**
 * 多机器人隔离测试：插件启用状态 + 事件去重
 * 运行：php test_multibot.php
 *
 * 回归点：
 *   1. A 机器人全部插件关闭不能影响 B 机器人
 *   2. 同一个事件 ID 推给两个机器人时，两个都要处理（去重必须按 appid）
 */

date_default_timezone_set('Asia/Shanghai');

$passCount = 0;
$failCount = 0;
$failures = [];

function ok($name, $cond, $extra = '') {
    global $passCount, $failCount, $failures;
    if ($cond) {
        $passCount++;
        echo "  [PASS] {$name}\n";
    } else {
        $failCount++;
        $failures[] = $name . ($extra !== '' ? " ({$extra})" : '');
        echo "  [FAIL] {$name}" . ($extra !== '' ? " - {$extra}" : '') . "\n";
    }
}

// 用真实代码 + 独立临时数据库，避免污染 data/bot.db
$tmp = rtrim(sys_get_temp_dir(), '/') . '/qqbot_multibot_test_' . getmypid() . '/';
@mkdir($tmp . 'data', 0777, true);
define('APP_ROOT', __DIR__ . '/');
require_once __DIR__ . '/db.php';
Database::getInstance($tmp . 'data/bot.db');
require_once __DIR__ . '/function.php';

echo "== 准备两个机器人 ==\n";
addBot('MULTI_A', 'secret-a', '正式');
addBot('MULTI_B', 'secret-b', '正式');
updateBot('MULTI_A', ['enabled' => 1]);
updateBot('MULTI_B', ['enabled' => 1]);
ok('两个机器人已写入', count(getBots()) >= 2);

$allPlugins = array_keys(获取插件启用配置('MULTI_A'));
ok('扫描到插件文件', count($allPlugins) > 0, count($allPlugins) . ' 个');

echo "== A 全部关闭，B 全部开启 ==\n";
foreach ($allPlugins as $name) {
    db()->execute(
        "INSERT OR IGNORE INTO plugin_status (appid, plugin_name, enabled) VALUES (?, ?, 0)",
        ['MULTI_A', $name]
    );
    db()->execute("UPDATE plugin_status SET enabled = 0 WHERE appid = ? AND plugin_name = ?", ['MULTI_A', $name]);
    db()->execute(
        "INSERT OR IGNORE INTO plugin_status (appid, plugin_name, enabled) VALUES (?, ?, 1)",
        ['MULTI_B', $name]
    );
    db()->execute("UPDATE plugin_status SET enabled = 1 WHERE appid = ? AND plugin_name = ?", ['MULTI_B', $name]);
}
$cfgA = 获取插件启用配置('MULTI_A');
$cfgB = 获取插件启用配置('MULTI_B');
ok('A 的插件全部关闭', count($cfgA) === 0, json_encode(array_keys($cfgA), JSON_UNESCAPED_UNICODE));
ok('B 的插件全部开启', count($cfgB) === count($allPlugins), count($cfgB) . '/' . count($allPlugins));
ok('两个机器人状态互不影响', count($cfgA) === 0 && count($cfgB) === count($allPlugins));

echo "== 单独恢复 A 的一个插件 ==\n";
$one = $allPlugins[0];
db()->execute("UPDATE plugin_status SET enabled = 1 WHERE appid = ? AND plugin_name = ?", ['MULTI_A', $one]);
$cfgA2 = 获取插件启用配置('MULTI_A');
ok('A 只有指定插件恢复', count($cfgA2) === 1 && isset($cfgA2[$one]), json_encode(array_keys($cfgA2), JSON_UNESCAPED_UNICODE));
ok('B 不受 A 恢复影响', count(获取插件启用配置('MULTI_B')) === count($allPlugins));
db()->execute("UPDATE plugin_status SET enabled = 0 WHERE appid = ? AND plugin_name = ?", ['MULTI_A', $one]);

echo "== 同一个事件 ID 推给两个机器人 ==\n";
$eid = 'MULTI-EVENT-SAME-001';
ok('A 未处理过该事件', !isEventProcessed($eid, 'MULTI_A'));
ok('B 未处理过该事件', !isEventProcessed($eid, 'MULTI_B'));
markEventProcessed($eid, 'MULTI_A');
ok('A 标记后 A 视为已处理', isEventProcessed($eid, 'MULTI_A'));
ok('A 标记后 B 仍视为未处理（关键回归）', !isEventProcessed($eid, 'MULTI_B'));
ok('B 可以正常处理同一事件', !isEventProcessed($eid, 'MULTI_B'), 'B 未被误判为重复');
markEventProcessed($eid, 'MULTI_B');
ok('B 标记后两边都已处理', isEventProcessed($eid, 'MULTI_A') && isEventProcessed($eid, 'MULTI_B'));
$dup = db()->fetchAll("SELECT appid FROM event_dedup WHERE event_id = ?", [$eid]);
ok('去重表按机器人保存两条记录', count($dup) === 2, json_encode($dup));

echo "== 同机器人重复事件仍被拦截 ==\n";
$eid2 = 'MULTI-EVENT-SAME-002';
markEventProcessed($eid2, 'MULTI_A');
markEventProcessed($eid2, 'MULTI_A');
$dup2 = db()->fetchAll("SELECT appid FROM event_dedup WHERE event_id = ?", [$eid2]);
ok('同 appid 重复写入不产生新记录', count($dup2) === 1, json_encode($dup2));
ok('另一个机器人仍可处理该事件', !isEventProcessed($eid2, 'MULTI_B'));

echo "== 空 appid 兼容（旧调用方式）==\n";
$eid3 = 'MULTI-EVENT-LEGACY';
ok('旧调用未标记时为 false', !isEventProcessed($eid3));
markEventProcessed($eid3);
ok('旧调用标记后可识别', isEventProcessed($eid3));

echo "== 批量关闭/开启的底层写入 ==\n";
$target = 'MULTI_B';
foreach ($allPlugins as $name) {
    db()->execute("UPDATE plugin_status SET enabled = 0 WHERE appid = ? AND plugin_name = ?", [$target, $name]);
}
ok('批量关闭后 B 无启用插件', count(获取插件启用配置($target)) === 0);
foreach ($allPlugins as $name) {
    db()->execute("UPDATE plugin_status SET enabled = 1 WHERE appid = ? AND plugin_name = ?", [$target, $name]);
}
ok('批量开启后 B 恢复全部插件', count(获取插件启用配置($target)) === count($allPlugins));
ok('A 始终保持关闭', count(获取插件启用配置('MULTI_A')) === 0);

// 清理临时库
foreach (glob($tmp . 'data/*') ?: [] as $f) @unlink($f);
@rmdir($tmp . 'data');
@rmdir($tmp);

echo "\n========================================\n";
echo "通过 {$passCount} 项，失败 {$failCount} 项\n";
if ($failCount > 0) {
    foreach ($failures as $f) echo "  - {$f}\n";
    exit(1);
}
echo "========================================\n";
