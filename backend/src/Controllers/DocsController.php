<?php
declare(strict_types=1);

namespace App\Controllers;

final class DocsController
{
    public function html(): string
    {
        return <<<'HTML'
<!doctype html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>开放模板与数字资源门户 API</title>
  <style>
    body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC",sans-serif;background:#f6f9fc;color:#102033}
    main{max-width:1080px;margin:0 auto;padding:42px 24px 60px}
    h1{font-size:32px;margin:0 0 10px}
    p{color:#607086;line-height:1.7}
    table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #dbe4ef;border-radius:12px;overflow:hidden;box-shadow:0 18px 50px rgba(15,35,70,.08)}
    th,td{padding:13px 14px;border-bottom:1px solid #edf2f7;text-align:left;white-space:nowrap}
    th{background:#eef5f8;color:#0f766e;font-size:13px}
    code{background:#e8f2f2;color:#0f766e;padding:2px 7px;border-radius:6px}
    .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px;margin:24px 0}
    .box{background:#fff;border:1px solid #dbe4ef;border-radius:12px;padding:16px}
    .box strong{display:block;margin-bottom:6px}
    @media(max-width:760px){main{padding:28px 16px}.wrap{overflow:auto}h1{font-size:26px}}
  </style>
</head>
<body>
<main>
  <h1>开放模板与数字资源门户 API</h1>
  <p>所有业务接口统一返回 <code>{code,message,data}</code>，前端通过同域 <code>/api</code> 代理访问 PHP 服务。资源下载接口会写入下载记录并更新排行。</p>
  <section class="grid">
    <div class="box"><strong>认证</strong><span>会话登录、注册、退出、当前用户</span></div>
    <div class="box"><strong>资源分发</strong><span>搜索筛选、详情、收藏、点赞、下载统计</span></div>
    <div class="box"><strong>内容运营</strong><span>分类、标签、公告、审核流</span></div>
    <div class="box"><strong>数据看板</strong><span>下载、收藏、新增、待办与趋势</span></div>
  </section>
  <div class="wrap">
  <table>
    <thead><tr><th>方法</th><th>路径</th><th>说明</th></tr></thead>
    <tbody>
      <tr><td>POST</td><td><code>/api/auth/login</code></td><td>登录</td></tr>
      <tr><td>GET</td><td><code>/api/dashboard/summary</code></td><td>数据看板</td></tr>
      <tr><td>GET/POST</td><td><code>/api/resources</code></td><td>资源列表与上传</td></tr>
      <tr><td>GET/PUT/DELETE</td><td><code>/api/resources/{id}</code></td><td>资源详情、编辑、删除</td></tr>
      <tr><td>GET</td><td><code>/api/resources/{id}/download</code></td><td>下载并记录日志</td></tr>
      <tr><td>POST</td><td><code>/api/resources/{id}/favorite</code></td><td>收藏切换</td></tr>
      <tr><td>POST</td><td><code>/api/resources/{id}/like</code></td><td>点赞切换</td></tr>
      <tr><td>GET/POST</td><td><code>/api/categories</code></td><td>资源分类管理</td></tr>
      <tr><td>GET/POST</td><td><code>/api/tags</code></td><td>标签管理</td></tr>
      <tr><td>GET/POST</td><td><code>/api/announcements</code></td><td>公告管理</td></tr>
      <tr><td>GET</td><td><code>/api/reviews/pending</code></td><td>审核待办</td></tr>
      <tr><td>POST</td><td><code>/api/reviews/{id}/approve</code></td><td>审核通过</td></tr>
      <tr><td>POST</td><td><code>/api/reviews/{id}/reject</code></td><td>审核驳回</td></tr>
      <tr><td>GET</td><td><code>/api/download-logs</code></td><td>下载记录</td></tr>
      <tr><td>GET/POST/PUT/DELETE</td><td><code>/api/users</code></td><td>用户与角色管理</td></tr>
    </tbody>
  </table>
  </div>
</main>
</body>
</html>
HTML;
    }
}

