import { api, downloadResource } from './api.js';
import { state, roles, reviewStatus } from './state.js';
import {
  badge,
  closeModal,
  confirmModal,
  escapeHtml,
  fileSize,
  formatDate,
  icon,
  openModal,
  pageHead,
  pagination,
  resourceCard,
  reviewBadge,
  roleBadge,
  statusBadge,
  table,
  tagsHtml,
  toast,
  validateForm,
} from './ui.js';

function queryString(query, patch = {}) {
  const next = new URLSearchParams(query);
  Object.entries(patch).forEach(([key, value]) => {
    if (value === undefined || value === null || value === '') next.delete(key);
    else next.set(key, value);
  });
  return next.toString();
}

function routeWithQuery(path, query, patch) {
  const qs = queryString(query, patch);
  return `#/${path}${qs ? `?${qs}` : ''}`;
}

function value(query, key, fallback = '') {
  return query.get(key) ?? fallback;
}

function canManageResources() {
  return ['admin', 'editor'].includes(state.user?.role);
}

function canReview() {
  return ['admin', 'reviewer'].includes(state.user?.role);
}

export async function renderLoginPage(app, ctx) {
  const landing = await api.get('/public/landing', { silent: true }).catch(() => ({
    metrics: { resourceCount: 0, categoryCount: 0, downloadCount: 0, favoriteCount: 0 },
    hotResources: [],
    latestResources: [],
    announcement: null,
  }));
  app.innerHTML = `
    <main class="login-page">
      <section class="login-shell">
        <div class="login-brand">
          <div class="brand-content">
            <div>
              <div class="brand-logo">OS</div>
              <div class="brand-copy">
                <h1>开源模板与数字资源分发门户</h1>
                <p>面向设计师、开发者和运营人员的资源分发工作台，从提交、审核到下载统计形成完整闭环。</p>
              </div>
            </div>
            <div class="brand-metrics">
              <div class="metric-tile"><strong>${landing.metrics.resourceCount}</strong><span>上架资源</span></div>
              <div class="metric-tile"><strong>${landing.metrics.categoryCount}</strong><span>开放分类</span></div>
              <div class="metric-tile"><strong>${landing.metrics.downloadCount}</strong><span>累计下载</span></div>
              <div class="metric-tile"><strong>${landing.metrics.favoriteCount}</strong><span>收藏沉淀</span></div>
            </div>
            <div class="login-preview">
              <div class="preview-panel">
                <h3>${escapeHtml(landing.announcement?.title || '最新资源合集')}</h3>
                <p>${escapeHtml(landing.announcement?.summary || '登录后查看审核通过的资源、公告和统计数据。')}</p>
              </div>
              <div class="preview-panel">
                <h3>热门资源</h3>
                <div class="preview-list">
                  ${(landing.hotResources || []).slice(0, 3).map(item => `
                    <div class="preview-item"><strong>${escapeHtml(item.title)}</strong><span>${Number(item.download_count || 0)} 次</span></div>
                  `).join('') || '<p>暂无排行数据</p>'}
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="login-form-zone">
          <section class="auth-panel">
            <h2>欢迎回来</h2>
            <p>登录后可浏览资源、收藏下载、提交审核与维护公告。</p>
            <div class="auth-tabs">
              <button class="active" data-auth-tab="login">登录</button>
              <button data-auth-tab="register">注册访客</button>
            </div>
            <div id="auth-form-host"></div>
          </section>
        </div>
      </section>
    </main>
  `;

  const host = app.querySelector('#auth-form-host');
  const renderLogin = () => {
    host.innerHTML = `
      <form class="form-grid" id="login-form" autocomplete="on" novalidate>
        <div class="form-row"><label class="required">用户名</label><input class="input" name="username" required minlength="3" placeholder="请输入用户名"></div>
        <div class="form-row"><label class="required">密码</label><input class="input" name="password" type="password" required minlength="6" placeholder="请输入密码"></div>
        <button class="btn btn-primary" type="submit">${icon('profile')}登录系统</button>
      </form>
    `;
    host.querySelector('form').addEventListener('submit', async (event) => {
      event.preventDefault();
      const form = event.currentTarget;
      if (!validateForm(form)) return;
      const fd = new FormData(form);
      const data = await api.post('/auth/login', {
        username: fd.get('username'),
        password: fd.get('password'),
      }).catch(() => null);
      if (!data) return;
      state.user = data.user;
      toast('success', '登录成功');
      ctx.navigate('#/dashboard');
    });
  };
  const renderRegister = () => {
    host.innerHTML = `
      <form class="form-grid" id="register-form" autocomplete="on" novalidate>
        <div class="form-row"><label class="required">用户名</label><input class="input" name="username" required minlength="3" placeholder="3 到 50 个字符"></div>
        <div class="form-row"><label class="required">昵称</label><input class="input" name="displayName" required minlength="2" placeholder="用于页面展示"></div>
        <div class="two-col">
          <div class="form-row"><label>邮箱</label><input class="input" name="email" type="email" placeholder="可留空"></div>
          <div class="form-row"><label>手机号</label><input class="input" name="phone" pattern="^1[3-9]\\d{9}$" placeholder="可留空"></div>
        </div>
        <div class="form-row"><label class="required">密码</label><input class="input" name="password" type="password" required minlength="6" placeholder="至少 6 位"></div>
        <button class="btn btn-primary" type="submit">${icon('plus')}创建访客账号</button>
      </form>
    `;
    host.querySelector('form').addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!validateForm(event.currentTarget)) return;
      const fd = new FormData(event.currentTarget);
      const phone = String(fd.get('phone') || '');
      if (phone && !/^1[3-9]\d{9}$/.test(phone)) {
        toast('error', '请输入正确的手机号');
        return;
      }
      const data = Object.fromEntries(fd.entries());
      const ok = await api.post('/auth/register', data).catch(() => null);
      if (!ok) return;
      toast('success', '注册成功，请登录');
      app.querySelector('[data-auth-tab="login"]').click();
    });
  };
  app.querySelectorAll('[data-auth-tab]').forEach(btn => {
    btn.addEventListener('click', () => {
      app.querySelectorAll('[data-auth-tab]').forEach(tab => tab.classList.remove('active'));
      btn.classList.add('active');
      btn.dataset.authTab === 'login' ? renderLogin() : renderRegister();
    });
  });
  renderLogin();
}

