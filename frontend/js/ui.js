import { accountStatus, reviewStatus, roles } from './state.js';

const recentMessages = new Set();

export function icon(name) {
  const icons = {
    dashboard: '<path d="M3 13h8V3H3v10Zm0 8h8v-6H3v6Zm10 0h8V11h-8v10Zm0-18v6h8V3h-8Z"/>',
    resource: '<path d="M4 4h16v4H4z"/><path d="M4 10h16v10H4z"/><path d="M8 14h8"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    download: '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/>',
    heart: '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 1 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/>',
    like: '<path d="M7 10v11H4V10h3Zm4-7-2 7h9a2 2 0 0 1 2 2l-1 7a2 2 0 0 1-2 2H7V10l4-7Z"/>',
    edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4 11.5-11.5Z"/>',
    trash: '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M7 6l1 15h8l1-15"/>',
    check: '<path d="m4 12 5 5L20 6"/>',
    x: '<path d="M18 6 6 18M6 6l12 12"/>',
    folder: '<path d="M3 6h7l2 2h9v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
    tag: '<path d="M20 10 13 3H4v9l7 7a2 2 0 0 0 3 0l6-6a2 2 0 0 0 0-3Z"/><circle cx="8" cy="8" r="1.5"/>',
    bell: '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
    users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.8"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
    profile: '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    logout: '<path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M21 3v18"/>',
    menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
    eye: '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
    review: '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="m3 6 .5.5L5 5"/><path d="m3 12 .5.5L5 11"/><path d="m3 18 .5.5L5 17"/>',
  };
  return `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${icons[name] || icons.resource}</svg>`;
}

export function toast(type, message) {
  if (!message || recentMessages.has(message)) return;
  recentMessages.add(message);
  setTimeout(() => recentMessages.delete(message), 2000);
  const root = document.getElementById('toast-root');
  const el = document.createElement('div');
  el.className = `toast ${type}`;
  el.innerHTML = `${icon(type === 'success' ? 'check' : 'x')}<span>${escapeHtml(message)}</span>`;
  root.appendChild(el);
  setTimeout(() => el.remove(), 3200);
}

