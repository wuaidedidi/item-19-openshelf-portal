# OpenShelf 开源模板与数字资源分发门户

让设计师、开发者和运营人员在一个门户内完成资源提交、审核、检索、下载、收藏与数据复盘。

## 🛠 技术栈
- Frontend: HTML + CSS + JavaScript + Nginx
- Backend: PHP 8.3 + PDO
- Database: MySQL 8.0
- Infra: 单 Dockerfile + MariaDB + PHP Built-in Server

## 🚀 启动指南 (How to Run)
1. 确保 Docker Desktop 已启动。
2. 在 `environment/` 目录执行：`docker build -t item19-openshelf .`
3. 启动容器：`docker run --name item19-openshelf -p 8019:8019 item19-openshelf`
4. 浏览器访问 `http://localhost:8019`，用测试账号登录。

## 🔗 服务地址 (Services)
- Portal: http://localhost:8019
- Backend API Docs: http://localhost:8019/docs
- Backend Health: http://localhost:8019/api/health

## 🧪 测试账号
- Admin: admin / 123456
- Resource Editor: editor / 123456
- Reviewer: reviewer / 123456
- Visitor: visitor / 123456

## 📷 功能介绍
- 资源分类管理：管理员和资源编辑可维护分类、排序和启用状态。
- 资源详情管理：资源编辑可上传文件、填写摘要、标签和说明，提交审核后进入待办队列。
- 审核流：审核员或管理员可通过、驳回资源，并留下审核记录。
- 下载记录：访客下载资源时后端真实写入 `download_logs`，同时更新资源下载数。
- 收藏与点赞：用户可收藏、点赞审核通过的资源，数据会同步回资源卡片和排行。
- 热门排行：根据下载、收藏、点赞、访问统计形成热门资源列表。
- 文章公告管理：资源编辑和管理员可发布资源合集公告，引导用户查看最新资源。
- 数据统计：工作台展示今日下载量、热门资源数、收藏数、新增资源数、审核待办数和 7 天趋势。

## 🔌 接口说明
所有 JSON 接口统一返回：

```json
{ "code": 200, "message": "操作成功", "data": {} }
```

主要接口：

| 方法 | 路径 | 说明 |
| --- | --- | --- |
| POST | `/api/auth/login` | 登录 |
| POST | `/api/auth/register` | 注册普通访客 |
| GET | `/api/auth/me` | 当前登录用户 |
| GET | `/api/dashboard/summary` | 数据看板 |
| GET / POST | `/api/resources` | 资源列表 / 上传资源 |
| GET / PUT / DELETE | `/api/resources/{id}` | 资源详情 / 编辑 / 删除 |
| POST | `/api/resources/{id}/submit` | 提交审核 |
| GET | `/api/resources/{id}/download` | 下载资源并记录日志 |
| POST | `/api/resources/{id}/favorite` | 收藏切换 |
| POST | `/api/resources/{id}/like` | 点赞切换 |
| GET / POST | `/api/categories` | 分类列表 / 新增 |
| GET / POST | `/api/tags` | 标签列表 / 新增 |
| GET / POST | `/api/announcements` | 公告列表 / 新增 |
| GET | `/api/reviews/pending` | 审核待办 |
| POST | `/api/reviews/{id}/approve` | 审核通过 |
| POST | `/api/reviews/{id}/reject` | 审核驳回 |
| GET | `/api/download-logs` | 下载记录 |
| GET / POST | `/api/users` | 用户列表 / 新增用户 |
| GET / PUT | `/api/profile` | 个人资料查看 / 修改 |

## 💾 初始化数据说明
- `init.sql` 会在 MySQL 首次初始化时创建 `resource_portal` 数据库。
- 字符集统一使用 `utf8mb4`，接口和页面均使用 UTF-8，中文演示数据不会乱码。
- 初始化表包含：`users`、`resources`、`resource_categories`、`download_logs`、`favorites`、`tags`、`announcements`、`review_logs`、`visit_stats`、`resource_likes`、`resource_tag_map`。
- 演示数据包含 4 个角色账号、5 个分类、8 个标签、8 个资源、公告、审核记录、收藏、点赞、下载与访问统计。
- 应用启动时会自动检查 `admin` 账号：若不存在则创建，若密码、角色或状态不正确会修正为 `admin / 123456`。

