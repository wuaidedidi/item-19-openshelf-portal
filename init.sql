SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS resource_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE resource_portal;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  role ENUM('admin','editor','reviewer','visitor') NOT NULL DEFAULT 'visitor',
  status ENUM('enabled','disabled') NOT NULL DEFAULT 'enabled',
  email VARCHAR(120) DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  avatar_color VARCHAR(20) NOT NULL DEFAULT '#0f766e',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resource_categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  slug VARCHAR(120) NOT NULL UNIQUE,
  description VARCHAR(255) DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  status ENUM('enabled','disabled') NOT NULL DEFAULT 'enabled',
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_categories_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tags (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  slug VARCHAR(120) NOT NULL UNIQUE,
  color VARCHAR(20) NOT NULL DEFAULT '#0f766e',
  usage_count INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('enabled','disabled') NOT NULL DEFAULT 'enabled',
  created_by BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_tags_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resources (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT UNSIGNED NOT NULL,
  author_id BIGINT UNSIGNED NOT NULL,
  reviewer_id BIGINT UNSIGNED DEFAULT NULL,
  title VARCHAR(120) NOT NULL,
  slug VARCHAR(140) NOT NULL UNIQUE,
  summary VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  cover_style VARCHAR(40) NOT NULL DEFAULT 'teal',
  file_name VARCHAR(160) NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  file_size INT UNSIGNED NOT NULL DEFAULT 0,
  file_type VARCHAR(80) DEFAULT NULL,
  review_status ENUM('draft','pending','approved','rejected') NOT NULL DEFAULT 'draft',
  is_featured TINYINT(1) NOT NULL DEFAULT 0,
  sort_order INT NOT NULL DEFAULT 0,
  download_count INT UNSIGNED NOT NULL DEFAULT 0,
  favorite_count INT UNSIGNED NOT NULL DEFAULT 0,
  like_count INT UNSIGNED NOT NULL DEFAULT 0,
  visit_count INT UNSIGNED NOT NULL DEFAULT 0,
  rejection_reason VARCHAR(255) DEFAULT NULL,
  submitted_at DATETIME DEFAULT NULL,
  approved_at DATETIME DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_resources_status (review_status),
  INDEX idx_resources_category (category_id),
  CONSTRAINT fk_resources_category FOREIGN KEY (category_id) REFERENCES resource_categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_resources_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_resources_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resource_tag_map (
  resource_id BIGINT UNSIGNED NOT NULL,
  tag_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (resource_id, tag_id),
  CONSTRAINT fk_map_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
  CONSTRAINT fk_map_tag FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS download_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resource_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  ip_address VARCHAR(64) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  downloaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_download_resource (resource_id),
  INDEX idx_download_user (user_id),
  INDEX idx_download_time (downloaded_at),
  CONSTRAINT fk_download_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE RESTRICT,
  CONSTRAINT fk_download_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS favorites (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resource_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_favorite (resource_id, user_id),
  CONSTRAINT fk_favorite_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE RESTRICT,
  CONSTRAINT fk_favorite_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resource_likes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resource_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_like (resource_id, user_id),
  CONSTRAINT fk_like_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE RESTRICT,
  CONSTRAINT fk_like_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  summary VARCHAR(180) NOT NULL,
  content TEXT NOT NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  created_by BIGINT UNSIGNED DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_announcement_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS review_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resource_id BIGINT UNSIGNED NOT NULL,
  reviewer_id BIGINT UNSIGNED NOT NULL,
  action ENUM('approved','rejected') NOT NULL,
  comment VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_review_resource (resource_id),
  CONSTRAINT fk_review_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE RESTRICT,
  CONSTRAINT fk_review_reviewer FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS visit_stats (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  resource_id BIGINT UNSIGNED NOT NULL,
  stat_date DATE NOT NULL,
  visit_count INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uk_visit_resource_date (resource_id, stat_date),
  CONSTRAINT fk_visit_resource FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (id, username, password_hash, display_name, role, status, email, phone, avatar_color) VALUES
(1, 'admin', 'pbkdf2_sha256$120000$portal-admin-salt$y0RUgkrm17MksqV6ASYZ750L5fIfJlIdK+DlDR4TU3s=', '系统管理员', 'admin', 'enabled', 'admin@example.com', NULL, '#0f766e'),
(2, 'editor', 'pbkdf2_sha256$120000$portal-editor-salt$pzjGW6Xu46QaalborBdzI2n5AetkWAFqGUcKKp4sl4A=', '资源编辑林澈', 'editor', 'enabled', 'editor@example.com', '13800138001', '#2563eb'),
(3, 'reviewer', 'pbkdf2_sha256$120000$portal-reviewer-salt$t8RHrJmePxZGMVoTKoiCPqErlpfQRkBda9fjW38Q2i0=', '审核员周宁', 'reviewer', 'enabled', 'reviewer@example.com', '13800138002', '#f59e0b'),
(4, 'visitor', 'pbkdf2_sha256$120000$portal-visitor-salt$FK3e3AFBBOV+fXRPxMdHJBqU5XVPINWtnpbvdjSe3iI=', '普通访客苏杭', 'visitor', 'enabled', 'visitor@example.com', '', '#e11d48');

INSERT INTO resource_categories (id, name, slug, description, sort_order, status, created_by) VALUES
(1, '设计模板', 'design-templates', '品牌视觉、活动海报与设计规范类资源', 10, 'enabled', 1),
(2, '前端组件', 'frontend-components', '可复用的 HTML/CSS/JS 组件模板', 20, 'enabled', 1),
(3, '运营物料', 'operation-assets', '社媒投放、活动策划与增长运营素材', 30, 'enabled', 2),
(4, '图标素材', 'icon-assets', '图标集合、矢量素材与视觉元素', 40, 'enabled', 2),
(5, '页面模板', 'page-templates', '落地页、专题页、官网栏目页面模板', 50, 'enabled', 1);

INSERT INTO tags (id, name, slug, color, status, created_by) VALUES
(1, '商用友好', 'commercial-ready', '#0f766e', 'enabled', 1),
(2, '响应式', 'responsive', '#2563eb', 'enabled', 1),
(3, '运营增长', 'growth', '#f59e0b', 'enabled', 2),
(4, '高转化', 'conversion', '#e11d48', 'enabled', 2),
(5, '组件化', 'componentized', '#475569', 'enabled', 1),
(6, '轻量', 'lightweight', '#16a34a', 'enabled', 1),
(7, '视觉规范', 'brand-system', '#0891b2', 'enabled', 1),
(8, '待二次编辑', 'editable', '#7c3aed', 'enabled', 2);

INSERT INTO resources
(id, category_id, author_id, reviewer_id, title, slug, summary, description, cover_style, file_name, file_path, file_size, file_type, review_status, is_featured, submitted_at, approved_at, published_at, rejection_reason)
VALUES
(1, 1, 2, 3, '企业品牌视觉模板包', 'brand-kit-2026', '适合新品牌上线的视觉规范与传播物料集合。', '包含品牌色、字体层级、社媒封面、活动主视觉与组件说明，适合设计团队快速完成品牌启动。', 'teal', 'brand-kit.md', '/app/storage/demo/brand-kit.md', 2600, 'text/markdown', 'approved', 1, DATE_SUB(NOW(), INTERVAL 12 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY), DATE_SUB(NOW(), INTERVAL 11 DAY), NULL),
(2, 2, 2, 3, '数据看板组件模板', 'dashboard-components', '后台首页、排行、趋势与待办组件结构。', '围绕资源分发业务设计的指标卡、排行列表、趋势图、审核待办组件，适合作为后台工作台骨架。', 'blue', 'dashboard-components.md', '/app/storage/demo/dashboard-components.md', 3100, 'text/markdown', 'approved', 1, DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY), DATE_SUB(NOW(), INTERVAL 8 DAY), NULL),
(3, 5, 2, 3, '运营活动页 HTML 模板', 'landing-page-template', '轻量活动页模板，适合资源合集发布与专题推广。', '包含首屏文案、资源合集区、行动按钮和基础语义结构，可以直接二次编辑。', 'amber', 'landing-page.html', '/app/storage/demo/landing-page.html', 1800, 'text/html', 'approved', 0, DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), NULL),
(4, 3, 2, 3, '社媒运营物料包', 'social-campaign-pack', '提供活动节奏、文案框架和素材命名规范。', '适合运营人员快速规划资源上新、节日活动或下载转化活动。', 'rose', 'social-campaign.md', '/app/storage/demo/social-campaign.md', 2100, 'text/markdown', 'approved', 0, DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY), NULL),
(5, 4, 2, 3, '几何图标素材示例', 'geometric-icon-set', '简洁几何图标集合，可用于资源卡片与运营页面。', '包含圆形、矩形、三角形等基础图形，可作为图标素材集合的演示资源。', 'green', 'icon-set.svg', '/app/storage/demo/icon-set.svg', 1200, 'image/svg+xml', 'approved', 0, DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY), NULL),
(6, 2, 2, 3, '移动端筛选栏模板', 'mobile-filter-bar', '为移动端资源列表准备的筛选与排序交互说明。', '适用于移动端资源目录、分类筛选、搜索和结果重排流程。', 'slate', 'dashboard-components.md', '/app/storage/demo/dashboard-components.md', 3100, 'text/markdown', 'approved', 0, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), NULL),
(7, 5, 2, NULL, '资源合集专题页草案', 'collection-page-draft', '正在等待审核的专题页草案，包含合集分区与推荐位。', '资源编辑提交的合集专题页，审核通过后会展示给访客下载。', 'teal', 'landing-page.html', '/app/storage/demo/landing-page.html', 1800, 'text/html', 'pending', 0, NOW(), NULL, NULL, NULL),
(8, 1, 2, 3, '年度品牌指南草稿', 'annual-brand-guide-draft', '尚未提交的品牌指南草稿，用于编辑流程演示。', '该资源仍在编辑中，需要补齐授权与封面后再提交审核。', 'amber', 'brand-kit.md', '/app/storage/demo/brand-kit.md', 2600, 'text/markdown', 'rejected', 0, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL, NULL, '授权说明不完整，请补充可商用范围。');

