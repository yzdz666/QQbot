<?php
/**
 * 管理后台 - 接口调试 / 官方接口一键测试
 */
$pageTitle = '接口调试';
require_once('header.php');

$bots = getBots();
$defaultAppid = !empty($bots) ? $bots[0]['appid'] : '';
$catalogJson = json_encode(官方接口清单(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>

<style>
.api-tabs { display:flex; gap:6px; margin-bottom:12px; }
.api-tab { padding:7px 16px; border-radius:8px; border:1px solid var(--border); background:var(--card-bg); cursor:pointer; font-size:13px; color:var(--text); }
.api-tab.active { background:var(--primary); color:#fff; border-color:var(--primary); }
.api-debug { display:flex; border:1px solid var(--border); border-radius:12px; overflow:hidden; background:var(--card-bg); height:calc(100vh - 170px); min-height:560px; }
.api-side { width:300px; flex-shrink:0; border-right:1px solid var(--border); display:flex; flex-direction:column; background:#fafafa; }
.api-side-search { padding:10px; border-bottom:1px solid var(--border); }
.api-side-search input { width:100%; height:34px; font-size:13px; }
.api-list { flex:1; overflow:auto; padding-bottom:12px; }
.api-group-title { padding:9px 12px 4px; font-size:11px; color:var(--text-muted); font-weight:600; cursor:pointer; user-select:none; display:flex; justify-content:space-between; }
.api-group-title:hover { color:var(--text); }
.api-item { display:flex; align-items:center; gap:8px; padding:6px 12px; cursor:pointer; font-size:12.5px; line-height:1.35; }
.api-item:hover { background:#eef2f7; }
.api-item.active { background:#e8f0fe; color:#1d4ed8; }
.api-item .api-item-name { flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.api-method { flex-shrink:0; font-size:10px; font-weight:700; padding:1px 5px; border-radius:4px;letter-spacing:.02em; }
.api-method.GET { background:#e8f7ee; color:#15803d; }
.api-method.POST { background:#fff1e6; color:#c2410c; }
.api-method.PUT, .api-method.PATCH { background:#eef0ff; color:#4338ca; }
.api-method.DELETE { background:#fde8e8; color:#b91c1c; }
.api-main { flex:1; overflow:auto; padding:14px 20px 24px; min-width:0; }
.api-botbar { display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin-bottom:12px; padding-bottom:10px; border-bottom:1px solid var(--border); }
.api-botbar select { max-width:380px; height:34px; font-size:13px; }
.api-title { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
.api-title h3 { margin:0; font-size:16px; }
.api-title .api-path-text { color:var(--text-muted); font-size:12px; word-break:break-all; }
.api-row { display:flex; gap:8px; align-items:center; margin-bottom:12px; }
.api-row select.api-method-select { width:96px; height:36px; font-size:13px; font-weight:600; }
.api-row input.api-path-input { flex:1; height:36px; font-family:'SF Mono',Consolas,monospace; font-size:13px; }
.api-section { margin-bottom:12px; }
.api-section > label { display:block; font-size:12px; color:var(--text-muted); margin-bottom:5px; }
.api-kv { display:flex; gap:6px; margin-bottom:6px; }
.api-kv input { height:32px; font-size:12.5px; }
.api-kv .kv-key { width:180px; flex-shrink:0; }
.api-kv .kv-val { flex:1; }
.api-kv .kv-del { width:30px; flex-shrink:0; padding:0; }
.api-path-param { display:flex; gap:8px; align-items:center; margin-bottom:6px; }
.api-path-param label { font-family:'SF Mono',Consolas,monospace; font-size:12px; color:var(--text-muted); width:130px; flex-shrink:0; }
.api-path-param input { flex:1; height:32px; font-size:12.5px; }
.api-body-tools { display:flex; gap:8px; margin-top:6px; }
.api-actions { display:flex; gap:1px; margin:14px 0 10px; }
.api-send-btn { padding:9px 26px; background:var(--primary); color:#fff; border:none; border-radius:8px; font-size:13.5px; font-weight:600; cursor:pointer; }
.api-send-btn:disabled { opacity:.6; cursor:default; }
.api-resp { border:1px solid var(--border); border-radius:10px; overflow:hidden; }
.api-resp-meta { padding:8px 12px; background:#f7f8fa; border-bottom:1px solid var(--border); font-size:12px; display:flex; gap:14px; flex-wrap:wrap; align-items:center; }
.api-resp pre { margin:0; padding:12px; max-height:340px; overflow:auto; font-size:12px; line-height:1.55; white-space:pre-wrap; word-break:break-all; }
.api-empty { padding:40px 20px; text-align:center; color:var(--text-muted); font-size:13px; }
@media (max-width: 900px) {
  .api-debug { flex-direction:column; height:auto; }
  .api-side { width:100%; max-height:240px; border-right:none; border-bottom:1px solid var(--border); }
  .api-main { padding:12px; }
}
</style>

<div class="page-header">
  <h2>接口调试</h2>
</div>

<div class="api-tabs">
  <button class="api-tab active" id="tabBtnDebug" onclick="switchApiTab('debug')">接口调试</button>
  <button class="api-tab" id="tabBtnBatch" onclick="switchApiTab('batch')">一键测试全部</button>
</div>

<!-- ==================== 接口调试 ==================== -->
<div id="tabDebug">
  <div class="api-debug">
    <aside class="api-side">
      <div class="api-side-search">
        <input type="text" id="apiSearch" class="form-control" placeholder="搜索接口名 / 路径 / 方法..." oninput="renderApiList(this.value)">
      </div>
      <div class="api-list" id="apiList"></div>
    </aside>
    <section class="api-main">
      <div class="api-botbar">
        <label style="font-size:12px; color:var(--text-muted); margin:0;">机器人</label>
        <select id="apiBot" class="form-control" onchange="syncBotSelect(this.value)">
          <?php foreach ($bots as $bot): ?>
            <option value="<?= htmlspecialchars($bot['appid'], ENT_QUOTES, 'UTF-8') ?>" <?= $bot['appid'] === $defaultAppid ? 'selected' : '' ?>>
              <?= htmlspecialchars($bot['appid'] . (!empty($bot['nickname']) ? ' (' . $bot['nickname'] . ')' : ''), ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
        <span class="text-muted" style="font-size:12px;">Token 由后台自动获取，无需手填</span>
      </div>

      <div id="apiEditor" style="display:none;">
        <div class="api-title">
          <span id="apiTitleMethod" class="api-method GET">GET</span>
          <h3 id="apiTitleName"></h3>
        </div>
        <div class="api-row">
          <select id="apiMethod" class="form-control api-method-select">
            <option>GET</option><option>POST</option><option>PUT</option><option>PATCH</option><option>DELETE</option>
          </select>
          <input type="text" id="apiPath" class="form-control api-path-input" spellcheck="false">
        </div>

        <div class="api-section" id="apiPathParamsWrap" style="display:none;">
          <label>路径参数</label>
          <div id="apiPathParams"></div>
        </div>

        <div class="api-section">
          <label>查询参数</label>
          <div id="apiQueryRows"></div>
          <button class="btn btn-outline btn-sm" onclick="addQueryRow('','')">+ 添加参数</button>
        </div>

        <div class="api-section">
          <label>请求体 JSON（GET 请求会忽略）</label>
          <textarea id="apiBody" class="form-control" rows="7" spellcheck="false" style="font-family:'SF Mono',Consolas,monospace; font-size:12.5px;"></textarea>
          <div class="api-body-tools">
            <button class="btn btn-outline btn-sm" onclick="formatApiBody()">格式化</button>
            <button class="btn btn-outline btn-sm" onclick="document.getElementById('apiBody').value=''">清空</button>
          </div>
        </div>

        <div class="api-actions">
          <button class="api-send-btn" id="apiSendBtn" onclick="sendApiDebug()">发送请求</button>
          <button class="btn btn-outline btn-sm" onclick="copyApiCurl()" style="margin-left:8px;">复制 cURL</button>
        </div>

        <div class="api-resp">
          <div class="api-resp-meta" id="apiRespMeta"><span class="text-muted">尚未发送</span></div>
          <pre id="apiRespBody">发送请求后这里显示响应内容</pre>
        </div>
      </div>
      <div id="apiNoSelect" class="api-empty">请在左侧选择一个接口开始调试</div>
    </section>
  </div>
</div>

<!-- ==================== 一键测试 ==================== -->
<div id="tabBatch" style="display:none;">
  <div class="card" style="margin-bottom:16px;">
    <div class="card-body">
      <div class="form-row" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
        <div class="form-group" style="margin:0; min-width:220px;">
          <label for="batchBot">选择机器人</label>
          <select id="batchBot" class="form-control" onchange="syncBotSelect(this.value)">
            <?php foreach ($bots as $bot): ?>
              <option value="<?= htmlspecialchars($bot['appid'], ENT_QUOTES, 'UTF-8') ?>" <?= $bot['appid'] === $defaultAppid ? 'selected' : '' ?>>
                <?= htmlspecialchars($bot['appid'] . (!empty($bot['nickname']) ? ' (' . $bot['nickname'] . ')' : ''), ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group" style="margin:0; min-width:190px;">
          <label for="batchGroup">群 OpenID（留空取最近群）</label>
          <input type="text" id="batchGroup" class="form-control" placeholder="group_openid">
        </div>
        <div class="form-group" style="margin:0; min-width:180px;">
          <label for="batchUser">用户 OpenID（留空取最近用户）</label>
          <input type="text" id="batchUser" class="form-control" placeholder="user_openid">
        </div>
        <div class="form-group" style="margin:0; min-width:140px;">
          <label for="batchGuild">频道 ID（可选）</label>
          <input type="text" id="batchGuild" class="form-control" placeholder="guild_id">
        </div>
        <div class="form-group" style="margin:0; min-width:140px;">
          <label for="batchChannel">子频道 ID（可选）</label>
          <input type="text" id="batchChannel" class="form-control" placeholder="channel_id">
        </div>
        <div class="form-group" style="margin:0;">
          <button class="btn btn-primary" id="batchRunBtn" onclick="runAllApiTests()">一键测试全部接口</button>
        </div>
      </div>
      <div class="form-hint" style="margin-top:10px;">
        只自动测试只读接口（GET）与获取 Token；发送消息、撤回、禁言等写操作会标记为「仅调试」跳过，不会对群产生影响。
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <h3>
        <span class="card-title-text">测试结果</span>
        <span id="batchSummary" class="text-muted" style="font-size:12px; font-weight:400; margin-left:8px;"></span>
      </h3>
    </div>
    <div class="card-body no-padding">
      <div id="batchEmpty" class="empty-state">
        <div class="empty-icon">--</div>
        <p>点击「一键测试全部接口」开始</p>
      </div>
      <div class="table-responsive" id="batchTableWrap" style="display:none;">
        <table class="table">
          <thead>
            <tr>
              <th style="width:110px;">分组</th>
              <th>接口</th>
              <th style="width:70px;">方法</th>
              <th style="width:80px;">状态</th>
              <th style="width:70px;">HTTP</th>
              <th style="width:80px;">耗时</th>
              <th>说明</th>
            </tr>
          </thead>
          <tbody id="batchBody"></tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
var API_CATALOG = <?= $catalogJson ?>;
var apiGroupOrder = ['机器人 · 基础','群 · 群信息','群 · 群消息','群 · 群成员与禁言','群 · 群黑名单','群 · 入群审批','单聊 · 消息','单聊 · 用户','互动 · 菜单与面板','互动 · 回调','频道 · 频道与成员','频道 · 子频道','频道 · 身份组','频道 · 公告','频道 · 精华消息','频道 · 日程','频道 · 论坛','频道 · 音频','频道 · 消息管理','机器人 · 素材'];
var apiCollapsed = {};
var apiCurrentIndex = -1;

function apiEsc(s) {
    return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function switchApiTab(tab) {
    document.getElementById('tabDebug').style.display = tab === 'debug' ? 'block' : 'none';
    document.getElementById('tabBatch').style.display = tab === 'batch' ? 'block' : 'none';
    document.getElementById('tabBtnDebug').classList.toggle('active', tab === 'debug');
    document.getElementById('tabBtnBatch').classList.toggle('active', tab === 'batch');
}

function syncBotSelect(val) {
    var a = document.getElementById('apiBot'), b = document.getElementById('batchBot');
    if (a && a.value !== val) a.value = val;
    if (b && b.value !== val) b.value = val;
}

function currentBotId() {
    var b = document.getElementById('apiBot');
    return b ? b.value : '';
}

// ==================== 左侧列表 ====================
function renderApiList(keyword) {
    var q = String(keyword || '').trim().toLowerCase();
    var groups = {};
    var order = apiGroupOrder.slice();
    API_CATALOG.forEach(function (item, idx) {
        if (q && (item.name + ' ' + item.path + ' ' + item.method).toLowerCase().indexOf(q) === -1) return;
        if (!groups[item.group]) {
            groups[item.group] = [];
            if (order.indexOf(item.group) === -1) order.push(item.group);
        }
        groups[item.group].push({item: item, idx: idx});
    });
    var html = '';
    order.forEach(function (g) {
        var list = groups[g];
        if (!list) return;
        var collapsed = !!apiCollapsed[g] && !q;
        html += '<div class="api-group-title" onclick="toggleApiGroup(\'' + apiEsc(g) + '\')">' +
            '<span>' + apiEsc(g) + ' (' + list.length + ')</span><span>' + (collapsed ? '▸' : '▾') + '</span></div>';
        if (!collapsed) {
            list.forEach(function (row) {
                var it = row.item;
                html += '<div class="api-item' + (row.idx === apiCurrentIndex ? ' active' : '') + '" onclick="selectApi(' + row.idx + ')">' +
                    '<span class="api-method ' + apiEsc(it.method) + '">' + apiEsc(it.method) + '</span>' +
                    '<span class="api-item-name" title="' + apiEsc(it.path) + '">' + apiEsc(it.name) + '</span></div>';
            });
        }
    });
    if (!html) html = '<div class="api-empty">没有匹配的接口</div>';
    document.getElementById('apiList').innerHTML = html;
}

function toggleApiGroup(g) {
    apiCollapsed[g] = !apiCollapsed[g];
    renderApiList(document.getElementById('apiSearch').value);
}

function selectApi(idx) {
    var item = API_CATALOG[idx];
    if (!item) return;
    apiCurrentIndex = idx;
    document.getElementById('apiNoSelect').style.display = 'none';
    document.getElementById('apiEditor').style.display = 'block';
    document.getElementById('apiTitleMethod').className = 'api-method ' + item.method;
    document.getElementById('apiTitleMethod').textContent = item.method;
    document.getElementById('apiTitleName').textContent = item.name;
    document.getElementById('apiMethod').value = item.method;
    document.getElementById('apiPath').value = item.path;
    document.getElementById('apiBody').value = item.body || '';

    // 路径参数
    var wrap = document.getElementById('apiPathParamsWrap');
    var paramsBox = document.getElementById('apiPathParams');
    var names = [];
    (item.path.match(/\{([a-z_]+)\}/g) || []).forEach(function (m) {
        var n = m.slice(1, -1);
        if (names.indexOf(n) === -1) names.push(n);
    });
    if (names.length) {
        wrap.style.display = 'block';
        paramsBox.innerHTML = names.map(function (n) {
            var preset = '';
            if (n === 'group_openid') preset = document.getElementById('batchGroup').value || '';
            if (n === 'user_openid') preset = document.getElementById('batchUser').value || '';
            return '<div class="api-path-param"><label>' + apiEsc(n) + '</label>' +
                '<input type="text" class="form-control" data-path-param="' + apiEsc(n) + '" value="' + apiEsc(preset) + '"></div>';
        }).join('');
    } else {
        wrap.style.display = 'none';
        paramsBox.innerHTML = '';
    }

    // 查询参数
    document.getElementById('apiQueryRows').innerHTML = '';
    (item.query || []).forEach(function (kv) { addQueryRow(kv[0], kv[1]); });

    document.getElementById('apiRespMeta').innerHTML = '<span class="text-muted">尚未发送</span>';
    document.getElementById('apiRespBody').textContent = '发送请求后这里显示响应内容';
    renderApiList(document.getElementById('apiSearch').value);
}

function addQueryRow(k, v) {
    var box = document.getElementById('apiQueryRows');
    var div = document.createElement('div');
    div.className = 'api-kv';
    div.innerHTML = '<input type="text" class="form-control kv-key" placeholder="key" value="' + apiEsc(k) + '">' +
        '<input type="text" class="form-control kv-val" placeholder="value" value="' + apiEsc(v) + '">' +
        '<button class="btn btn-outline btn-sm kv-del" onclick="this.parentNode.remove()">×</button>';
    box.appendChild(div);
}

function buildApiRequest() {
    var method = document.getElementById('apiMethod').value;
    var path = document.getElementById('apiPath').value.trim();
    var missing = [];
    document.querySelectorAll('[data-path-param]').forEach(function (inp) {
        var val = inp.value.trim();
        if (!val) missing.push(inp.getAttribute('data-path-param'));
        path = path.replace('{' + inp.getAttribute('data-path-param') + '}', encodeURIComponent(val));
    });
    if (missing.length) return { error: '缺少路径参数：' + missing.join(', ') };

    var pairs = [];
    document.querySelectorAll('#apiQueryRows .api-kv').forEach(function (row) {
        var k = row.querySelector('.kv-key').value.trim();
        var v = row.querySelector('.kv-val').value;
        if (k) pairs.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
    });
    if (pairs.length) path += (path.indexOf('?') === -1 ? '?' : '&') + pairs.join('&');

    var body = document.getElementById('apiBody').value;
    if (method === 'GET') body = '';
    if (body.trim() !== '') {
        try { JSON.parse(body); } catch (e) { return { error: '请求体不是合法 JSON：' + e.message }; }
    }
    return { method: method, path: path, body: body };
}

function sendApiDebug() {
    var bot = currentBotId();
    if (!bot) { alert('请先选择机器人'); return; }
    var req = buildApiRequest();
    if (req.error) { alert(req.error); return; }

    var btn = document.getElementById('apiSendBtn');
    btn.disabled = true; btn.textContent = '请求中...';
    var fd = new FormData();
    fd.append('action', 'debug');
    fd.append('appid', bot);
    fd.append('method', req.method);
    fd.append('path', req.path);
    fd.append('body', req.body);

    fetch('api/apitest.php', { method: 'POST', body: fd, headers: { 'X-CSRF-Token': window.ADMIN_CSRF || '' } })
    .then(function (r) { return r.json(); })
    .then(function (res) {
        btn.disabled = false; btn.textContent = '发送请求';
        if (!res.success) {
            document.getElementById('apiRespMeta').innerHTML = '<span style="color:#b91c1c;">' + apiEsc(res.message || '请求失败') + '</span>';
            document.getElementById('apiRespBody').textContent = '';
            return;
        }
        var d = res.data || {};
        var color = d.ok ? '#15803d' : '#b91c1c';
        document.getElementById('apiRespMeta').innerHTML =
            '<strong style="color:' + color + ';">' + (d.ok ? '成功' : '失败') + '</strong>' +
            '<span>HTTP ' + (d.http || '-') + '</span>' +
            '<span>' + (d.ms || 0) + ' ms</span>' +
            '<span>' + (d.size || 0) + ' B</span>' +
            (d.error ? '<span style="color:#b91c1c;">' + apiEsc(d.error) + '</span>' : '');
        var text = d.body || '';
        if (d.json !== null && typeof d.json === 'object') {
            text = JSON.stringify(d.json, null, 2);
        }
        document.getElementById('apiRespBody').textContent = text || '(空响应)';
    })
    .catch(function (e) {
        btn.disabled = false; btn.textContent = '发送请求';
        alert('请求失败：' + e.message);
    });
}

function formatApiBody() {
    var el = document.getElementById('apiBody');
    if (!el.value.trim()) return;
    try { el.value = JSON.stringify(JSON.parse(el.value), null, 2); }
    catch (e) { alert('JSON 格式错误：' + e.message); }
}

function copyApiCurl() {
    var req = buildApiRequest();
    if (req.error) { alert(req.error); return; }
    var cmd = 'curl -X ' + req.method + " 'https://api.bot.qq.com" + req.path + "' \\\n" +
        "  -H 'Authorization: QQBot $TOKEN' \\\n" +
        "  -H 'Content-Type: application/json'";
    if (req.body && req.body.trim() !== '') cmd += " \\\n  -d '" + req.body.replace(/'/g, "'\\''") + "'";
    navigator.clipboard && navigator.clipboard.writeText(cmd).then(function () {
        alert('cURL 已复制（$TOKEN 需替换为真实 access_token）');
    }, function () {
        prompt('复制下面的 cURL：', cmd);
    });
}

// ==================== 一键测试 ====================
function runAllApiTests() {
    var bot = document.getElementById('batchBot').value;
    if (!bot) { alert('请先选择机器人'); return; }
    var btn = document.getElementById('batchRunBtn');
    btn.disabled = true; btn.textContent = '测试中...';
    var fd = new FormData();
    fd.append('action', 'run');
    fd.append('appid', bot);
    fd.append('group_id', document.getElementById('batchGroup').value.trim());
    fd.append('user_id', document.getElementById('batchUser').value.trim());
    fd.append('guild_id', document.getElementById('batchGuild').value.trim());
    fd.append('channel_id', document.getElementById('batchChannel').value.trim());

    fetch('api/apitest.php', { method: 'POST', body: fd, headers: { 'X-CSRF-Token': window.ADMIN_CSRF || '' } })
    .then(function (r) { return r.json(); })
    .then(function (res) {
        btn.disabled = false; btn.textContent = '一键测试全部接口';
        if (!res.success) { alert(res.message || '测试失败'); return; }
        renderBatchResults(res.data);
    })
    .catch(function (e) {
        btn.disabled = false; btn.textContent = '一键测试全部接口';
        alert('请求失败：' + e.message);
    });
}

function renderBatchResults(data) {
    if (data.ctx && data.ctx.group_id) document.getElementById('batchGroup').value = data.ctx.group_id;
    if (data.ctx && data.ctx.user_id) document.getElementById('batchUser').value = data.ctx.user_id;
    var s = data.summary || {};
    document.getElementById('batchSummary').innerHTML =
        '<span style="color:#15803d;">成功 ' + (s.ok || 0) + '</span> · ' +
        '<span style="color:#b91c1c;">失败 ' + (s.fail || 0) + '</span> · ' +
        '<span style="color:#666;">跳过 ' + (s.skip || 0) + '</span> · 共 ' + (s.total || 0) + ' 项';

    var rows = '';
    (data.results || []).forEach(function (it) {
        var badge = it.status === 'ok' ? '<span class="badge badge-success">通过</span>'
                  : it.status === 'fail' ? '<span class="badge badge-danger">失败</span>'
                  : '<span class="badge badge-secondary">跳过</span>';
        rows += '<tr>' +
            '<td class="text-muted" style="font-size:12px;">' + apiEsc(it.group) + '</td>' +
            '<td><div style="font-weight:500;">' + apiEsc(it.name) + '</div>' +
                '<div class="text-muted" style="font-size:11px; word-break:break-all;">' + apiEsc(it.path) + '</div></td>' +
            '<td><span class="api-method ' + apiEsc(it.method) + '">' + apiEsc(it.method) + '</span></td>' +
            '<td>' + badge + '</td>' +
            '<td class="text-muted" style="font-size:12px;">' + (it.http || '-') + '</td>' +
            '<td class="text-muted" style="font-size:12px;">' + (it.ms ? it.ms + 'ms' : '-') + '</td>' +
            '<td style="font-size:12px; word-break:break-word;">' + apiEsc(it.message) + '</td>' +
            '</tr>';
    });
    document.getElementById('batchBody').innerHTML = rows;
    document.getElementById('batchEmpty').style.display = 'none';
    document.getElementById('batchTableWrap').style.display = 'block';
}

renderApiList('');
</script>

<?php require_once('footer.php'); ?>