## 🏗️ 系统架构
```mermaid
flowchart LR
  User[用户浏览器] --> Nginx[Frontend Nginx :3019]
  Nginx --> Static[HTML/CSS/JS 单页应用]
  Nginx --> API[PHP API :8019]
  API --> PDO[PDO 数据访问层]
  PDO --> MySQL[(MySQL 8 :1906)]
  API --> Uploads[(uploads Docker Volume)]
  MySQL --> Dashboard[统计看板与热门排行]
```

核心模块职责：
- 前端应用：登录、资源卡片、筛选搜索、详情页、后台表格、弹窗表单、Toast 反馈。
- PHP API：统一响应、会话鉴权、角色权限、输入校验、业务异常与日志。
- PDO 仓库层：封装资源、分类、标签、公告、审核、下载、收藏和统计 SQL。
- MySQL：持久化业务数据，Docker Volume 保证重启后数据不丢。

## 💾 数据设计
```mermaid
erDiagram
  users ||--o{ resources : author
  users ||--o{ review_logs : reviewer
  users ||--o{ download_logs : downloads
  users ||--o{ favorites : favorites
  users ||--o{ announcements : creates
  resource_categories ||--o{ resources : classifies
  resources ||--o{ download_logs : records
  resources ||--o{ favorites : receives
  resources ||--o{ review_logs : reviewed_by
  resources ||--o{ visit_stats : visits
  resources ||--o{ resource_tag_map : tagged
  tags ||--o{ resource_tag_map : maps
```

关键数据库配置：
- Type: MySQL 8.0
- Container Host: `mysql`
- Host Port: `1906`
- Database: `resource_portal`
- Charset: `utf8mb4`

## 🧭 核心实现路径
1. 数据模型初始化 -> 2. PHP PDO 仓库封装 -> 3. 会话登录与 RBAC 权限 -> 4. 资源提交审核下载闭环 -> 5. 前端后台工作台与交互打磨。

## 📁 项目结构
```text
.
├── README.md                  # 项目交付说明
├── init.sql                    # 表结构和演示数据
├── backend/
│   ├── public/                 # API 入口和路由分发
│   ├── scripts/                # 数据库等待与启动自检
│   ├── src/
│   │   ├── Controllers/        # 认证、资源、管理、统计控制器
│   │   ├── Repositories/       # PDO 数据访问层
│   │   └── Support/            # 响应、校验、日志、鉴权等支撑代码
│   └── storage/demo/           # 演示下载文件
└── frontend/
    ├── index.html              # 单页应用入口
    ├── css/                    # 响应式视觉样式
    └── js/                     # API、状态、页面与 UI 组件
```

## 🔧 Professional Engineering Practices
| 维度 | 已实现内容 |
| --- | --- |
| 日志系统 | PHP 后端使用结构化 JSON 日志输出到 stderr，可直接查看容器日志 |
| 错误处理 | 后端统一 `{code,message,data}`，前端 Toast 2 秒去重，业务错误只提示一次 |
| 数据校验 | 登录、注册、资源、公告、用户、手机号、邮箱、审核意见均有前后端校验 |
| 接口设计 | REST 风格资源接口，下载、收藏、点赞、审核动作独立建模 |
| 权限控制 | 管理员、资源编辑、审核员、访客按业务显示不同菜单与功能 |
| 持久化 | MySQL 数据与上传资源在容器内初始化后保持可复现 |
| 中文编码 | MySQL、SQL 初始化、接口响应、页面统一 UTF-8 / utf8mb4 |
| 响应式 | 登录页、工作台、资源卡片、表格和弹窗适配桌面与移动端 |