export async function renderDashboard(container, ctx) {
  ctx.setTitle('工作台', '关键指标与资源流转状态');
  const data = await api.get('/dashboard/summary').catch(() => null);
  if (!data) return;
  const cards = [
    ['今日下载量', data.metrics.todayDownloads, 'download'],
    ['热门资源数', data.metrics.hotResourceCount, 'resource'],
    ['收藏数', data.metrics.favoriteCount, 'heart'],
    ['新增资源数', data.metrics.newResourceCount, 'plus'],
    ['审核待办数', data.metrics.pendingReviewCount, 'review'],
  ];
  const maxValue = Math.max(1, ...data.trend.map(item => Math.max(item.downloads, item.visits)));
  container.innerHTML = `
    ${pageHead(roleDashboardTitle(), roleDashboardDesc())}
    <section class="metric-grid">
      ${cards.map(([label, number, iconName]) => `
        <article class="stat-card"><span>${icon(iconName)} ${label}</span><strong>${number}</strong><small class="muted">${roleMetricHint(label)}</small></article>
      `).join('')}
    </section>
    <section class="dashboard-grid">
      <div class="panel">
        <div class="panel-head"><h3>近 7 天访问与下载</h3><span class="muted">按日汇总</span></div>
        <div class="trend-bars">
          ${data.trend.map(item => `
            <div class="bar-cell">
              <div class="bar" style="height:${Math.max(8, (item.downloads / maxValue) * 170)}px"></div>
              <span>${item.date.slice(5)}</span>
              <strong>${item.downloads}</strong>
            </div>
          `).join('')}
        </div>
      </div>
      <div class="panel">
        <div class="panel-head"><h3>热门排行</h3><button class="btn btn-secondary" data-go="#/resources?sort=hot">${icon('resource')}查看资源</button></div>
        <div class="preview-list">
          ${data.hotResources.map((item, index) => `
            <div class="preview-item" style="color:var(--text);border-color:var(--border)">
              <strong>${index + 1}. ${escapeHtml(item.title)}</strong>
              <span>${item.download_count} 下载</span>
            </div>
          `).join('')}
        </div>
      </div>
    </section>
    <section class="dashboard-grid" style="margin-top:16px">
      <div class="panel">
        <div class="panel-head"><h3>最新上架</h3><span class="muted">审核通过后自动进入资源中心</span></div>
        <div class="resource-grid">${data.latestResources.map(resourceCard).join('')}</div>
      </div>
      <div class="panel">
        <div class="panel-head"><h3>公告引导</h3><button class="btn btn-secondary" data-go="#/announcements">${icon('bell')}全部公告</button></div>
        ${(data.announcements || []).map(a => `
          <article class="announcement-card" style="padding:14px;margin-bottom:10px">
            <strong>${escapeHtml(a.title)}</strong>
            <p class="muted" style="margin:8px 0 0;line-height:1.65">${escapeHtml(a.summary)}</p>
          </article>
        `).join('') || '<div class="empty-state"><div><strong>暂无公告</strong><span>发布公告后会显示在这里。</span></div></div>'}
      </div>
    </section>
  `;
  bindResourceNavigation(container, ctx);
}

function roleDashboardTitle() {
  const map = {
    admin: '资源运营总览',
    editor: '我的资源工作台',
    reviewer: '审核工作台',
    visitor: '我的资源中心',
  };
  return map[state.user?.role] || '工作台';
}

function roleDashboardDesc() {
  const map = {
    admin: '跟踪下载、收藏、审核和上架状态，保持资源分发稳定运转。',
    editor: '查看资源提交、审核进度和下载反馈，持续优化资源质量。',
    reviewer: '集中处理待审核资源，确保访客看到可用、可下载的内容。',
    visitor: '发现热门模板，收藏常用资源，并查看自己的下载记录。',
  };
  return map[state.user?.role] || '';
}

function roleMetricHint(label) {
  if (state.user?.role === 'visitor' && ['今日下载量', '收藏数'].includes(label)) return '与你当前账号相关';
  if (state.user?.role === 'editor') return '与资源编辑工作相关';
  return '实时读取数据库';
}

