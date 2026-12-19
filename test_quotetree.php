<?php
/**
 * 多级引用解析测试
 * 运行：php test_quotetree.php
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

echo "== 结构化文本解析 ==\n";
$text = "=== 消息 1 ===\n[消息内容]   你不觉得一个人脑袋转180很恐怖吗\n[消息类型] 引用消息\n[关联消息]\n--- 第1条 ---\n    [消息内容] <faceType=6,faceId=\"0\",ext=\"e30=\">\n    [消息类型] 引用消息\n    [附件1] 类型:动图 文件名:F501.jpg 尺寸:240x240 大小:10.0KB URL:https://example.com/a.jpg?x=1&y=2\n";
$nodes = parseQuoteStructuredText($text);
ok('解析出顶层节点', is_array($nodes) && count($nodes) === 1);
$top = $nodes[0] ?? [];
ok('顶层内容正确', ($top['content'] ?? '') === '你不觉得一个人脑袋转180很恐怖吗', $top['content'] ?? '');
ok('顶层类型为引用消息', ($top['message_type'] ?? '') === '引用消息');
ok('有 1 个关联子节点', count($top['children'] ?? []) === 1);
$child = $top['children'][0] ?? [];
ok('子节点包含表情标签', strpos($child['content'] ?? '', '<faceType=6') === 0, $child['content'] ?? '');
ok('子节点附件为图片类型', ($child['attachments'][0]['type'] ?? '') === 'image');
ok('子节点附件文件名正确', ($child['attachments'][0]['filename'] ?? '') === 'F501.jpg');
ok('子节点附件 URL 保留查询串', ($child['attachments'][0]['url'] ?? '') === 'https://example.com/a.jpg?x=1&y=2');
ok('附件大小与尺寸', ($child['attachments'][0]['size'] ?? '') === '10.0KB' && ($child['attachments'][0]['dimension'] ?? '') === '240x240');

echo "== 非结构化文本 ==\n";
ok('普通文本返回 null', parseQuoteStructuredText('普通的一条消息') === null);

echo "== 完整事件解析（msg_elements 无 msg_idx） ==\n";
$event = [
    'op' => 0,
    't' => 'GROUP_MESSAGE_CREATE',
    'd' => [
        'id' => 'MSG_Q',
        'content' => ' 吓哭了',
        'message_type' => 103,
        'message_scene' => ['ext' => ['msg_idx=REFIDX_OWN', 'ref_msg_idx=TMP_REF']],
        'msg_elements' => [[
            'content' => $text,
        ]],
    ],
];
$q = parseQuoteInfo($event);
ok('识别为引用消息', !empty($q['quote']));
$quote = $q['quote'] ?? [];
ok('引用正文抽取首层内容', ($quote['content'] ?? '') === '你不觉得一个人脑袋转180很恐怖吗', $quote['content'] ?? '');
ok('引用类型写入 quote_type', ($quote['quote_type'] ?? '') === '引用消息');
ok('返回 nested 树', !empty($quote['nested']) && count($quote['nested']) === 1);
ok('nested 带出附件', ($quote['nested'][0]['attachments'][0]['type'] ?? '') === 'image');
ok('ref_idx 正确', ($q['ref_idx'] ?? '') === 'TMP_REF');

echo "== 普通引用仍兼容 ==\n";
$event2 = [
    'op' => 0,
    't' => 'GROUP_MESSAGE_CREATE',
    'd' => [
        'content' => '好的',
        'message_type' => 103,
        'message_scene' => ['ext' => ['ref_msg_idx=IDX_1']],
        'msg_elements' => [[
            'msg_idx' => 'IDX_1',
            'message_type' => 0,
            'content' => '原始的一条被引用消息',
        ]],
    ],
];
$q2 = parseQuoteInfo($event2);
ok('普通引用内容正确', ($q2['quote']['content'] ?? '') === '原始的一条被引用消息');
ok('普通引用 nested 为空', empty($q2['quote']['nested']));
ok('普通引用无 quote_type', ($q2['quote']['quote_type'] ?? '') === '');

echo "\n========================================\n";
echo "通过 {$pass} 项，失败 {$fail} 项\n";
if ($fail) { foreach ($failures as $f) echo "  - {$f}\n"; exit(1); }
echo "========================================\n";
