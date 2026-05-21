Deepay System Rules

禁止：
- git clone
- 创建第二 Runtime
- 创建第二 Backend
- 创建第二 Gallery
- 创建第二 AI Platform
- 创建第二 Frontend
- 创建第二 Workflow Engine
- 创建第二 Memory System
- 保留第三方项目结构（OpenWebUI、Immich、N8N、ComfyUI）
- 独立项目名字（open-webui、immich、n8n、comfyui）

唯一系统：

Backend:
- Laravel

Runtime:
- app/Runtime

Media:
- app/Modules/Media

ERP Frontend:
- resources/src

AI Frontend:
- resources/src/modules/ai

API Gateway:
- api.deepay.srl

所有 AI：
必须走 RuntimeGateway

所有功能：
只能扩展现有系统
不能重新做

---

Deepay Native Modules 架构：

Backend Modules:
- app/Modules/AI
- app/Modules/Media
- app/Modules/Workflow
- app/Modules/Commerce
- app/Modules/CRM
- app/Modules/Automation
- app/Modules/ERP

Frontend Modules:
- resources/src/modules/ai
- resources/src/modules/media
- resources/src/modules/workflow
- resources/src/modules/commerce
- resources/src/modules/crm
- resources/src/modules/automation

原项目改名：
- OpenWebUI → AI Module
- Immich → Media Module
- N8N → Workflow Module
- ComfyUI → AI Image Module
- OpenClaw → Agent Module

唯一管理入口：
- admin.deepay.srl

唯一域名：
- deepay.srl
- admin.deepay.srl
- api.deepay.srl
- ai.deepay.srl
- media.deepay.srl
- workflow.deepay.srl

统一运行方式：
- Laravel
- Node Runtime
- Queue
- Redis
- Supervisor

禁止混乱部署！