export async function renderResources(container, ctx) {
  ctx.setTitle('资源中心', '搜索、筛选、查看详情并下载资源');
  const [meta, data] = await Promise.all([
    api.get('/resources/meta'),
    api.get(`/resources?${queryString(ctx.query)}`),
  ]).catch(() => [null, null]);
  if (!data || !meta) return;
  container.innerHTML = `
    ${pageHead('资源中心', '通过分类、标签和关键词快速定位模板资源。', canManageResources() ? `<button class="btn btn-primary" data-action="new-resource">${icon('plus')}上传资源</button>` : '')}
    <section class="toolbar">
      <div class="form-row"><input class="input" data-filter="keyword" value="${escapeHtml(value(ctx.query, 'keyword'))}" placeholder="搜索资源标题、摘要或说明"></div>
      <select class="select" data-filter="categoryId"><option value="">全部分类</option>${meta.categories.map(c => `<option value="${c.id}" ${value(ctx.query, 'categoryId') == c.id ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}</select>
      <select class="select" data-filter="tagId"><option value="">全部标签</option>${meta.tags.map(t => `<option value="${t.id}" ${value(ctx.query, 'tagId') == t.id ? 'selected' : ''}>${escapeHtml(t.name)}</option>`).join('')}</select>
      <select class="select" data-filter="sort">
        <option value="hot" ${value(ctx.query, 'sort', 'hot') === 'hot' ? 'selected' : ''}>热门优先</option>
        <option value="newest" ${value(ctx.query, 'sort') === 'newest' ? 'selected' : ''}>最新上架</option>
        <option value="downloads" ${value(ctx.query, 'sort') === 'downloads' ? 'selected' : ''}>下载最多</option>
        <option value="favorites" ${value(ctx.query, 'sort') === 'favorites' ? 'selected' : ''}>收藏最多</option>
      </select>
      <button class="btn btn-secondary" data-action="apply-filter">${icon('search')}筛选</button>
    </section>
    ${data.items.length ? `<section class="resource-grid">${data.items.map(resourceCard).join('')}</section>` : '<div class="empty-state panel"><div><strong>没有匹配资源</strong><span>换个关键词或清空筛选条件试试。</span></div></div>'}
    ${pagination(data.pagination)}
  `;
  bindResourceNavigation(container, ctx);
  bindPager(container, ctx, 'resources');
  container.querySelector('[data-action="apply-filter"]').addEventListener('click', () => applyResourceFilter(container, ctx));
  container.querySelectorAll('[data-filter]').forEach(input => input.addEventListener('keydown', event => {
    if (event.key === 'Enter') applyResourceFilter(container, ctx);
  }));
  container.querySelector('[data-action="new-resource"]')?.addEventListener('click', () => openResourceForm(null, meta, ctx));
}

function applyResourceFilter(container, ctx) {
  const patch = { page: 1 };
  container.querySelectorAll('[data-filter]').forEach(input => patch[input.dataset.filter] = input.value);
  ctx.navigate(routeWithQuery('resources', ctx.query, patch));
}

export async function renderResourceDetail(container, ctx, id) {
  ctx.setTitle('资源详情', '查看资源说明、下载记录和审核状态');
  const [meta, data] = await Promise.all([
    api.get('/resources/meta'),
    api.get(`/resources/${id}`),
  ]).catch(() => [null, null]);
  if (!data || !meta) return;
  const r = data.resource;
  const canEdit = state.user?.role === 'admin' || (state.user?.role === 'editor' && Number(r.author_id) === Number(state.user.id));
  container.innerHTML = `
    ${pageHead('资源详情', r.summary, `<button class="btn btn-secondary" data-go="#/resources">${icon('resource')}返回列表</button>`)}
    <section class="detail-grid">
      <article class="panel detail-hero">
        <div class="card-cover cover-${escapeHtml(r.cover_style)}"><span>${escapeHtml(r.category_name)}</span><strong>${escapeHtml(r.title.slice(0, 1))}</strong></div>
        <div class="detail-body">
          <div class="inline-meta">${reviewBadge(r.review_status)}<span class="tag">${escapeHtml(r.category_name)}</span><span class="muted">作者：${escapeHtml(r.author_name)}</span></div>
          <h2>${escapeHtml(r.title)}</h2>
          <p>${escapeHtml(r.description)}</p>
          <div class="tag-row">${tagsHtml(r.tags)}</div>
          <div class="inline-meta" style="margin-top:18px">
            <button class="btn btn-primary" data-action="download" data-id="${r.id}">${icon('download')}下载资源</button>
            <button class="btn btn-secondary" data-action="favorite" data-id="${r.id}">${icon('heart')}${r.is_favorited ? '取消收藏' : '收藏'}</button>
            <button class="btn btn-secondary" data-action="like" data-id="${r.id}">${icon('like')}${r.is_liked ? '取消点赞' : '点赞'}</button>
            ${canEdit ? `<button class="btn btn-secondary" data-action="edit-resource">${icon('edit')}编辑</button>` : ''}
            ${canEdit && ['draft','rejected'].includes(r.review_status) ? `<button class="btn btn-secondary" data-action="submit-resource">${icon('review')}提交审核</button>` : ''}
          </div>
        </div>
      </article>
      <aside class="panel">
        <div class="panel-head"><h3>资源信息</h3>${reviewBadge(r.review_status)}</div>
        <div class="preview-list">
          <div class="preview-item" style="color:var(--text);border-color:var(--border)"><strong>文件</strong><span>${escapeHtml(r.file_name)}</span></div>
          <div class="preview-item" style="color:var(--text);border-color:var(--border)"><strong>大小</strong><span>${fileSize(r.file_size)}</span></div>
          <div class="preview-item" style="color:var(--text);border-color:var(--border)"><strong>下载</strong><span>${r.download_count} 次</span></div>
          <div class="preview-item" style="color:var(--text);border-color:var(--border)"><strong>收藏</strong><span>${r.favorite_count} 次</span></div>
          <div class="preview-item" style="color:var(--text);border-color:var(--border)"><strong>点赞</strong><span>${r.like_count} 次</span></div>
          <div class="preview-item" style="color:var(--text);border-color:var(--border)"><strong>发布时间</strong><span>${formatDate(r.published_at || r.created_at)}</span></div>
        </div>
        ${r.rejection_reason ? `<p class="badge badge-rose" style="margin-top:14px">${escapeHtml(r.rejection_reason)}</p>` : ''}
      </aside>
    </section>
    <section class="dashboard-grid" style="margin-top:16px">
      <div class="table-panel">
        <div class="panel-head" style="padding:16px 16px 0"><h3>最近下载记录</h3><span class="muted">实时写入数据库</span></div>
        ${table(['用户', '时间'], (r.recent_downloads || []).map(log => `<tr><td>${escapeHtml(log.user_name)}</td><td>${formatDate(log.downloaded_at)}</td></tr>`), '暂无下载记录')}
      </div>
      <div class="table-panel">
        <div class="panel-head" style="padding:16px 16px 0"><h3>审核记录</h3><span class="muted">资源流转留痕</span></div>
        ${table(['动作', '审核员', '意见', '时间'], (r.review_logs || []).map(log => `<tr><td>${reviewBadge(log.action)}</td><td>${escapeHtml(log.reviewer_name || '-')}</td><td>${escapeHtml(log.comment || '-')}</td><td>${formatDate(log.created_at)}</td></tr>`), '暂无审核记录')}
      </div>
    </section>
  `;
  container.querySelector('[data-action="download"]').addEventListener('click', async () => { await downloadResource(id).catch(() => null); ctx.refresh(); });
  container.querySelector('[data-action="favorite"]').addEventListener('click', async () => { await api.post(`/resources/${id}/favorite`, {}).then(() => toast('success', '收藏状态已更新')).catch(() => null); ctx.refresh(); });
  container.querySelector('[data-action="like"]').addEventListener('click', async () => { await api.post(`/resources/${id}/like`, {}).then(() => toast('success', '点赞状态已更新')).catch(() => null); ctx.refresh(); });
  container.querySelector('[data-action="edit-resource"]')?.addEventListener('click', () => openResourceForm(r, meta, ctx));
  container.querySelector('[data-action="submit-resource"]')?.addEventListener('click', () => confirmModal({
    title: '提交审核',
    message: '提交后资源将进入审核队列，审核通过后访客才可以浏览下载。',
    confirmText: '提交',
    onConfirm: async () => { await api.post(`/resources/${id}/submit`, {}); toast('success', '已提交审核'); ctx.refresh(); },
  }));
}

function openResourceForm(resource, meta, ctx) {
  const selectedTags = new Set((resource?.tags || []).map(t => String(t.id)));
  openModal({
    title: resource ? '编辑资源' : '上传资源',
    content: `
      <form id="resource-form" class="form-grid" novalidate>
        <div class="two-col">
          <div class="form-row"><label class="required">资源标题</label><input class="input" name="title" required value="${escapeHtml(resource?.title || '')}"></div>
          <div class="form-row"><label class="required">资源分类</label><select class="select" name="categoryId" required>${meta.categories.map(c => `<option value="${c.id}" ${Number(resource?.category_id) === Number(c.id) ? 'selected' : ''}>${escapeHtml(c.name)}</option>`).join('')}</select></div>
        </div>
        <div class="form-row"><label class="required">资源摘要</label><input class="input" name="summary" required minlength="6" value="${escapeHtml(resource?.summary || '')}"></div>
        <div class="form-row"><label class="required">资源说明</label><textarea class="textarea" name="description" required minlength="10">${escapeHtml(resource?.description || '')}</textarea></div>
        <div class="two-col">
          <div class="form-row"><label class="required">封面色</label><select class="select" name="coverStyle">${['teal','blue','amber','rose','slate','green'].map(v => `<option value="${v}" ${resource?.cover_style === v ? 'selected' : ''}>${v}</option>`).join('')}</select></div>
          <div class="form-row"><label class="${resource ? '' : 'required'}">资源文件</label><input class="input" name="file" type="file" ${resource ? '' : 'required'}></div>
        </div>
        <div class="form-row"><label>资源标签</label><div class="checkbox-grid">${meta.tags.map(t => `<label class="check-chip"><input type="checkbox" name="tagIds" value="${t.id}" ${selectedTags.has(String(t.id)) ? 'checked' : ''}>${escapeHtml(t.name)}</label>`).join('')}</div></div>
        <div class="two-col">
          <div class="form-row"><label class="required">资源状态</label><select class="select" name="reviewStatus">${resourceStatusOptions(resource)}</select></div>
          <label class="check-chip" style="align-self:end"><input type="checkbox" name="isFeatured" value="1" ${Number(resource?.is_featured || 0) ? 'checked' : ''}>推荐资源</label>
        </div>
      </form>
    `,
    footer: `<button class="btn btn-secondary" data-close-modal>取消</button><button class="btn btn-primary" data-save-resource>${icon('check')}${resource ? '保存修改' : '上传资源'}</button>`,
    onMount(root) {
      root.querySelector('[data-save-resource]').addEventListener('click', async () => {
        const form = root.querySelector('#resource-form');
        const fd = new FormData(form);
        if (!validateForm(form)) return;
        const path = resource ? `/resources/${resource.id}` : '/resources';
        const ok = await api.upload(path, fd).catch(() => null);
        if (!ok) return;
        toast('success', resource ? '资源已更新' : '资源已上传');
        closeModal();
        ctx.refresh();
      });
    },
  });
}

function resourceStatusOptions(resource) {
  const base = state.user?.role === 'admin'
    ? ['draft', 'pending', 'approved', 'rejected']
    : ['draft', 'pending'];
  const current = resource?.review_status || 'draft';
  return base.map(status => `<option value="${status}" ${current === status ? 'selected' : ''}>${reviewStatus[status]}</option>`).join('');
}

function bindResourceNavigation(container, ctx) {
  container.querySelectorAll('[data-action="view-resource"], .resource-card').forEach(el => {
    el.addEventListener('click', (event) => {
      const id = event.currentTarget.dataset.id || event.currentTarget.dataset.resourceId;
      if (id) ctx.navigate(`#/resources/${id}`);
    });
  });
  container.querySelectorAll('[data-go]').forEach(btn => btn.addEventListener('click', () => ctx.navigate(btn.dataset.go)));
}

