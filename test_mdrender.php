<?php
/**
 * 聊天记录 Markdown 渲染回归测试（表格 / 官方语法）
 * 运行：php test_mdrender.php
 */
$pass = 0; $fail = 0; $failures = [];
function ok($name, $cond, $extra = '') {
    global $pass, $fail, $failures;
    if ($cond) { $pass++; echo "  [PASS] {$name}\n"; }
    else { $fail++; $failures[] = $name; echo "  [FAIL] {$name}" . ($extra !== '' ? " - {$extra}" : '') . "\n"; }
}

$src = file_get_contents(__DIR__ . '/admin/chat.php');

echo "== 表格渲染实现 ==\n";
ok('表格拆分函数存在', strpos($src, 'function splitMdTableRow') !== false);
ok('GFM 分隔行识别存在', strpos($src, 'function isMdTableSeparator') !== false);
ok('对齐解析存在', strpos($src, 'function mdTableAlign') !== false);
ok('表格构建函数存在', strpos($src, 'function buildMdTable') !== false);
ok('单元格行内渲染存在', strpos($src, 'function renderMdInline') !== false);
ok('renderMarkdown 中提取表格占位', strpos($src, 'tableStore.push(buildMdTable(') !== false);
ok('最后还原表格占位', strpos($src, "\\uE002T(\\d+)\\uE002") !== false);
ok('表格样式容器存在', strpos($src, '.chat-md-table-wrap') !== false && strpos($src, '.chat-md-table {') !== false);
ok('表格横向滚动', strpos($src, 'overflow-x: auto;') !== false);
ok('表头底色与斑马纹样式', strpos($src, '.chat-md-table thead th') !== false && strpos($src, 'nth-child(even)') !== false);
ok('气泡允许收缩不撑宽页面', strpos($src, "white-space: normal;\n    min-width: 0;") !== false);

echo "== 官方 Markdown 语法 ==\n";
ok('下划线强调 * / _ 统一处理', strpos($src, 'function applyMdEmphasis') !== false
    && strpos($src, '__([^_\\n]+?)__') !== false
    && strpos($src, '_([^_\\n]+?)_') !== false);
ok('自动链接 <https://...>', strpos($src, 'function applyMdAutolink') !== false
    && strpos($src, '&lt;((?:https?:\\/\\/|mailto:)') !== false);
ok('*** 作为水平分割线', strpos($src, "/^(?:-{3,}|\\*{3,}|_{3,})$/gm") !== false);
ok('嵌套列表构建函数存在', strpos($src, 'function buildMdListHtml') !== false);
ok('列表块提取支持空行续接', strpos($src, 'listStore.push(buildMdListHtml(items))') !== false);
ok('列表占位最后还原', strpos($src, "\\uE002L(\\d+)\\uE002") !== false);
ok('多行引用合并为同一 blockquote', strpos($src, '(?:<blockquote>[^\\n]*<\\/blockquote>\\n?)+') !== false
    && strpos($src, "replace(/<\\/blockquote>\\s*<blockquote>/g, '\\n')") !== false);
ok('图片尺寸按比例不裁切', strpos($src, 'style="width:\' + w + \'px;height:auto"') !== false
    && strpos($src, 'object-fit: contain;') !== false);
ok('表格单元格复用强调/链接/图片/提及', strpos($src, 's = applyMdEmphasis(s);') !== false
    && strpos($src, 'mdImageHtml);') !== false
    && strpos($src, 'mdLinkHtml);') !== false
    && strpos($src, 's = replaceAtMentions(s);') !== false);

echo "== 存量“文字”自动识别 MD ==\n";
ok('识别标题特征', strpos($src, '/(?:^|\\n)#{1,4} \\S/.test(m.content)') !== false);
ok('识别 GFM 表格特征', strpos($src, '/(?:^|\\n)[^\\n]*\\|[^\\n]*\\n\\s*\\|?\\s*:?-{2,}:?') !== false);
ok('识别强调/删除线/列表/引用/自动链接', strpos($src, '/\\*\\*[^*\\n]+\\*\\*/.test(m.content)') !== false
    && strpos($src, '/~~[^~\\n]+~~/.test(m.content)') !== false
    && strpos($src, '/(?:^|\\n)(?:[-*+]|\\d+\\.)\\s+\\S/.test(m.content)') !== false
    && strpos($src, '/(?:^|\\n)>\\s+\\S/.test(m.content)') !== false
    && strpos($src, '/<https?:\\/\\//.test(m.content)') !== false);

