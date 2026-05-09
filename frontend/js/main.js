import { api } from './api.js';
import { state, roles } from './state.js';
import { icon, toast } from './ui.js';
import {
  renderAnnouncements,
  renderCategories,
  renderDashboard,
  renderDownloads,
  renderFavorites,
  renderLoginPage,
  renderProfile,
  renderResourceDetail,
  renderResources,
  renderReviews,
  renderTags,
  renderUsers,
} from './pages.js';

const app = document.getElementById('app');

const navItems = [
  { path: 'dashboard', label: '工作台', icon: 'dashboard', roles: ['admin', 'editor', 'reviewer', 'visitor'] },
  { path: 'resources', label: '资源中心', icon: 'resource', roles: ['admin', 'editor', 'reviewer', 'visitor'] },
  { path: 'reviews', label: '审核中心', icon: 'review', roles: ['admin', 'reviewer'] },
  { path: 'downloads', label: '下载记录', icon: 'download', roles: ['admin', 'editor', 'reviewer', 'visitor'] },
  { path: 'favorites', label: '我的收藏', icon: 'heart', roles: ['admin', 'editor', 'reviewer', 'visitor'] },
  { path: 'categories', label: '分类管理', icon: 'folder', roles: ['admin', 'editor'] },
  { path: 'tags', label: '标签管理', icon: 'tag', roles: ['admin', 'editor'] },
  { path: 'announcements', label: '公告管理', icon: 'bell', roles: ['admin', 'editor', 'reviewer', 'visitor'] },
  { path: 'users', label: '用户管理', icon: 'users', roles: ['admin'] },
  { path: 'profile', label: '个人中心', icon: 'profile', roles: ['admin', 'editor', 'reviewer', 'visitor'] },
];

function parseRoute() {
  const raw = (location.hash || '#/dashboard').replace(/^#\/?/, '');
  const [pathPart, queryPart = ''] = raw.split('?');
  const segments = pathPart.split('/').filter(Boolean);
  return {
    fullPath: pathPart || 'dashboard',
    base: segments[0] || 'dashboard',
    id: segments[1],
    query: new URLSearchParams(queryPart),
  };
}

function canAccess(base) {
  const nav = navItems.find(item => item.path === base);
  if (!nav) return base === 'resources';
  return nav.roles.includes(state.user?.role);
}

function navigate(hash) {
  if (location.hash === hash) {
    renderRoute();
    return;
  }
  location.hash = hash;
}

function shell(route) {
  const allowed = navItems.filter(item => item.roles.includes(state.user.role));
  const activeBase = route.base;
  const initial = state.user.display_name?.slice(0, 1) || state.user.username?.slice(0, 1) || 'U';
  return `
    <div class="app-shell">
      <aside class="sidebar ${state.sidebarOpen ? 'open' : ''}" id="sidebar">
        <div class="side-brand">
          <div class="brand-logo">OS</div>
          <div><strong>OpenShelf</strong><span>资源分发门户</span></div>
        </div>
        <nav class="nav-list">
          ${allowed.map(item => `
            <button class="nav-item ${item.path === activeBase ? 'active' : ''}" data-nav="#/${item.path}">
              ${icon(item.icon)}<span>${item.label}</span>
            </button>
          `).join('')}
        </nav>
      </aside>
      <section class="main-area">
        <header class="topbar">
          <div class="topbar-left">
            <button class="btn btn-secondary btn-icon mobile-menu" id="mobile-menu" title="打开菜单">${icon('menu')}</button>
            <div><h1 id="route-title">工作台</h1><p class="muted" id="route-subtitle">关键指标与资源流转状态</p></div>
          </div>
          <div class="user-chip">
            <div class="avatar" style="background:${state.user.avatar_color || '#0f766e'}">${initial}</div>
            <div><strong>${state.user.display_name}</strong><div class="muted">${roles[state.user.role] || state.user.role}</div></div>
            <button class="btn btn-secondary btn-icon" id="logout-btn" title="退出登录">${icon('logout')}</button>
          </div>
        </header>
        <main class="content" id="content"></main>
      </section>
    </div>
  `;
}

async function renderRoute() {
  const route = parseRoute();
  if (!state.user) {
    await renderLoginPage(app, context(route));
    return;
  }
  if (route.base === 'login') {
    navigate('#/dashboard');
    return;
  }
  if (!canAccess(route.base)) {
    toast('error', '暂无权限访问该功能');
    navigate('#/dashboard');
    return;
  }

  app.className = '';
  app.innerHTML = shell(route);
  bindShellActions();
  const content = app.querySelector('#content');
  const ctx = context(route);

  if (route.base === 'dashboard') await renderDashboard(content, ctx);
  else if (route.base === 'resources' && route.id) await renderResourceDetail(content, ctx, route.id);
  else if (route.base === 'resources') await renderResources(content, ctx);
  else if (route.base === 'reviews') await renderReviews(content, ctx);
  else if (route.base === 'downloads') await renderDownloads(content, ctx);
  else if (route.base === 'favorites') await renderFavorites(content, ctx);
  else if (route.base === 'categories') await renderCategories(content, ctx);
  else if (route.base === 'tags') await renderTags(content, ctx);
  else if (route.base === 'announcements') await renderAnnouncements(content, ctx);
  else if (route.base === 'users') await renderUsers(content, ctx);
  else if (route.base === 'profile') await renderProfile(content, ctx);
  else navigate('#/dashboard');
}

function context(route) {
  return {
    query: route.query,
    navigate,
    refresh: renderRoute,
    refreshShell: async () => {
      await loadCurrentUser(false);
      renderRoute();
    },
    setTitle: (title, subtitle = '') => {
      state.routeTitle = title;
      const titleEl = document.getElementById('route-title');
      const subEl = document.getElementById('route-subtitle');
      if (titleEl) titleEl.textContent = title;
      if (subEl) subEl.textContent = subtitle;
    },
  };
}

function bindShellActions() {
  app.querySelectorAll('[data-nav]').forEach(btn => btn.addEventListener('click', () => {
    state.sidebarOpen = false;
    navigate(btn.dataset.nav);
  }));
  app.querySelectorAll('[data-go]').forEach(btn => btn.addEventListener('click', () => navigate(btn.dataset.go)));
  app.querySelector('#mobile-menu')?.addEventListener('click', () => {
    state.sidebarOpen = !state.sidebarOpen;
    app.querySelector('#sidebar')?.classList.toggle('open', state.sidebarOpen);
  });
  app.querySelector('#logout-btn')?.addEventListener('click', async () => {
    await api.post('/auth/logout', {}).catch(() => null);
    state.user = null;
    toast('success', '已退出登录');
    navigate('#/login');
  });
}

async function loadCurrentUser(silent = true) {
  const data = await api.get('/auth/me', { silent }).catch(() => null);
  state.user = data?.user || null;
}

window.addEventListener('hashchange', renderRoute);
window.addEventListener('auth:expired', () => {
  state.user = null;
  navigate('#/login');
});

(async function boot() {
  await loadCurrentUser(true);
  if (!location.hash) {
    location.hash = state.user ? '#/dashboard' : '#/login';
  }
  await renderRoute();
})();