export async function renderReviews(container, ctx) {
  ctx.setTitle('审核中心', '处理编辑提交的资源审核任务');
  const data = await api.get(`/reviews/pending?${queryString(ctx.query)}`).catch(() => null);
  if (!data) return;
  container.innerHTML = `
    ${pageHead('审核中心', '审核通过后资源会进入访客可下载列表。')}
    <section class="toolbar compact">
      <input class="input" data-filter="keyword" value="${escapeHtml(value(ctx.query, 'keyword'))}" placeholder="搜索资源标题或分类">
      <button class="btn btn-secondary" data-action="search-review">${icon('search')}搜索</button>
    </section>
    <section class="table-panel">
      ${table(['资源', '分类', '编辑', '提交时间', '操作'], data.items.map(item => `
        <tr>
          <td><strong>${escapeHtml(item.title)}</strong><br><span class="muted">${escapeHtml(item.summary)}</span></td>
          <td>${escapeHtml(item.category_name)}</td>
          <td>${escapeHtml(item.author_name)}</td>
          <td>${formatDate(item.submitted_at)}</td>
          <td class="action-cell"><div class="row-actions">
            <button class="btn btn-secondary" data-go="#/resources/${item.id}">${icon('eye')}查看</button>
            <button class="btn btn-primary" data-review="approve" data-id="${item.id}">${icon('check')}通过</button>
            <button class="btn btn-danger" data-review="reject" data-id="${item.id}">${icon('x')}驳回</button>
          </div></td>
        </tr>
      `), '暂无待审核资源')}
      ${pagination(data.pagination)}
    </section>
  `;
  bindPager(container, ctx, 'reviews');
  container.querySelector('[data-action="search-review"]').addEventListener('click', () => ctx.navigate(routeWithQuery('reviews', ctx.query, { keyword: container.querySelector('[data-filter="keyword"]').value, page: 1 })));
  container.querySelectorAll('[data-go]').forEach(btn => btn.addEventListener('click', () => ctx.navigate(btn.dataset.go)));
  container.querySelectorAll('[data-review]').forEach(btn => btn.addEventListener('click', () => openReviewModal(btn.dataset.id, btn.dataset.review, ctx)));
}