export function escapeHtml(value) {
  return String(value ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;')
    .replaceAll("'", '&#039;');
}

export function formatDate(value) {
  if (!value) return '-';
  const date = new Date(String(value).replace(' ', 'T'));
  if (Number.isNaN(date.getTime())) return value;
  return date.toLocaleString('zh-CN', { hour12: false });
}

export function fileSize(bytes) {
  const n = Number(bytes || 0);
  if (n < 1024) return `${n} B`;
  if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} KB`;
  return `${(n / 1024 / 1024).toFixed(1)} MB`;
}

export function badge(text, color = 'slate') {
  return `<span class="badge badge-${color}">${escapeHtml(text)}</span>`;
}

export function roleBadge(role) {
  const color = { admin: 'green', editor: 'blue', reviewer: 'amber', visitor: 'slate' }[role] || 'slate';
  return badge(roles[role] || role, color);
}

export function statusBadge(status) {
  const color = { enabled: 'green', disabled: 'rose' }[status] || 'slate';
  return badge(accountStatus[status] || status, color);
}

export function reviewBadge(status) {
  const color = { draft: 'slate', pending: 'amber', approved: 'green', rejected: 'rose' }[status] || 'slate';
  return badge(reviewStatus[status] || status, color);
}

export function tagsHtml(tags = []) {
  if (!tags.length) return '<span class="muted">暂无标签</span>';
  return tags.map(tag => `
    <span class="tag"><i class="tag-dot" style="background:${escapeHtml(tag.color || '#0f766e')}"></i>${escapeHtml(tag.name)}</span>
  `).join('');
}

export function resourceCard(resource) {
  return `
    <article class="resource-card" data-resource-id="${resource.id}">
      <div class="card-cover cover-${escapeHtml(resource.cover_style || 'teal')}">
        <span>${escapeHtml(resource.category_name || '资源')}</span>
        <strong>${escapeHtml(String(resource.title || 'R').slice(0, 1).toUpperCase())}</strong>
      </div>
      <div class="resource-body">
        <div class="inline-meta">${reviewBadge(resource.review_status)}<span class="tag">${escapeHtml(resource.category_name || '-')}</span></div>
        <h3>${escapeHtml(resource.title)}</h3>
        <p>${escapeHtml(resource.summary)}</p>
        <div class="tag-row">${tagsHtml(resource.tags || [])}</div>
        <div class="card-actions">
          <button class="btn btn-secondary" data-action="view-resource" data-id="${resource.id}">${icon('eye')}详情</button>
          <span class="inline-meta muted">
            ${icon('download')}${Number(resource.download_count || 0)}
            ${icon('heart')}${Number(resource.favorite_count || 0)}
          </span>
        </div>
      </div>
    </article>
  `;
}

export function pageHead(title, subtitle, actions = '') {
  return `
    <div class="page-head">
      <div class="page-title"><h2>${escapeHtml(title)}</h2><p>${escapeHtml(subtitle)}</p></div>
      <div>${actions}</div>
    </div>
  `;
}

export function pagination(p) {
  if (!p) return '';
  const totalPages = Math.max(1, Math.ceil(Number(p.total || 0) / Number(p.pageSize || 10)));
  const page = Number(p.page || 1);
  const pages = [];
  for (let i = 1; i <= totalPages; i++) {
    if (i <= 5 || i === totalPages || Math.abs(i - page) <= 1) {
      pages.push(i);
    } else if (pages[pages.length - 1] !== '...') {
      pages.push('...');
    }
  }
  return `
    <div class="pagination" data-pagination>
      <span>共 ${Number(p.total || 0)} 条</span>
      <label class="page-size">
        <select class="select" data-page-size>
          ${[10, 12, 20, 30, 50].map(size => `<option value="${size}" ${Number(p.pageSize) === size ? 'selected' : ''}>${size} 条/页</option>`).join('')}
        </select>
      </label>
      <button class="page-btn" data-page="${Math.max(1, page - 1)}" ${page <= 1 ? 'disabled' : ''}>&lt;</button>
      ${pages.map(item => item === '...'
        ? '<span class="muted">...</span>'
        : `<button class="page-btn ${item === page ? 'active' : ''}" data-page="${item}">${item}</button>`).join('')}
      <button class="page-btn" data-page="${Math.min(totalPages, page + 1)}" ${page >= totalPages ? 'disabled' : ''}>&gt;</button>
    </div>
  `;
}

export function table(headers, rows, emptyText = '暂无数据') {
  if (!rows.length) {
    return `<div class="empty-state"><div><strong>${escapeHtml(emptyText)}</strong><span>调整筛选条件或新增内容后会显示在这里。</span></div></div>`;
  }
  return `
    <div class="table-scroll">
      <table>
        <thead><tr>${headers.map(h => `<th>${escapeHtml(h)}</th>`).join('')}</tr></thead>
        <tbody>${rows.join('')}</tbody>
      </table>
    </div>
  `;
}

export function openModal({ title, content, footer = '', size = '', onMount }) {
  const root = document.getElementById('modal-root');
  root.innerHTML = `
    <div class="modal-backdrop" data-modal-backdrop>
      <section class="modal ${size}" role="dialog" aria-modal="true">
        <div class="modal-head">
          <strong>${escapeHtml(title)}</strong>
          <button class="btn btn-ghost btn-icon" data-close-modal title="关闭">${icon('x')}</button>
        </div>
        <div class="modal-body">${content}</div>
        ${footer ? `<div class="modal-foot">${footer}</div>` : ''}
      </section>
    </div>
  `;
  root.querySelectorAll('[data-close-modal]').forEach(btn => btn.addEventListener('click', closeModal));
  root.querySelector('[data-modal-backdrop]').addEventListener('click', (event) => {
    if (event.target.matches('[data-modal-backdrop]')) closeModal();
  });
  onMount?.(root);
}

export function closeModal() {
  document.getElementById('modal-root').innerHTML = '';
}

export function confirmModal({ title = '确认操作', message, confirmText = '确认', danger = false, onConfirm }) {
  openModal({
    title,
    size: 'small',
    content: `<p class="muted" style="line-height:1.8;margin:0">${escapeHtml(message)}</p>`,
    footer: `
      <button class="btn btn-secondary" data-close-modal>取消</button>
      <button class="btn ${danger ? 'btn-danger' : 'btn-primary'}" data-confirm>${escapeHtml(confirmText)}</button>
    `,
    onMount(root) {
      root.querySelector('[data-confirm]').addEventListener('click', async () => {
        await onConfirm?.();
        closeModal();
      });
    },
  });
}

export function formValue(form, name) {
  return new FormData(form).get(name);
}

export function validateForm(form) {
  const fields = Array.from(form.querySelectorAll('input, select, textarea'));
  for (const field of fields) {
    if (field.disabled) continue;
    const label = field.closest('.form-row')?.querySelector('label')?.textContent?.replace('*', '').trim() || field.name || '该字段';
    const value = String(field.value || '').trim();
    if (field.required && value === '') {
      toast('error', `${label}不能为空`);
      field.focus();
      return false;
    }
    if (field.minLength > 0 && value && value.length < field.minLength) {
      toast('error', `${label}至少需要 ${field.minLength} 个字符`);
      field.focus();
      return false;
    }
    if (field.type === 'email' && value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
      toast('error', '请输入正确的邮箱格式');
      field.focus();
      return false;
    }
    if (field.name === 'phone' && value && !/^1[3-9]\d{9}$/.test(value)) {
      toast('error', '请输入正确的手机号');
      field.focus();
      return false;
    }
  }
  return true;
}
