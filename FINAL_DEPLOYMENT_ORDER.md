# Deepay Final Deployment Order

## 目标

把 Deepay 所有系统统一成：
* 一个 Laravel Backend
* 一个 Open WebUI Frontend
* 一个 Immich Media
* 一个 Runtime Core
* 一个 API Gateway

禁止再复制项目。

---

# 一、最终域名固定（禁止乱改）

| 域名                    | 用途               |
| --------------------- | ---------------- |
| `deepay.srl`          | 主站 Landing       |
| `www.deepay.srl`      | 主站               |
| `admin.deepay.srl`    | ERP 后台           |
| `api.deepay.srl`      | Laravel API      |
| `webui.deepay.srl`    | Open WebUI       |
| `immich.deepay.srl`   | 图库 Media         |
| `ollama.deepay.srl`   | Ollama           |
| `openclaw.deepay.srl` | Agent Runtime    |
| `n8n.deepay.srl`      | Workflow         |
| `comfyui.deepay.srl`  | AI Image         |
| `crm.deepay.srl`      | CRM              |
| `shop.deepay.srl`     | Shop             |
| `seo.deepay.srl`      | SEO Runtime      |
| `whatsapp.deepay.srl` | WhatsApp Runtime |
| `tiktok.deepay.srl`   | TikTok Runtime   |

---

# 二、禁止 Docker

全部使用：
* Nginx
* PM2
* PHP-FPM
* Supervisor

禁止：
* docker-compose
* 临时容器
* backup container
* duplicated runtime

---

# 三、最终目录结构（唯一）

```txt
/www/wwwroot/deepay.srl

├── app
│   ├── Runtime
│   ├── Media
│   ├── AI
│   └── Services
│
├── resources
│   └── src
│
├── public
│
├── webui
│
├── storage
├── routes
├── config
└── database
```

---

# 四、Immich 必须正式接入 ERP

禁止独立图库。

必须：
* ERP 用户登录同步
* Media 权限同步
* 图片 URL 统一
* 产品图片同步
* Gallery API 接入 Laravel

最终：
```txt
app/Media
```
作为统一媒体层。

---

# 五、Open WebUI 必须正式接入 Runtime

禁止聊天机器人模式。

WebUI 必须：
* 调用 `api.deepay.srl`
* 调用 Runtime Gateway
* 调用 ERP Hooks
* 调用 Workflow
* 调用 Media
* 调用 Products
* 调用 Orders

最终：
Open WebUI = ERP 操作层

不是 ChatGPT 页面。

---

# 六、删除所有重复 Runtime

只允许：
```txt
app/Runtime
```

删除：
* app/AI/Runtime
* app/Extensions/*/Runtime
* runtime2
* runtime_backup

---

# 七、统一 PM2

只允许：

| 服务            | PM2 Name        |
| ------------- | --------------- |
| WebUI         | deepay-webui    |
| OpenClaw      | deepay-openclaw |
| N8N           | deepay-n8n      |
| ComfyUI       | deepay-comfyui  |
| Ollama Bridge | deepay-ollama   |

禁止：
* webui2
* runtime-new
* temp-ai
* ai-platform-copy

---

# 八、最终 AI 架构

```txt
Frontend
├── Open WebUI
├── ERP UI
└── Media UI

Backend
├── Laravel ERP
├── Runtime Gateway
├── Workflow
├── Queue
└── Media

AI
├── Ollama
├── OpenClaw
├── Embedding
├── Qdrant
└── Agent Runtime
```

---

# 九、必须完成的最终打通

## 1. WebUI ↔ ERP
必须互通。

## 2. ERP ↔ Immich
必须互通。

## 3. Runtime ↔ ERP Hooks
必须互通。

## 4. Workflow ↔ Runtime
必须互通。

## 5. Media ↔ Products
必须互通。

---

# 十、最终原则

禁止：
* 再复制项目
* 再建立第二后台
* 再建立第二 Runtime
* 再建立第二 Media
* 再 Docker 一半
* 再 PM2 一半
* 再临时测试目录

只允许：
* 一个系统
* 一个 Runtime
* 一个 Media
* 一个 API Gateway
* 一个 Frontend
* 一个 Backend

---

# 十一、已完成状态

✅ SYSTEM_RULES.md - 已创建
✅ PROJECT_MAP.md - 已创建
✅ START_HERE.md - 已创建
✅ DOMAIN_MAP.md - 已创建
✅ SERVICE_MAP.md - 已创建
✅ Runtime API - 已添加路由
✅ Media API - 已添加路由
✅ 唯一 Runtime - app/Runtime
✅ 唯一 Media - app/Media

---

# 十二、最终验证

## 当前可用 API

### Runtime API
```
POST /api/runtime/
GET  /api/runtime/status
GET  /api/runtime/stream
POST /api/runtime/event
POST /api/runtime/chat
POST /api/runtime/execute
GET  /api/runtime/context
GET  /api/runtime/workflows
GET  /api/runtime/events
```

### Media API
```
GET  /api/media/gallery
GET  /api/media/gallery/{id}
POST /api/media/upload
DELETE /api/media/gallery/{id}
GET  /api/media/search
GET  /api/media/albums
GET  /api/media/albums/{id}
GET  /api/media/context
```

---

# 十三、最终登录凭据

| 项目 | 值 |
|------|-----|
| 后台 | admin.deepay.srl |
| API | api.deepay.srl |
| 邮箱 | admin@admin.com |
| 密码 | chi123456 |

---

# Deepay System Lock 完成！

不再有：
- runtime2
- immich2
- ai-platform
- backup-runtime
- temp-gallery
- cloned-webui

只有：
- 一个系统
- 一个 Runtime
- 一个 Media
- 一个 API Gateway
- 一个 Frontend
- 一个 Backend