function openReviewModal(id, action, ctx) {
  const reject = action === 'reject';
  openModal({
    title: reject ? '驳回资源' : '审核通过',
    content: `<form id="review-form" class="form-grid" novalidate><div class="form-row"><label class="${reject ? 'required' : ''}">审核意见</label><textarea class="textarea" name="comment" ${reject ? 'required' : ''} placeholder="${reject ? '请说明需要编辑补充的内容' : '可填写通过说明'}"></textarea></div></form>`,
    footer: `<button class="btn btn-secondary" data-close-modal>取消</button><button class="btn ${reject ? 'btn-danger' : 'btn-primary'}" data-submit-review>${reject ? '确认驳回' : '确认通过'}</button>`,
    onMount(root) {
      root.querySelector('[data-submit-review]').addEventListener('click', async () => {
        const form = root.querySelector('#review-form');
        if (!validateForm(form)) return;
        const comment = new FormData(form).get('comment');
        await api.post(`/reviews/${id}/${reject ? 'reject' : 'approve'}`, { comment }).then(() => toast('success', reject ? '已驳回资源' : '已审核通过')).catch(() => null);
        closeModal();
        ctx.refresh();
      });
    },
  });
}

export async function renderDownloads(container, ctx) {
  ctx.setTitle('下载记录', '查看资源下载流水和文件分发情况');
  const data = await api.get(`/download-logs?${queryString(ctx.query)}`).catch(() => null);
  if (!data) return;
  container.innerHTML = `
    ${pageHead('下载记录', '每一次下载都会记录资源、用户、时间和访问来源。')}
    <section class="toolbar compact">
      <input class="input" data-filter="keyword" value="${escapeHtml(value(ctx.query, 'keyword'))}" placeholder="搜索资源、用户或分类">
      <button class="btn btn-secondary" data-action="search">${icon('search')}搜索</button>
    </section>
    <section class="table-panel">
      ${table(['资源', '分类', '下载用户', '文件', '下载时间'], data.items.map(log => `
        <tr><td>${escapeHtml(log.resource_title)}</td><td>${escapeHtml(log.category_name)}</td><td>${escapeHtml(log.user_name)}</td><td>${escapeHtml(log.file_name)}</td><td>${formatDate(log.downloaded_at)}</td></tr>
      `), '暂无下载记录')}
      ${pagination(data.pagination)}
    </section>
  `;
  bindPager(container, ctx, 'downloads');
  container.querySelector('[data-action="search"]').addEventListener('click', () => ctx.navigate(routeWithQuery('downloads', ctx.query, { keyword: container.querySelector('[data-filter="keyword"]').value, page: 1 })));
}

