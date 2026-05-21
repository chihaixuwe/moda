# Deepay Native Modules Architecture

## 目标

把 Deepay 所有系统统一成 Deepay Native Modules，不再有任何外部项目结构。

---

## 一、最终架构（必须固定）

### Backend

```txt
/app
    /Modules
        /AI
        /Media
        /Workflow
        /Commerce
        /CRM
        /Automation
        /ERP

    /Runtime
    /Services
    /Models
    /Jobs
```

---

### Frontend

```txt
/resources/src/modules
    /ai
    /media
    /workflow
    /commerce
    /crm
    /automation
```

---

## 二、禁止再出现这些目录

必须彻底删除：

```txt
/open-webui
/immich
/n8n
/comfyui
/openclaw
/deepay-ai-platform
/runtime2
/runtime_backup
/temp
/backup
```

禁止保留原版项目名字。

以后代码中：
也禁止出现：
* OpenWebUI
* Immich
* N8N
* ComfyUI

统一改名：

| 原项目       | 新模块名            |
| --------- | --------------- |
| OpenWebUI | AI Module       |
| Immich    | Media Module    |
| N8N       | Workflow Module |
| ComfyUI   | AI Image Module |
| OpenClaw  | Agent Module    |

---

## 三、模块迁移规则（必须执行）

### 1. OpenWebUI

原功能：
* Chat
* Search
* Runtime Events
* Workflow UI
* AI UI

迁移到：
```txt
/resources/src/modules/ai
```

拆分：
```txt
/chat
/search
/runtime
/workflow
/copilot
```

删除原 OpenWebUI 项目结构。

---

### 2. Immich

原功能：
* Gallery
* Albums
* Upload
* Search
* AI Photos

迁移到：
```txt
/app/Modules/Media
/resources/src/modules/media
```

删除原 Immich 项目结构。

---

### 3. N8N

原功能：
* Nodes
* Flows
* Queue
* Automation

迁移到：
```txt
/app/Modules/Workflow
/resources/src/modules/workflow
```

删除原 N8N 项目结构。

---

### 4. ComfyUI

原功能：
* AI Image
* Generation
* Pipelines

迁移到：
```txt
/app/Modules/AI/Image
/resources/src/modules/ai/image
```

删除原 ComfyUI 项目结构。

---

### 5. OpenClaw

迁移到：
```txt
/app/Modules/AI/Agents
```

禁止独立项目。

---

## 四、总后台统一（非常重要）

所有模块：
必须统一进入：
# admin.deepay.srl

禁止独立后台。

禁止：
* webui.xxx
* immich.xxx
* n8n.xxx

作为管理入口。

它们只能作为：
内部服务。

---

## 五、总后台按钮（必须存在）

后台必须有：

| 按钮              | 模块              |
| --------------- | --------------- |
| AI Runtime      | AI Module       |
| Media Center    | Media Module    |
| Workflow Center | Workflow Module |
| AI Studio       | AI Image Module |
| Agent Center    | Agent Module    |
| SEO Center      | Automation      |
| CRM AI          | CRM             |
| Commerce AI     | Commerce        |

---

## 六、统一域名结构（必须固定）

| 域名                  | 用途             |
| ------------------- | -------------- |
| deepay.srl          | 主站             |
| admin.deepay.srl    | 总后台            |
| api.deepay.srl      | API Gateway    |
| ai.deepay.srl       | AI Runtime API |
| media.deepay.srl    | Media API      |
| workflow.deepay.srl | Workflow API   |

其余域名先保留备用。
禁止随便新增。

---

## 七、统一运行方式（非常重要）

禁止：
* Docker 一部分
* PM2 一部分
* Node 一部分
* PHP 一部分

全部统一：
# 原生部署

统一：
* Laravel
* Node Runtime
* Queue
* Redis
* Supervisor

禁止混乱部署。

---

## 八、Runtime 规则（必须锁死）

系统只能有：
```txt
/app/Runtime
```

禁止：
* Runtime2
* AIRuntime
* CopilotRuntime
* WorkflowRuntime

全部统一进入：
```txt
/app/Runtime
```

---

## 九、Media 规则（必须锁死）

系统只能有：
```txt
/app/Modules/Media
```

禁止：
* immich2
* gallery2
* uploads2

---

## 十、最终目标

最终：

任何 AI
任何开发者
任何代码代理

打开项目：

只能看到：
# Deepay Native Modules

而不是：
第三方项目拼接系统。

这条规则永久生效。
