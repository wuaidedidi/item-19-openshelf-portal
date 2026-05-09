export const state = {
  user: null,
  routeTitle: '工作台',
  sidebarOpen: false,
};

export const roles = {
  admin: '系统管理员',
  editor: '资源编辑',
  reviewer: '审核员',
  visitor: '普通访客',
};

export const reviewStatus = {
  draft: '草稿',
  pending: '待审核',
  approved: '已通过',
  rejected: '已驳回',
};

export const accountStatus = {
  enabled: '启用',
  disabled: '停用',
};