export async function renderFavorites(container, ctx) {
  ctx.setTitle('我的收藏', '快速回到常用资源');
  const data = await api.get(`/favorites?${queryString(ctx.query)}`).catch(() => null);
  if (!data) return;
  container.innerHTML = `
    ${pageHead('我的收藏', '收藏资源会同步写入数据库，便于重复下载。')}
    ${data.items.length ? `<section class="resource-grid">${data.items.map(resourceCard).join('')}</section>` : '<div class="empty-state panel"><div><strong>还没有收藏资源</strong><span>在资源详情中点击收藏后会显示在这里。</span></div></div>'}
    ${pagination(data.pagination)}
  `;
  bindResourceNavigation(container, ctx);
  bindPager(container, ctx, 'favorites');
}

export async function renderCategories(container, ctx) {
  await renderSimpleCrud(container, ctx, categoryConfig());
}

export async function renderTags(container, ctx) {
  await renderSimpleCrud(container, ctx, tagConfig());
}

export async function renderAnnouncements(container, ctx) {
  await renderSimpleCrud(container, ctx, announcementConfig());
}

export async function renderUsers(container, ctx) {
  await renderSimpleCrud(container, ctx, userConfig());
}

function categoryConfig() {
  return {
    route: 'categories',
    endpoint: '/categories',
    title: '分类管理',
    desc: '维护资源分类、排序和启用状态。',
    canWrite: ['admin', 'editor'].includes(state.user.role),
    headers: ['分类', '描述', '排序', '状态', '资源数', '操作'],
    row: item => `<tr><td><strong>${escapeHtml(item.name)}</strong><br><span class="muted">${escapeHtml(item.slug)}</span></td><td>${escapeHtml(item.description || '-')}</td><td>${item.sort_order}</td><td>${statusBadge(item.status)}</td><td>${item.resource_count}</td><td class="action-cell">${crudButtons(item)}</td></tr>`,
    fields: [
      ['name', '分类名称', 'text', true],
      ['description', '分类描述', 'textarea', false],
      ['sortOrder', '排序', 'number', false, 'sort_order'],
      ['status', '状态', 'select', true, null, [['enabled','启用'],['disabled','停用']]],
    ],
  };
}

function tagConfig() {
  return {
    route: 'tags',
    endpoint: '/tags',
    title: '标签管理',
    desc: '维护资源标签和展示色，用于搜索筛选。',
    canWrite: ['admin', 'editor'].includes(state.user.role),
    headers: ['标签', '颜色', '状态', '使用数', '操作'],
    row: item => `<tr><td><strong>${escapeHtml(item.name)}</strong><br><span class="muted">${escapeHtml(item.slug)}</span></td><td><span class="tag"><i class="tag-dot" style="background:${escapeHtml(item.color)}"></i>${escapeHtml(item.color)}</span></td><td>${statusBadge(item.status)}</td><td>${item.resource_count}</td><td class="action-cell">${crudButtons(item)}</td></tr>`,
    fields: [
      ['name', '标签名称', 'text', true],
      ['color', '标签颜色', 'color', true],
      ['status', '状态', 'select', true, null, [['enabled','启用'],['disabled','停用']]],
    ],
  };
}

function announcementConfig() {
  const write = ['admin', 'editor'].includes(state.user.role);
  return {
    route: 'announcements',
    endpoint: '/announcements',
    title: '公告管理',
    desc: '发布资源合集公告，引导访客查看最新资源。',
    canWrite: write,
    headers: ['公告', '状态', '置顶', '发布人', '发布时间', '操作'],
    row: item => `<tr><td><strong>${escapeHtml(item.title)}</strong><br><span class="muted">${escapeHtml(item.summary)}</span></td><td>${badge(item.status === 'published' ? '已发布' : '草稿', item.status === 'published' ? 'green' : 'slate')}</td><td>${Number(item.is_pinned) ? badge('置顶','amber') : '-'}</td><td>${escapeHtml(item.creator_name || '-')}</td><td>${formatDate(item.published_at)}</td><td class="action-cell">${write ? crudButtons(item) : `<button class="btn btn-secondary" data-action="view-text" data-content="${escapeHtml(item.content)}">${icon('eye')}查看</button>`}</td></tr>`,
    fields: [
      ['title', '公告标题', 'text', true],
      ['summary', '公告摘要', 'text', true],
      ['content', '公告内容', 'textarea', true],
      ['status', '状态', 'select', true, null, [['draft','草稿'],['published','发布']]],
      ['isPinned', '置顶公告', 'checkbox', false, 'is_pinned'],
    ],
  };
}

