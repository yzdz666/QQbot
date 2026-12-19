<?php
/**
 * 大日志读取 / 会话锁释放 回归测试
 * 运行：php test_logtail.php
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
require_once __DIR__ . '/auth.php';

$tmpDir = sys_get_temp_dir() . '/qqbot_logtail_' . getmypid();
@mkdir($tmpDir, 0777, true);

echo "== 读文件尾部行 ==\n";
ok('文件不存在返回空数组', 读文件尾部行($tmpDir . '/nope.log', 10) === []);

$normal = $tmpDir . '/normal.log';
file_put_contents($normal, "line1\nline2\nline3\nline4\nline5\n");
$tail = 读文件尾部行($normal, 3);
ok('取末尾 3 行且顺序正确', $tail === ['line3', 'line4', 'line5'], implode('|', $tail));
ok('行数大于总行数时返回全部', 读文件尾部行($normal, 99) === ['line1', 'line2', 'line3', 'line4', 'line5']);

$withBlank = $tmpDir . '/blank.log';
file_put_contents($withBlank, "a\n\n\nb\n\nc\n\n");
ok('默认跳过空行', 读文件尾部行($withBlank, 10) === ['a', 'b', 'c']);
$keep = 读文件尾部行($withBlank, 10, 4096, false);
ok('skipEmpty=false 保留内部空行', in_array('', $keep, true) && $keep[0] === 'a');

// 大文件：只读末尾，内存占用应远小于文件体积
$big = $tmpDir . '/big.log';
$fh = fopen($big, 'wb');
$line = str_repeat('日志内容-', 8); // 约 100+ 字节
$totalLines = 90000; // 约 9MB+
for ($i = 1; $i <= $totalLines; $i++) {
    fwrite($fh, sprintf("[2026-12-19 22:00:00] [守护进程] 第%06d行 %s\n", $i, $line));
}
fclose($fh);
$bigSize = filesize($big);
$memBefore = memory_get_usage(true);
$bigTail = 读文件尾部行($big, 50);
$memDelta = memory_get_usage(true) - $memBefore;
$lastLine = $bigTail ? end($bigTail) : '';
ok('大文件（' . round($bigSize / 1048576, 1) . 'MB）返回 50 行', count($bigTail) === 50);
ok('大文件最后一行正确', strpos($lastLine, sprintf('第%06d行', $totalLines)) !== false, $lastLine);
ok('只读尾部，内存增量 < 4MB', $memDelta < 4 * 1024 * 1024, 'delta=' . $memDelta);

// 从中间截断时丢弃不完整首行
$firstTail = $bigTail[0] ?? '';
ok('截断后的首行仍是完整行（以 [ 开头）', strpos($firstTail, '[2026-12-19') === 0, substr($firstTail, 0, 30));

echo "== 流式遍历 ==\n";
$count = 遍历文件行($normal, function ($line) { return true; });
ok('遍历文件行统计全部行', $count === 5, (string)$count);
$seen = 0;
$count2 = 遍历文件行($normal, function ($line) use (&$seen) {
    $seen++;
    return $seen < 2 ? true : false; // 第 2 行后停止
});
ok('回调返回 false 提前停止', $count2 === 2 && $seen === 2, "count={$count2}");

$yielded = [];
foreach (读取文件行($withBlank) as $l) $yielded[] = $l;
ok('生成器逐行输出', $yielded === ['a', '', '', 'b', '', 'c', ''], json_encode($yielded, JSON_UNESCAPED_UNICODE));
ok('遍历不存在的文件返回 0', 遍历文件行($tmpDir . '/nope.log', function ($l) {}) === 0);

echo "== Session 锁释放 ==\n";
ok('Auth::releaseSessionLock 方法存在', method_exists('Auth', 'releaseSessionLock'));
$apiSource = file_get_contents(__DIR__ . '/admin/api.php');
ok('main API 认证后释放 Session 锁', strpos($apiSource, 'Auth::releaseSessionLock();') !== false);
ok('ws_status 不再用 file() 整读守护日志', strpos($apiSource, 'file($logFile') === false && strpos($apiSource, '读文件尾部行($logFile') !== false);
$updateSource = file_get_contents(__DIR__ . '/admin/api/update.php');
ok('更新接口在 switch 前释放 Session 锁', strpos($updateSource, 'Auth::releaseSessionLock();') !== false);
$chatSource = file_get_contents(__DIR__ . '/admin/api/chat.php');
ok('聊天接口不再整文件 file_get_contents 日志', strpos($chatSource, 'file_get_contents($latestLog)') === false);
ok('聊天接口使用流式/尾部读取', strpos($chatSource, '遍历文件行(') !== false && strpos($chatSource, '读文件尾部行(') !== false && strpos($chatSource, '读取文件行(') !== false);

// 清理
foreach (glob($tmpDir . '/*') ?: [] as $f) @unlink($f);
@rmdir($tmpDir);

echo "\n========================================\n";
echo "通过 {$pass} 项，失败 {$fail} 项\n";
if ($fail) { foreach ($failures as $f) echo "  - {$f}\n"; exit(1); }
echo "========================================\n";