INSERT INTO resource_tag_map (resource_id, tag_id) VALUES
(1,1),(1,7),(1,8),
(2,2),(2,5),(2,6),
(3,2),(3,3),(3,4),
(4,3),(4,4),(4,8),
(5,1),(5,6),(5,7),
(6,2),(6,5),(6,6),
(7,2),(7,3),(7,4),
(8,7),(8,8);

INSERT INTO review_logs (resource_id, reviewer_id, action, comment, created_at) VALUES
(1, 3, 'approved', '视觉规范完整，适合公开分发。', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(2, 3, 'approved', '组件说明清晰，可以上线。', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, 3, 'approved', '页面结构完整，建议放入活动模板分类。', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(4, 3, 'approved', '运营场景明确，通过。', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 3, 'approved', '素材预览清晰，通过。', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 3, 'approved', '移动端交互完整，通过。', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(8, 3, 'rejected', '授权说明不完整，请补充可商用范围。', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO favorites (resource_id, user_id, created_at) VALUES
(1,4,DATE_SUB(NOW(), INTERVAL 7 DAY)),
(2,4,DATE_SUB(NOW(), INTERVAL 6 DAY)),
(3,4,DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2,1,DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4,1,DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO resource_likes (resource_id, user_id, created_at) VALUES
(1,4,DATE_SUB(NOW(), INTERVAL 8 DAY)),
(2,4,DATE_SUB(NOW(), INTERVAL 6 DAY)),
(3,4,DATE_SUB(NOW(), INTERVAL 4 DAY)),
(4,4,DATE_SUB(NOW(), INTERVAL 2 DAY)),
(1,1,DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5,1,NOW());

INSERT INTO download_logs (resource_id, user_id, ip_address, user_agent, downloaded_at) VALUES
(1,4,'127.0.0.1','Seed Browser',DATE_SUB(NOW(), INTERVAL 6 DAY)),
(1,4,'127.0.0.1','Seed Browser',DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2,4,'127.0.0.1','Seed Browser',DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2,1,'127.0.0.1','Seed Browser',DATE_SUB(NOW(), INTERVAL 4 DAY)),
(3,4,'127.0.0.1','Seed Browser',DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1,1,'127.0.0.1','Seed Browser',DATE_SUB(NOW(), INTERVAL 2 DAY)),
(4,4,'127.0.0.1','Seed Browser',DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5,4,'127.0.0.1','Seed Browser',NOW()),
(6,4,'127.0.0.1','Seed Browser',NOW());

INSERT INTO announcements (id, title, summary, content, status, is_pinned, created_by, published_at) VALUES
(1, '五月资源合集上线', '精选品牌视觉、活动页和后台组件模板，帮助团队更快完成素材分发。', '本期合集围绕“品牌上线”和“运营转化”两个方向整理，推荐从企业品牌视觉模板包和运营活动页模板开始查看。', 'published', 1, 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, '审核规则更新', '资源编辑提交前需补充授权说明、文件类型和使用场景。', '为了保证资源可以稳定分发，审核员将重点查看授权范围、文件可用性和描述完整性。', 'published', 0, 3, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, '专题页改版计划', '下周将增加更多资源合集筛选能力。', '该公告仍为草稿，发布后会展示在公告列表。', 'draft', 0, 1, NULL);

INSERT INTO visit_stats (resource_id, stat_date, visit_count) VALUES
(1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 10),
(1, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 14),
(2, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 12),
(2, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 18),
(3, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 15),
(4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 9),
(5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 7),
(6, CURDATE(), 11);

UPDATE resources r SET download_count = (SELECT COUNT(*) FROM download_logs dl WHERE dl.resource_id = r.id);
UPDATE resources r SET favorite_count = (SELECT COUNT(*) FROM favorites f WHERE f.resource_id = r.id);
UPDATE resources r SET like_count = (SELECT COUNT(*) FROM resource_likes l WHERE l.resource_id = r.id);
UPDATE resources r SET visit_count = (SELECT COALESCE(SUM(v.visit_count), 0) FROM visit_stats v WHERE v.resource_id = r.id);
UPDATE tags t SET usage_count = (SELECT COUNT(*) FROM resource_tag_map m WHERE m.tag_id = t.id);

ALTER TABLE users AUTO_INCREMENT = 100;
ALTER TABLE resource_categories AUTO_INCREMENT = 100;
ALTER TABLE tags AUTO_INCREMENT = 100;
ALTER TABLE resources AUTO_INCREMENT = 100;
ALTER TABLE announcements AUTO_INCREMENT = 100;

