<?php
/**
 * 官方接口清单（由 bot.php 已实现的接口自动整理，供「接口调试」使用）
 */

function 官方接口清单() {
    return array (
  0 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '获取子频道详情',
    'method' => 'GET',
    'path' => '/channels/{channel_id}',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  1 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '获取子频道用户权限',
    'method' => 'GET',
    'path' => '/channels/{channel_id}/members/{user_id}/permissions',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'user_id',
    ),
  ),
  2 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '获取子频道消息',
    'method' => 'GET',
    'path' => '/channels/{channel_id}/messages/{message_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'message_id',
    ),
  ),
  3 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '获取在线成员数',
    'method' => 'GET',
    'path' => '/channels/{channel_id}/online_nums',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  4 => 
  array (
    'group' => '频道 · 精华消息',
    'name' => '获取精华消息',
    'method' => 'GET',
    'path' => '/channels/{channel_id}/pins',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  5 => 
  array (
    'group' => '频道 · 身份组',
    'name' => '获取子频道身份组权限',
    'method' => 'GET',
    'path' => '/channels/{channel_id}/roles/{role_id}/permissions',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'role_id',
    ),
  ),
  6 => 
  array (
    'group' => '频道 · 日程',
    'name' => '获取日程列表',
    'method' => 'GET',
    'path' => '/channels/{channel_id}/schedules',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  7 => 
  array (
    'group' => '频道 · 日程',
    'name' => '获取日程详情',
    'method' => 'GET',
    'path' => '/channels/{channel_id}/schedules/{schedule_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'schedule_id',
    ),
  ),
  8 => 
  array (
    'group' => '频道 · 论坛',
    'name' => '获取帖子详情',
    'method' => 'GET',
    'path' => '/channels/{channel_id}/threads/{thread_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'thread_id',
    ),
  ),
  9 => 
  array (
    'group' => '频道 · 音频',
    'name' => '获取语音成员',
    'method' => 'GET',
    'path' => '/channels/{channel_id}/voice/members',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  10 => 
  array (
    'group' => '机器人 · 基础',
    'name' => '获取通用 WSS 接入点',
    'method' => 'GET',
    'path' => '/gateway',
    'need' => 
    array (
    ),
  ),
  11 => 
  array (
    'group' => '机器人 · 基础',
    'name' => '获取网关分片信息',
    'method' => 'GET',
    'path' => '/gateway/bot',
    'need' => 
    array (
    ),
  ),
  12 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '获取频道详情',
    'method' => 'GET',
    'path' => '/guilds/{guild_id}',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  13 => 
  array (
    'group' => '频道 · 消息管理',
    'name' => '获取API权限列表',
    'method' => 'GET',
    'path' => '/guilds/{guild_id}/api_permission',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  14 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '获取子频道列表',
    'method' => 'GET',
    'path' => '/guilds/{guild_id}/channels',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  15 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '获取频道成员列表',
    'method' => 'GET',
    'path' => '/guilds/{guild_id}/members',
    'need' => 
    array (
      0 => 'guild_id',
    ),
    'query' => 
    array (
      0 => 
      array (
        0 => 'limit',
        1 => '10',
      ),
    ),
  ),
  16 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '获取频道成员',
    'method' => 'GET',
    'path' => '/guilds/{guild_id}/members/{user_id}',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'user_id',
    ),
  ),
  17 => 
  array (
    'group' => '频道 · 消息管理',
    'name' => '获取频道消息频率',
    'method' => 'GET',
    'path' => '/guilds/{guild_id}/message/setting',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  18 => 
  array (
    'group' => '频道 · 身份组',
    'name' => '获取身份组列表',
    'method' => 'GET',
    'path' => '/guilds/{guild_id}/roles',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  19 => 
  array (
    'group' => '频道 · 身份组',
    'name' => '获取身份组成员列表',
    'method' => 'GET',
    'path' => '/guilds/{guild_id}/roles/{role_id}/members',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'role_id',
    ),
  ),
  20 => 
  array (
    'group' => '机器人 · 基础',
    'name' => '获取机器人详情',
    'method' => 'GET',
    'path' => '/users/@me',
    'need' => 
    array (
    ),
  ),
  21 => 
  array (
    'group' => '机器人 · 基础',
    'name' => '获取机器人所在频道列表',
    'method' => 'GET',
    'path' => '/users/@me/guilds',
    'need' => 
    array (
    ),
    'query' => 
    array (
      0 => 
      array (
        0 => 'limit',
        1 => '100',
      ),
    ),
  ),
  22 => 
  array (
    'group' => '群 · 入群审批',
    'name' => '查询入群审批策略列表',
    'method' => 'GET',
    'path' => '/v2/groups/join_approval_strategy',
    'need' => 
    array (
    ),
  ),
  23 => 
  array (
    'group' => '群 · 群信息',
    'name' => '获取群公告列表',
    'method' => 'GET',
    'path' => '/v2/groups/{group_openid}/announces',
    'need' => 
    array (
      0 => 'group_openid',
    ),
    'query' => 
    array (
      0 => 
      array (
        0 => 'cursor',
        1 => '',
      ),
      1 => 
      array (
        0 => 'limit',
        1 => '10',
      ),
    ),
  ),
  24 => 
  array (
    'group' => '群 · 群信息',
    'name' => '获取机器人群内状态',
    'method' => 'GET',
    'path' => '/v2/groups/{group_openid}/bot_state',
    'need' => 
    array (
      0 => 'group_openid',
    ),
  ),
  25 => 
  array (
    'group' => '群 · 群信息',
    'name' => '获取群基本信息',
    'method' => 'GET',
    'path' => '/v2/groups/{group_openid}/info',
    'need' => 
    array (
      0 => 'group_openid',
    ),
  ),
  26 => 
  array (
    'group' => '群 · 群黑名单',
    'name' => '查询群黑名单',
    'method' => 'GET',
    'path' => '/v2/groups/{group_openid}/member_blacklist',
    'need' => 
    array (
      0 => 'group_openid',
    ),
    'query' => 
    array (
      0 => 
      array (
        0 => 'cursor',
        1 => '',
      ),
      1 => 
      array (
        0 => 'limit',
        1 => '20',
      ),
    ),
  ),
  27 => 
  array (
    'group' => '群 · 群成员与禁言',
    'name' => '获取群成员列表',
    'method' => 'GET',
    'path' => '/v2/groups/{group_openid}/members',
    'need' => 
    array (
      0 => 'group_openid',
    ),
    'query' => 
    array (
      0 => 
      array (
        0 => 'limit',
        1 => '20',
      ),
      1 => 
      array (
        0 => 'cursor',
        1 => '',
      ),
    ),
  ),
  28 => 
  array (
    'group' => '群 · 群成员与禁言',
    'name' => '获取群成员信息',
    'method' => 'GET',
    'path' => '/v2/groups/{group_openid}/members/{member_openid}',
    'need' => 
    array (
      0 => 'group_openid',
      1 => 'member_openid',
    ),
  ),
  29 => 
  array (
    'group' => '群 · 群成员与禁言',
    'name' => '查询群禁言状态',
    'method' => 'GET',
    'path' => '/v2/groups/{group_openid}/restrict_chat_setting',
    'need' => 
    array (
      0 => 'group_openid',
    ),
  ),
  30 => 
  array (
    'group' => '互动 · 菜单与面板',
    'name' => '获取菜单',
    'method' => 'GET',
    'path' => '/v2/menu',
    'need' => 
    array (
    ),
  ),
  31 => 
  array (
    'group' => '互动 · 菜单与面板',
    'name' => '查询面板列表',
    'method' => 'GET',
    'path' => '/v2/panels',
    'need' => 
    array (
    ),
    'query' => 
    array (
      0 => 
      array (
        0 => 'scope',
        1 => 'group',
      ),
    ),
  ),
  32 => 
  array (
    'group' => '互动 · 菜单与面板',
    'name' => '查询面板详情',
    'method' => 'GET',
    'path' => '/v2/panels/{panel_id}',
    'need' => 
    array (
      0 => 'panel_id',
    ),
  ),
  33 => 
  array (
    'group' => '单聊 · 用户',
    'name' => '获取用户基本信息',
    'method' => 'GET',
    'path' => '/v2/users/{user_openid}/info',
    'need' => 
    array (
      0 => 'user_openid',
    ),
  ),
  34 => 
  array (
    'group' => '机器人 · 基础',
    'name' => '获取 Access Token',
    'method' => 'POST',
    'path' => '/app/getAppAccessToken',
    'need' => 
    array (
    ),
  ),
  35 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '修改子频道',
    'method' => 'PATCH',
    'path' => '/channels/{channel_id}',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  36 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '删除子频道',
    'method' => 'DELETE',
    'path' => '/channels/{channel_id}',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  37 => 
  array (
    'group' => '频道 · 音频',
    'name' => '音频控制',
    'method' => 'POST',
    'path' => '/channels/{channel_id}/audio',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  38 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '修改子频道用户权限',
    'method' => 'PUT',
    'path' => '/channels/{channel_id}/members/{user_id}/permissions',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'user_id',
    ),
  ),
  39 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '发送子频道消息',
    'method' => 'POST',
    'path' => '/channels/{channel_id}/messages',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  40 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '修改子频道消息',
    'method' => 'PATCH',
    'path' => '/channels/{channel_id}/messages/{message_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'message_id',
    ),
  ),
  41 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '撤回子频道消息',
    'method' => 'DELETE',
    'path' => '/channels/{channel_id}/messages/{message_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'message_id',
    ),
  ),
  42 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '添加表态',
    'method' => 'PUT',
    'path' => '/channels/{channel_id}/messages/{message_id}/reactions/{type}/{emoji_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'message_id',
      2 => 'type',
      3 => 'emoji_id',
    ),
  ),
  43 => 
  array (
    'group' => '频道 · 子频道',
    'name' => '删除表态',
    'method' => 'DELETE',
    'path' => '/channels/{channel_id}/messages/{message_id}/reactions/{type}/{emoji_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'message_id',
      2 => 'type',
      3 => 'emoji_id',
    ),
  ),
  44 => 
  array (
    'group' => '频道 · 音频',
    'name' => '机器人上麦',
    'method' => 'PUT',
    'path' => '/channels/{channel_id}/mic',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  45 => 
  array (
    'group' => '频道 · 音频',
    'name' => '机器人下麦',
    'method' => 'DELETE',
    'path' => '/channels/{channel_id}/mic',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  46 => 
  array (
    'group' => '频道 · 精华消息',
    'name' => '添加精华消息',
    'method' => 'PUT',
    'path' => '/channels/{channel_id}/pins/{message_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'message_id',
    ),
  ),
  47 => 
  array (
    'group' => '频道 · 精华消息',
    'name' => '删除精华消息',
    'method' => 'DELETE',
    'path' => '/channels/{channel_id}/pins/{message_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'message_id',
    ),
  ),
  48 => 
  array (
    'group' => '频道 · 身份组',
    'name' => '修改子频道身份组权限',
    'method' => 'PUT',
    'path' => '/channels/{channel_id}/roles/{role_id}/permissions',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'role_id',
    ),
  ),
  49 => 
  array (
    'group' => '频道 · 日程',
    'name' => '创建日程',
    'method' => 'POST',
    'path' => '/channels/{channel_id}/schedules',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  50 => 
  array (
    'group' => '频道 · 日程',
    'name' => '修改日程',
    'method' => 'PATCH',
    'path' => '/channels/{channel_id}/schedules/{schedule_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'schedule_id',
    ),
  ),
  51 => 
  array (
    'group' => '频道 · 日程',
    'name' => '删除日程',
    'method' => 'DELETE',
    'path' => '/channels/{channel_id}/schedules/{schedule_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'schedule_id',
    ),
  ),
  52 => 
  array (
    'group' => '频道 · 论坛',
    'name' => '发表帖子',
    'method' => 'PUT',
    'path' => '/channels/{channel_id}/threads',
    'need' => 
    array (
      0 => 'channel_id',
    ),
  ),
  53 => 
  array (
    'group' => '频道 · 论坛',
    'name' => '删除帖子',
    'method' => 'DELETE',
    'path' => '/channels/{channel_id}/threads/{thread_id}',
    'need' => 
    array (
      0 => 'channel_id',
      1 => 'thread_id',
    ),
  ),
  54 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '发送频道私信',
    'method' => 'POST',
    'path' => '/dms/{guild_id}/messages',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  55 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '撤回频道私信',
    'method' => 'DELETE',
    'path' => '/dms/{guild_id}/messages/{message_id}',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'message_id',
    ),
  ),
  56 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '修改频道信息',
    'method' => 'PATCH',
    'path' => '/guilds/{guild_id}',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  57 => 
  array (
    'group' => '频道 · 公告',
    'name' => '创建频道公告',
    'method' => 'POST',
    'path' => '/guilds/{guild_id}/announces',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  58 => 
  array (
    'group' => '频道 · 公告',
    'name' => '删除频道公告',
    'method' => 'DELETE',
    'path' => '/guilds/{guild_id}/announces/{message_id}',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'message_id',
    ),
  ),
  59 => 
  array (
    'group' => '频道 · 消息管理',
    'name' => '申请API权限',
    'method' => 'POST',
    'path' => '/guilds/{guild_id}/api_permission/demand',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  60 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '创建子频道',
    'method' => 'POST',
    'path' => '/guilds/{guild_id}/channels',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  61 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '踢出成员',
    'method' => 'DELETE',
    'path' => '/guilds/{guild_id}/members/{user_id}',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'user_id',
    ),
  ),
  62 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '禁言成员',
    'method' => 'PATCH',
    'path' => '/guilds/{guild_id}/members/{user_id}/mute',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'user_id',
    ),
  ),
  63 => 
  array (
    'group' => '频道 · 身份组',
    'name' => '增加成员身份组',
    'method' => 'PUT',
    'path' => '/guilds/{guild_id}/members/{user_id}/roles/{role_id}',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'user_id',
      2 => 'role_id',
    ),
  ),
  64 => 
  array (
    'group' => '频道 · 身份组',
    'name' => '删除成员身份组',
    'method' => 'DELETE',
    'path' => '/guilds/{guild_id}/members/{user_id}/roles/{role_id}',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'user_id',
      2 => 'role_id',
    ),
  ),
  65 => 
  array (
    'group' => '频道 · 频道与成员',
    'name' => '批量禁言',
    'method' => 'PATCH',
    'path' => '/guilds/{guild_id}/mute',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  66 => 
  array (
    'group' => '频道 · 身份组',
    'name' => '创建身份组',
    'method' => 'POST',
    'path' => '/guilds/{guild_id}/roles',
    'need' => 
    array (
      0 => 'guild_id',
    ),
  ),
  67 => 
  array (
    'group' => '频道 · 身份组',
    'name' => '修改身份组',
    'method' => 'PATCH',
    'path' => '/guilds/{guild_id}/roles/{role_id}',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'role_id',
    ),
  ),
  68 => 
  array (
    'group' => '频道 · 身份组',
    'name' => '删除身份组',
    'method' => 'DELETE',
    'path' => '/guilds/{guild_id}/roles/{role_id}',
    'need' => 
    array (
      0 => 'guild_id',
      1 => 'role_id',
    ),
  ),
  69 => 
  array (
    'group' => '互动 · 回调',
    'name' => '互动事件响应',
    'method' => 'PUT',
    'path' => '/interactions/{interaction_id}',
    'need' => 
    array (
      0 => 'interaction_id',
    ),
    'body' => '{"code":0}',
  ),
  70 => 
  array (
    'group' => '机器人 · 基础',
    'name' => '创建频道私信',
    'method' => 'POST',
    'path' => '/users/@me/dms',
    'need' => 
    array (
    ),
  ),
  71 => 
  array (
    'group' => '机器人 · 基础',
    'name' => '生成分享链接',
    'method' => 'POST',
    'path' => '/v2/generate_url_link',
    'need' => 
    array (
    ),
    'body' => '{"callback_data":"test"}',
  ),
  72 => 
  array (
    'group' => '群 · 入群审批',
    'name' => '创建入群审批策略',
    'method' => 'POST',
    'path' => '/v2/groups/join_approval_strategy',
    'need' => 
    array (
    ),
  ),
  73 => 
  array (
    'group' => '群 · 入群审批',
    'name' => '修改入群审批策略',
    'method' => 'PATCH',
    'path' => '/v2/groups/join_approval_strategy/{strategy_id}',
    'need' => 
    array (
      0 => 'strategy_id',
    ),
  ),
  74 => 
  array (
    'group' => '群 · 入群审批',
    'name' => '删除入群审批策略',
    'method' => 'DELETE',
    'path' => '/v2/groups/join_approval_strategy/{strategy_id}',
    'need' => 
    array (
      0 => 'strategy_id',
    ),
  ),
  75 => 
  array (
    'group' => '群 · 入群审批',
    'name' => '执行审批策略',
    'method' => 'POST',
    'path' => '/v2/groups/join_approval_strategy/{strategy_id}/execute',
    'need' => 
    array (
      0 => 'strategy_id',
    ),
  ),
  76 => 
  array (
    'group' => '群 · 入群审批',
    'name' => '修改审批策略白名单',
    'method' => 'POST',
    'path' => '/v2/groups/join_approval_strategy/{strategy_id}/whitelist_users',
    'need' => 
    array (
      0 => 'strategy_id',
    ),
  ),
  77 => 
  array (
    'group' => '群 · 群成员与禁言',
    'name' => '处理入群申请',
    'method' => 'POST',
    'path' => '/v2/groups/{group_openid}/approval_join_request/{member_openid}',
    'need' => 
    array (
      0 => 'group_openid',
      1 => 'member_openid',
    ),
  ),
  78 => 
  array (
    'group' => '群 · 群成员与禁言',
    'name' => '群成员批量移除',
    'method' => 'POST',
    'path' => '/v2/groups/{group_openid}/batch_remove_members',
    'need' => 
    array (
      0 => 'group_openid',
    ),
  ),
  79 => 
  array (
    'group' => '群 · 群黑名单',
    'name' => '操作群黑名单',
    'method' => 'POST',
    'path' => '/v2/groups/{group_openid}/member_blacklist',
    'need' => 
    array (
      0 => 'group_openid',
    ),
  ),
  80 => 
  array (
    'group' => '群 · 群消息',
    'name' => '发送群消息（文本/媒体）',
    'method' => 'POST',
    'path' => '/v2/groups/{group_openid}/messages',
    'need' => 
    array (
      0 => 'group_openid',
    ),
    'body' => '{"content":"测试消息","msg_type":0,"msg_id":"","msg_seq":1}',
  ),
  81 => 
  array (
    'group' => '群 · 群消息',
    'name' => '撤回群聊消息',
    'method' => 'DELETE',
    'path' => '/v2/groups/{group_openid}/messages/{message_id}',
    'need' => 
    array (
      0 => 'group_openid',
      1 => 'message_id',
    ),
  ),
  82 => 
  array (
    'group' => '群 · 群成员与禁言',
    'name' => '设置群禁言',
    'method' => 'POST',
    'path' => '/v2/groups/{group_openid}/restrict_chat_setting',
    'need' => 
    array (
      0 => 'group_openid',
    ),
  ),
  83 => 
  array (
    'group' => '机器人 · 素材',
    'name' => '素材上传',
    'method' => 'POST',
    'path' => '/v2/media-images/prepare',
    'need' => 
    array (
    ),
    'body' => '{"file_data":"","file_type":1}',
  ),
  84 => 
  array (
    'group' => '互动 · 菜单与面板',
    'name' => '设置菜单',
    'method' => 'PUT',
    'path' => '/v2/menu',
    'need' => 
    array (
    ),
    'body' => '{"button":[]}',
  ),
  85 => 
  array (
    'group' => '互动 · 菜单与面板',
    'name' => '删除菜单',
    'method' => 'DELETE',
    'path' => '/v2/menu',
    'need' => 
    array (
    ),
  ),
  86 => 
  array (
    'group' => '互动 · 菜单与面板',
    'name' => '创建指令面板',
    'method' => 'POST',
    'path' => '/v2/panels',
    'need' => 
    array (
    ),
    'body' => '{"panel":{"text":"测试面板","remark":"","target_type":"group","elements":[]}}',
  ),
  87 => 
  array (
    'group' => '互动 · 菜单与面板',
    'name' => '修改指令面板',
    'method' => 'PUT',
    'path' => '/v2/panels/{panel_id}',
    'need' => 
    array (
      0 => 'panel_id',
    ),
  ),
  88 => 
  array (
    'group' => '互动 · 菜单与面板',
    'name' => '删除指令面板',
    'method' => 'DELETE',
    'path' => '/v2/panels/{panel_id}',
    'need' => 
    array (
      0 => 'panel_id',
    ),
  ),
  89 => 
  array (
    'group' => '互动 · 菜单与面板',
    'name' => '修改面板关联对象',
    'method' => 'PUT',
    'path' => '/v2/panels/{panel_id}/target',
    'need' => 
    array (
      0 => 'panel_id',
    ),
  ),
  90 => 
  array (
    'group' => '单聊 · 消息',
    'name' => '发送单聊消息（文本/媒体）',
    'method' => 'POST',
    'path' => '/v2/users/{user_openid}/messages',
    'need' => 
    array (
      0 => 'user_openid',
    ),
    'body' => '{"content":"测试消息","msg_type":0,"msg_id":"","msg_seq":1}',
  ),
  91 => 
  array (
    'group' => '单聊 · 消息',
    'name' => '撤回单聊消息',
    'method' => 'DELETE',
    'path' => '/v2/users/{user_openid}/messages/{message_id}',
    'need' => 
    array (
      0 => 'user_openid',
      1 => 'message_id',
    ),
  ),
  92 => 
  array (
    'group' => '单聊 · 消息',
    'name' => '流式发送单聊消息',
    'method' => 'POST',
    'path' => '/v2/users/{user_openid}/stream_messages',
    'need' => 
    array (
      0 => 'user_openid',
    ),
    'body' => '{"content":"测试消息","msg_type":0,"msg_id":"","msg_seq":1}',
  ),
  93 => 
  array (
    'group' => '机器人 · 素材',
    'name' => '分片上传完成',
    'method' => 'POST',
    'path' => '/v2/{path}/{target_id}/upload_part_finish',
    'need' => 
    array (
      0 => 'path',
      1 => 'target_id',
    ),
  ),
  94 => 
  array (
    'group' => '机器人 · 素材',
    'name' => '分片上传预上传',
    'method' => 'POST',
    'path' => '/v2/{path}/{target_id}/upload_prepare',
    'need' => 
    array (
      0 => 'path',
      1 => 'target_id',
    ),
  ),
  95 => 
  array (
    'group' => '机器人 · 素材',
    'name' => '推送富媒体',
    'method' => 'POST',
    'path' => '/v2/{prefix}/{target}/files',
    'need' => 
    array (
      0 => 'prefix',
      1 => 'target',
    ),
  ),
  96 => 
  array (
    'group' => '群 · 群成员与禁言',
    'name' => '获取入群申请列表',
    'method' => 'GET',
    'path' => '/v2/groups/{group_openid}/join_request_list',
    'need' => 
    array (
      0 => 'group_openid',
    ),
    'query' => 
    array (
      0 => 
      array (
        0 => 'cursor',
        1 => '',
      ),
      1 => 
      array (
        0 => 'limit',
        1 => '20',
      ),
    ),
  ),
);
}
