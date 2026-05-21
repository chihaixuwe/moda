STOP.

Before any coding:

Read:
1. SYSTEM_RULES.md
2. PROJECT_MAP.md
3. DOMAIN_MAP.md
4. SERVICE_MAP.md

禁止：
- git clone
- 第二 Runtime
- 第二 Backend
- 第二 Gallery
- 保留第三方项目结构（OpenWebUI、Immich、N8N、ComfyUI）
- 独立项目名字（open-webui、immich、n8n、comfyui）

只能：
- 扩展
- 迁移
- 合并
- 删除重复

正式系统：

Runtime:
app/Runtime

Media:
app/Modules/Media

Native Modules:
app/Modules/AI
app/Modules/Media
app/Modules/Workflow
app/Modules/Commerce
app/Modules/CRM
app/Modules/Automation
app/Modules/ERP

ERP Frontend:
resources/src

Frontend Modules:
resources/src/modules/ai
resources/src/modules/media
resources/src/modules/workflow
resources/src/modules/commerce
resources/src/modules/crm
resources/src/modules/automation

唯一管理入口：
admin.deepay.srl

---

原项目改名：
- OpenWebUI → AI Module
- Immich → Media Module
- N8N → Workflow Module
- ComfyUI → AI Image Module
- OpenClaw → Agent Module

---

Deepay Native Modules 架构永久生效！