function userConfig() {
  return {
    route: 'users',
    endpoint: '/users',
    title: '用户管理',
    desc: '维护系统账号、角色与启用状态。',
    canWrite: state.user.role === 'admin',
    headers: ['用户', '角色', '状态', '联系方式', '创建时间', '操作'],
    row: item => {
      const self = Number(item.id) === Number(state.user.id);
      const actions = `<div class="row-actions"><button class="btn btn-secondary" data-action="edit" data-id="${item.id}">${icon('edit')}编辑</button>${self ? `<button class="btn btn-danger" disabled>${icon('trash')}删除</button>` : `<button class="btn btn-danger" data-action="delete" data-id="${item.id}">${icon('trash')}删除</button>`}</div>`;
      return `<tr><td><strong>${escapeHtml(item.display_name)}</strong><br><span class="muted">${escapeHtml(item.username)}</span></td><td>${roleBadge(item.role)}</td><td>${statusBadge(item.status)}</td><td>${escapeHtml(item.email || '-')}${item.phone ? `<br><span class="muted">${escapeHtml(item.phone)}</span>` : ''}</td><td>${formatDate(item.created_at)}</td><td class="action-cell">${actions}</td></tr>`;
    },
    fields: [
      ['username', '用户名', 'text', true],
      ['displayName', '昵称', 'text', true, 'display_name'],
      ['password', '密码', 'password', false],
      ['role', '角色', 'select', true, null, [['admin','系统管理员'],['editor','资源编辑'],['reviewer','审核员'],['visitor','普通访客']]],
      ['status', '状态', 'select', true, null, [['enabled','启用'],['disabled','停用']]],
      ['email', '邮箱', 'email', false],
      ['phone', '手机号', 'tel', false],
      ['avatarColor', '头像颜色', 'color', false, 'avatar_color'],
    ],
  };
}

function crudButtons(item) {
  return `<div class="row-actions"><button class="btn btn-secondary" data-action="edit" data-id="${item.id}">${icon('edit')}编辑</button><button class="btn btn-danger" data-action="delete" data-id="${item.id}">${icon('trash')}删除</button></div>`;
}

async function renderSimpleCrud(container, ctx, config) {
  ctx.setTitle(config.title, config.desc);
  const data = await api.get(`${config.endpoint}?${queryString(ctx.query)}`).catch(() => null);
  if (!data) return;
  container.innerHTML = `
    ${pageHead(config.title, config.desc, config.canWrite ? `<button class="btn btn-primary" data-action="new">${icon('plus')}新增</button>` : '')}
    <section class="toolbar compact">
      <input class="input" data-filter="keyword" value="${escapeHtml(value(ctx.query, 'keyword'))}" placeholder="输入关键词搜索">
      <button class="btn btn-secondary" data-action="search">${icon('search')}搜索</button>
    </section>
    <section class="table-panel">
      ${table(config.headers, data.items.map(config.row), '暂无数据')}
      ${pagination(data.pagination)}
    </section>
  `;
  bindPager(container, ctx, config.route);
  container.querySelector('[data-action="search"]').addEventListener('click', () => ctx.navigate(routeWithQuery(config.route, ctx.query, { keyword: container.querySelector('[data-filter="keyword"]').value, page: 1 })));
  container.querySelector('[data-action="new"]')?.addEventListener('click', () => openCrudForm(config, null, ctx));
  container.querySelectorAll('[data-action="edit"]').forEach(btn => {
    const item = data.items.find(i => String(i.id) === btn.dataset.id);
    btn.addEventListener('click', () => openCrudForm(config, item, ctx));
  });
  container.querySelectorAll('[data-action="delete"]').forEach(btn => btn.addEventListener('click', () => confirmModal({
    title: '删除确认',
    message: '删除后无法恢复，请确认该操作符合业务要求。',
    confirmText: '删除',
    danger: true,
    onConfirm: async () => { await api.delete(`${config.endpoint}/${btn.dataset.id}`); toast('success', '删除成功'); ctx.refresh(); },
  })));
  container.querySelectorAll('[data-action="view-text"]').forEach(btn => btn.addEventListener('click', () => openModal({
    title: '公告内容',
    size: 'small',
    content: `<p style="line-height:1.8">${escapeHtml(btn.dataset.content)}</p>`,
  })));
}

