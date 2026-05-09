import { toast } from './ui.js';

function statusMessage(status) {
  if (status === 401) return '登录已过期，请重新登录';
  if (status === 403) return '暂无权限访问该功能';
  if (status === 404) return '请求的内容不存在';
  if (status >= 500) return '服务器错误，请稍后重试';
  return '请求失败，请稍后重试';
}

async function parseResponse(response) {
  const type = response.headers.get('content-type') || '';
  if (type.includes('application/json')) {
    return response.json();
  }
  return { code: response.ok ? 200 : response.status, message: await response.text(), data: null };
}

export async function request(path, options = {}) {
  const { method = 'GET', body, formData = false, silent = false } = options;
  const fetchOptions = {
    method,
    credentials: 'same-origin',
    headers: {},
  };

  if (body !== undefined) {
    if (formData) {
      fetchOptions.body = body;
    } else {
      fetchOptions.headers['Content-Type'] = 'application/json';
      fetchOptions.body = JSON.stringify(body);
    }
  }

  try {
    const response = await fetch(`/api${path}`, fetchOptions);
    const payload = await parseResponse(response);
    const isBusinessError = payload && payload.code !== 200;

    if (!response.ok || isBusinessError) {
      const message = payload?.message || statusMessage(response.status);
      if (!silent) toast('error', message);
      if ((payload?.code === 401 || response.status === 401) && !silent) {
        window.dispatchEvent(new CustomEvent('auth:expired'));
      }
      const error = new Error(message);
      error._isBusinessError = true;
      error.status = response.status;
      throw error;
    }

    return payload.data;
  } catch (error) {
    if (error._isBusinessError) throw error;
    if (!silent) toast('error', '网络错误，请检查网络连接');
    throw error;
  }
}

export const api = {
  get: (path, opts) => request(path, { ...opts, method: 'GET' }),
  post: (path, body, opts) => request(path, { ...opts, method: 'POST', body }),
  put: (path, body, opts) => request(path, { ...opts, method: 'PUT', body }),
  delete: (path, opts) => request(path, { ...opts, method: 'DELETE' }),
  upload: (path, formData, opts = {}) => request(path, { ...opts, method: opts.method || 'POST', body: formData, formData: true }),
};

export async function downloadResource(id) {
  try {
    const response = await fetch(`/api/resources/${id}/download`, { credentials: 'same-origin' });
    const type = response.headers.get('content-type') || '';
    if (!response.ok || type.includes('application/json')) {
      const payload = await parseResponse(response);
      const message = payload?.message || statusMessage(response.status);
      toast('error', message);
      const error = new Error(message);
      error._isBusinessError = true;
      throw error;
    }
    const blob = await response.blob();
    const disposition = response.headers.get('content-disposition') || '';
    const match = disposition.match(/filename\*?=(?:UTF-8''|")?([^";]+)/i);
    const filename = match ? decodeURIComponent(match[1].replaceAll('"', '')) : `resource-${id}`;
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    URL.revokeObjectURL(link.href);
    link.remove();
    toast('success', '下载已开始，记录已同步更新');
  } catch (error) {
    if (!error._isBusinessError) toast('error', '下载失败，请稍后重试');
    throw error;
  }
}