echo "== 彩色方块与日志框 ==\n";
ok('\\colorbox 渲染背景色而非文字色', strpos($src, "cmd === 'colorbox'") !== false
    && strpos($src, 'background-color:\' + boxCol') !== false
    && strpos($src, 'qq-latex-colorbox') !== false);
ok('colorbox 内层 \\color 仍正常', strpos($src, "if (cmd === 'color')") !== false);
ok('LaTeX 解析前还原 HTML 实体', strpos($src, 'function qqLatexUnescape') !== false
    && strpos($src, 'qqLatexNodes(qqLatexUnescape(') !== false);
ok('彩色方块样式存在', strpos($src, '.qq-latex-colorbox {') !== false);
$setSrc = file_get_contents(__DIR__ . '/admin/settings.php');
ok('WS 日志框浅底黑字', strpos($setSrc, 'pre#wsLogBox {') !== false
    && strpos($setSrc, 'color: var(--ink, #0b0b0c);') !== false
    && strpos($setSrc, 'background: var(--surface-2, #fafaf9);') !== false);
ok('日志框不再使用浅灰字 #e0e0e0', strpos($setSrc, 'color:#e0e0e0') === false
    && strpos($setSrc, 'var(--bg-secondary, #0b0b0c)') === false);

echo "== 数学公式（KaTeX）==\n";
$katexJs = __DIR__ . '/admin/assets/katex/katex.min.js';
$katexCss = __DIR__ . '/admin/assets/katex/katex.min.css';
ok('本地 KaTeX 脚本存在且完整', is_file($katexJs) && filesize($katexJs) > 100000);
ok('本地 KaTeX 样式存在且只引用 woff2', is_file($katexCss) && strpos(file_get_contents($katexCss), 'fonts/KaTeX_Main-Regular.woff2') !== false && strpos(file_get_contents($katexCss), '.woff)') === false);
ok('KaTeX 字体目录 >= 20 个 woff2', count(glob(__DIR__ . '/admin/assets/katex/fonts/*.woff2') ?: []) >= 20);
ok('页面引入本地 KaTeX 样式与脚本', strpos($src, 'assets/katex/katex.min.css') !== false && strpos($src, 'assets/katex/katex.min.js') !== false);
ok('renderMdMath 优先 KaTeX 且支持回退', strpos($src, 'function renderMdMath') !== false
    && strpos($src, 'window.katex.renderToString') !== false && strpos($src, 'displayMode: !!displayMode') !== false
    && strpos($src, 'chat-md-latex-block') !== false && strpos($src, "'chat-md-latex'") !== false);
ok('QQ 装饰命令不交给 KaTeX', preg_match('/qqOnly\\s*=\\s*\\/.*rotatebox.*colorbox.*fcolorbox/', $src) === 1);
ok('行内公式识别函数存在', strpos($src, 'function looksLikeMathInline') !== false);
ok('数学占位改走 renderMdMath', substr_count($src, 'renderMdMath(expr,') >= 2);
ok('块级公式样式支持横向滚动', strpos($src, '.chat-md-math-block {') !== false && strpos($src, 'overflow-x: auto;') !== false);
ok('存量文字消息识别数学公式', strpos($src, '/\\$[^$\\n]*[\\\\^_=][^$\\n]*\\$/.test(m.content)') !== false);

echo "== 官方接口目录（对比 ElainaBot_v2）==\n";
require_once __DIR__ . '/function/apitest_catalog.php';
$catalog = 官方接口清单();
$foundJoinList = false;
foreach ($catalog as $e) {
    if (($e['method'] ?? '') === 'GET' && ($e['path'] ?? '') === '/v2/groups/{group_openid}/join_request_list') {
        $foundJoinList = ($e['name'] ?? '') === '获取入群申请列表';
    }
}
ok('接口目录包含入群申请列表', count($catalog) >= 97 && $foundJoinList);

echo "\n========================================\n";
echo "通过 {$pass} 项，失败 {$fail} 项\n";
if ($fail) { foreach ($failures as $f) echo "  - {$f}\n"; exit(1); }
echo "========================================\n";