function openCrudForm(config, item, ctx) {
  const isUserSelf = config.route === 'users' && Number(item?.id) === Number(state.user.id);
  openModal({
    title: item ? `编辑${config.title.replace('管理', '')}` : `新增${config.title.replace('管理', '')}`,
    content: `
      <form id="crud-form" class="form-grid" novalidate>
        ${config.fields.map(([name, label, type, required, source, options]) => {
          const key = source || name;
          const val = item?.[key] ?? '';
          const requiredClass = required || (!item && config.route === 'users' && name === 'password') ? 'required' : '';
          const requiredAttr = required || (!item && config.route === 'users' && name === 'password') ? 'required' : '';
          const disabled = isUserSelf && ['role','status'].includes(name) ? 'disabled' : '';
          if (type === 'textarea') return `<div class="form-row"><label class="${requiredClass}">${label}</label><textarea class="textarea" name="${name}" ${requiredAttr}>${escapeHtml(val)}</textarea></div>`;
          if (type === 'select') return `<div class="form-row"><label class="${requiredClass}">${label}</label><select class="select" name="${name}" ${requiredAttr} ${disabled}>${options.map(([v, t]) => `<option value="${v}" ${String(val || options[0][0]) === v ? 'selected' : ''}>${t}</option>`).join('')}</select></div>`;
          if (type === 'checkbox') return `<label class="check-chip"><input type="checkbox" name="${name}" value="1" ${Number(val) ? 'checked' : ''}>${label}</label>`;
          return `<div class="form-row"><label class="${requiredClass}">${label}</label><input class="input" name="${name}" type="${type}" value="${escapeHtml(val)}" ${requiredAttr} ${disabled} ${type === 'tel' ? 'pattern="^1[3-9]\\d{9}$"' : ''}></div>`;
        }).join('')}
      </form>
    `,
    footer: `<button class="btn btn-secondary" data-close-modal>取消</button><button class="btn btn-primary" data-save>${icon('check')}保存</button>`,
    onMount(root) {
      root.querySelector('[data-save]').addEventListener('click', async () => {
        const form = root.querySelector('#crud-form');
        if (!validateForm(form)) return;
        const fd = new FormData(form);
        const body = Object.fromEntries(fd.entries());
        if (isUserSelf) {
          body.role = item.role;
          body.status = item.status;
        }
        if (config.route === 'users' && item && !body.password) delete body.password;
        const path = item ? `${config.endpoint}/${item.id}` : config.endpoint;
        const ok = item ? await api.put(path, body).catch(() => null) : await api.post(path, body).catch(() => null);
        if (!ok) return;
        toast('success', '保存成功');
        closeModal();
        ctx.refresh();
      });
    },
  });
}

export async function renderProfile(container, ctx) {
  ctx.setTitle('个人中心', '维护个人资料与密码');
  const data = await api.get('/profile').catch(() => null);
  if (!data) return;
  const u = data.user;
  container.innerHTML = `
    ${pageHead('个人中心', '资料修改后会同步更新到右上角账号信息。')}
    <section class="profile-layout">
      <aside class="panel">
        <div class="avatar" style="width:76px;height:76px;background:${escapeHtml(u.avatar_color)}">${escapeHtml(u.display_name.slice(0,1))}</div>
        <h3>${escapeHtml(u.display_name)}</h3>
        <div class="inline-meta">${roleBadge(u.role)}${statusBadge(u.status)}</div>
        <p class="muted" style="line-height:1.7">账号：${escapeHtml(u.username)}<br>创建时间：${formatDate(u.created_at)}</p>
      </aside>
      <div class="panel">
        <div class="panel-head"><h3>个人资料</h3></div>
        <form id="profile-form" class="form-grid profile-form" novalidate>
          <div class="two-col">
            <div class="form-row"><label class="required">昵称</label><input class="input" name="displayName" required value="${escapeHtml(u.display_name)}"></div>
            <div class="form-row"><label>头像颜色</label><input class="input" name="avatarColor" type="color" value="${escapeHtml(u.avatar_color)}"></div>
          </div>
          <div class="two-col">
            <div class="form-row"><label>邮箱</label><input class="input" name="email" type="email" value="${escapeHtml(u.email || '')}" placeholder="可留空"></div>
            <div class="form-row"><label>手机号</label><input class="input" name="phone" pattern="^1[3-9]\\d{9}$" value="${escapeHtml(u.phone || '')}" placeholder="可留空"></div>
          </div>
          <button class="btn btn-primary" type="submit">${icon('check')}保存资料</button>
        </form>
        <div class="panel-head" style="margin-top:24px"><h3>修改密码</h3></div>
        <form id="password-form" class="form-grid profile-form" novalidate>
          <div class="two-col">
            <div class="form-row"><label class="required">当前密码</label><input class="input" name="currentPassword" type="password" required minlength="6"></div>
            <div class="form-row"><label class="required">新密码</label><input class="input" name="newPassword" type="password" required minlength="6"></div>
          </div>
          <button class="btn btn-secondary" type="submit">${icon('edit')}更新密码</button>
        </form>
      </div>
    </section>
  `;
  container.querySelector('#profile-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!validateForm(event.currentTarget)) return;
    const body = Object.fromEntries(new FormData(event.currentTarget).entries());
    const result = await api.put('/profile', body).catch(() => null);
    if (!result) return;
    state.user = result.user;
    toast('success', '资料已更新');
    ctx.refreshShell();
  });
  container.querySelector('#password-form').addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!validateForm(event.currentTarget)) return;
    const body = Object.fromEntries(new FormData(event.currentTarget).entries());
    await api.post('/profile/password', body).then(() => {
      toast('success', '密码已更新');
      event.currentTarget.reset();
    }).catch(() => null);
  });
}

function bindPager(container, ctx, route) {
  container.querySelectorAll('[data-page]').forEach(btn => btn.addEventListener('click', () => ctx.navigate(routeWithQuery(route, ctx.query, { page: btn.dataset.page }))));
  container.querySelector('[data-page-size]')?.addEventListener('change', event => ctx.navigate(routeWithQuery(route, ctx.query, { pageSize: event.target.value, page: 1 })));
}
