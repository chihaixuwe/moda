<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Deepay 域名管理配置
    |--------------------------------------------------------------------------
    |
    | 所有域名必须在此登记才能使用。
    | 禁止未登记直接部署。
    |
    */

    /*
    |--------------------------------------------------------------------------
    | 核心域名（固定 - 不能修改）
    |--------------------------------------------------------------------------
    | 这些域名定义了系统的核心架构，永远不能更换、移动或复制。
    */
    'core' => [
        /*
         * 主站 - 品牌官网
         * 用途: Landing, 官网, 产品展示, AI 能力展示, SaaS 介绍
         * 类型: Main Site
         */
        'main' => [
            'domain' => 'deepay.srl',
            'purpose' => 'Main Site - Brand Website',
            'type' => 'main_site',
            'fixed' => true,
            'features' => [
                'landing',
                'website',
                'product_showcase',
                'ai_capabilities',
                'saas_intro',
            ],
        ],

        /*
         * www - 主站别名
         * 用途: 301 重定向到 deepay.srl
         * 类型: Redirect
         */
        'www' => [
            'domain' => 'www.deepay.srl',
            'purpose' => 'WWW Alias - 301 to deepay.srl',
            'type' => 'redirect',
            'fixed' => true,
            'redirect_to' => 'deepay.srl',
        ],

        /*
         * Backend Core - 后端管理（唯一）
         * 用途: ERP, POS, Inventory, Orders, CRM, Products, Finance, Reports, AI Runtime Center
         * 类型: Backend Core
         * 这才是系统核心！
         */
        'admin' => [
            'domain' => 'admin.deepay.srl',
            'purpose' => 'ERP Backend - The Only System Core',
            'type' => 'backend_core',
            'fixed' => true,
            'features' => [
                'erp',
                'pos',
                'inventory',
                'orders',
                'crm',
                'products',
                'finance',
                'reports',
                'ai_runtime_center',
            ],
            'is_system_core' => true,
        ],

        /*
         * API Gateway - 统一 API 入口（唯一）
         * 用途: 所有系统统一 API，包括 ERP, Open WebUI, Gallery, Shop, CRM, Automation, Mobile
         * 类型: API Gateway
         * RuntimeGateway 必须在这里！
         */
        'api' => [
            'domain' => 'api.deepay.srl',
            'purpose' => 'API Gateway - Unified API for All Systems',
            'type' => 'api_gateway',
            'fixed' => true,
            'features' => [
                'erp_api',
                'open_webui_api',
                'gallery_api',
                'shop_api',
                'crm_api',
                'automation_api',
                'mobile_api',
                'runtime_gateway',
            ],
            'runtime_gateway_here' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Runtime Core（固定 - 不能修改）
    |--------------------------------------------------------------------------
    | 这些是代码级别的核心，不能移动或复制。
    */
    'runtime' => [
        'path' => 'app/Runtime',
        'gateway' => 'App\\Runtime\\RuntimeGateway',
        'fixed' => true,
        'description' => '唯一的 Runtime Core - 不能复制、不能移动',
    ],

    /*
    |--------------------------------------------------------------------------
    | 已登记的域名（可增加）
    |--------------------------------------------------------------------------
    | 所有新域名必须在此登记。
    | 只允许作为 Front Layer，禁止包含 Runtime/Workflow/Queue/ERP/AI Core。
    |
    | 所有域名必须连接 api.deepay.srl
    | 所有域名必须统一认证
    */
    'registered' => [

        /*
         * 4. Open WebUI - AI 前端
         * 用途: Chat, AI Copilot, Workflow UI, AI Search, Runtime Events, AI Gallery
         * 类型: Front Layer
         */
        'webui' => [
            'domain' => 'webui.deepay.srl',
            'purpose' => 'Open WebUI - AI Frontend',
            'type' => 'front_layer',
            'features' => [
                'chat',
                'ai_copilot',
                'workflow_ui',
                'ai_search',
                'runtime_events',
                'ai_gallery',
            ],
            'forbidden' => [
                'second_erp',
            ],
            'connects_to' => 'api.deepay.srl',
        ],

        /*
         * 5. OpenClaw - Agent
         * 用途: reasoning, planning, crawling, orchestration
         * 类型: Tool Layer
         * 禁止: 直接数据库操作
         * 必须: 走 api.deepay.srl
         */
        'openclaw' => [
            'domain' => 'openclaw.deepay.srl',
            'purpose' => 'OpenClaw - Agent Runtime',
            'type' => 'tool_layer',
            'features' => [
                'reasoning',
                'planning',
                'crawling',
                'orchestration',
            ],
            'forbidden' => [
                'direct_database_access',
            ],
            'connects_to' => 'api.deepay.srl',
        ],

        /*
         * 6. Ollama - 模型服务
         * 用途: 模型服务
         * 包括: qwen, llama, embedding, mistral
         * 所有 AI: 统一调用这里
         */
        'ollama' => [
            'domain' => 'ollama.deepay.srl',
            'purpose' => 'Ollama - Model Service',
            'type' => 'ai_model_layer',
            'features' => [
                'qwen',
                'llama',
                'embedding',
                'mistral',
            ],
            'used_by_all_ai' => true,
        ],

        /*
         * 7. n8n - 自动化
         * 用途: 自动化中心
         * 包括: WhatsApp, TikTok, Email, CRM, Auto Publish
         * Runtime: 统一调度
         */
        'n8n' => [
            'domain' => 'n8n.deepay.srl',
            'purpose' => 'n8n - Automation Center',
            'type' => 'automation_layer',
            'features' => [
                'whatsapp',
                'tiktok',
                'email',
                'crm',
                'auto_publish',
            ],
            'scheduled_by_runtime' => true,
        ],

        /*
         * 8. Immich - 图库
         * 用途: 图库
         * 必须: 统一 login, token, permission, AI access
         * ERP: 必须直接读取图库
         */
        'immich' => [
            'domain' => 'immichi.deepay.srl',
            'purpose' => 'Immich - Gallery',
            'type' => 'gallery_layer',
            'features' => [
                'gallery',
            ],
            'unified_auth' => true,
            'erp_reads_directly' => true,
        ],

        /*
         * 9. ComfyUI - AI 图像
         * 用途: AI 图像生成
         * 包括: Banner, Fashion AI, Product AI, AI Try-On, AI Creative
         * Runtime: 统一调用
         */
        'comfyui' => [
            'domain' => 'comfyui.deepay.srl',
            'purpose' => 'ComfyUI - AI Image Generation',
            'type' => 'ai_image_layer',
            'features' => [
                'banner',
                'fashion_ai',
                'product_ai',
                'ai_try_on',
                'ai_creative',
            ],
            'called_by_runtime' => true,
        ],

        /*
         * 10. AI Landing
         * 用途: AI 产品展示
         * 不是: Runtime
         */
        'ai_landing' => [
            'domain' => 'ai.deepay.srl',
            'purpose' => 'AI Landing - AI Product Showcase',
            'type' => 'front_layer',
            'features' => [
                'ai_product_showcase',
            ],
            'is_not_runtime' => true,
        ],

        /*
         * 11. CRM Frontend
         * 用途: CRM UI
         * Backend: 仍然是 admin.deepay.srl
         */
        'crm_frontend' => [
            'domain' => 'crm.deepay.srl',
            'purpose' => 'CRM Frontend - CRM UI',
            'type' => 'front_layer',
            'features' => [
                'crm_ui',
            ],
            'backend' => 'admin.deepay.srl',
        ],

        /*
         * 12. Shop Frontend
         * 用途: 商城前端
         * Backend: 统一 ERP
         */
        'shop_frontend' => [
            'domain' => 'shop.deepay.srl',
            'purpose' => 'Shop Frontend - E-commerce UI',
            'type' => 'front_layer',
            'features' => [
                'shop_ui',
            ],
            'backend' => 'unified_erp',
        ],

        /*
         * 13. Fashion AI
         * 用途: AI Fashion UI
         * Runtime: 统一
         */
        'fashion_ai' => [
            'domain' => 'fashion.deepay.srl',
            'purpose' => 'Fashion AI - AI Fashion UI',
            'type' => 'ai_ui_layer',
            'features' => [
                'fashion_ai_ui',
            ],
            'unified_runtime' => true,
        ],

        /*
         * 14. TikTok
         * 用途: TikTok Automation UI
         * Backend: 统一 Runtime
         */
        'tiktok' => [
            'domain' => 'tiktok.deepay.srl',
            'purpose' => 'TikTok - TikTok Automation UI',
            'type' => 'automation_ui_layer',
            'features' => [
                'tiktok_automation_ui',
            ],
            'backend' => 'unified_runtime',
        ],

        /*
         * 15. WhatsApp
         * 用途: WhatsApp Automation UI
         * Backend: 统一 Runtime
         */
        'whatsapp' => [
            'domain' => 'whatsapp.deepay.srl',
            'purpose' => 'WhatsApp - WhatsApp Automation UI',
            'type' => 'automation_ui_layer',
            'features' => [
                'whatsapp_automation_ui',
            ],
            'backend' => 'unified_runtime',
        ],

        /*
         * 16. SEO
         * 用途: SEO AI UI
         * Backend: 统一 Runtime
         */
        'seo' => [
            'domain' => 'seo.deepay.srl',
            'purpose' => 'SEO - SEO AI UI',
            'type' => 'ai_ui_layer',
            'features' => [
                'seo_ai_ui',
            ],
            'backend' => 'unified_runtime',
        ],

        /*
         * 17. Agent UI
         * 用途: Agent Dashboard
         * Backend: 统一 Runtime
         */
        'agent_ui' => [
            'domain' => 'agent.deepay.srl',
            'purpose' => 'Agent UI - Agent Dashboard',
            'type' => 'ai_ui_layer',
            'features' => [
                'agent_dashboard',
            ],
            'backend' => 'unified_runtime',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 统一认证
    |--------------------------------------------------------------------------
    | 所有域名必须使用统一的认证系统。
    */
    'auth' => [
        'unified' => true,
        'endpoint' => 'api.deepay.srl/auth/*',
        'forbidden' => [
            'second_user_system',
            'separate_auth',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 统一数据库
    |--------------------------------------------------------------------------
    | 只能有一个主数据库。
    */
    'database' => [
        'single_main_db' => true,
        'ai_tables_allowed' => true,
        'forbidden' => [
            'second_erp_database',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 禁止事项
    |--------------------------------------------------------------------------
    | 严格禁止这些操作。
    */
    'forbidden' => [
        /*
         * 禁止复制系统目录
         */
        'directories' => [
            '/www/wwwroot/new-ai/',
            '/www/wwwroot/runtime2/',
            '/www/wwwroot/erp-new/',
        ],

        /*
         * 禁止在 Front Layer 实现这些功能
         */
        'features_in_front_layer' => [
            'runtime',
            'workflow_engine_core',
            'queue_core',
            'erp_core',
            'ai_core',
            'direct_database_access',
        ],

        /*
         * 禁止核心架构变更
         */
        'core_changes' => [
            'change_core_domain',
            'move_runtime_directory',
            'duplicate_runtime',
            'duplicate_workflow',
            'duplicate_queue',
            'duplicate_memory',
            'duplicate_erp',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 最终系统结构
    |--------------------------------------------------------------------------
    */
    'final_structure' => [
        'deepay.srl' => '官网',
        'www.deepay.srl' => '301 → deepay.srl',
        'admin.deepay.srl' => 'ERP Backend',
        'api.deepay.srl' => 'API Gateway',
        'webui.deepay.srl' => 'Open WebUI',
        'openclaw.deepay.srl' => 'Agent Runtime',
        'ollama.deepay.srl' => 'Models',
        'n8n.deepay.srl' => 'Automation',
        'immichi.deepay.srl' => 'Gallery',
        'comfyui.deepay.srl' => 'AI Images',
        'shop.deepay.srl' => 'Shop UI',
        'crm.deepay.srl' => 'CRM UI',
        'fashion.deepay.srl' => 'Fashion UI',
        'seo.deepay.srl' => 'SEO UI',
        'whatsapp.deepay.srl' => 'WhatsApp UI',
        'tiktok.deepay.srl' => 'TikTok UI',
        'agent.deepay.srl' => 'Agent Dashboard',
        'ai.deepay.srl' => 'AI Landing',
    ],

    /*
    |--------------------------------------------------------------------------
    | 最终规则
    |--------------------------------------------------------------------------
    */
    'final_rules' => [
        'can_add_more_domains' => true,
        'unlimited_domains' => true,
        'allowed_layer_types' => [
            'Frontend Layer',
            'Tool Layer',
            'AI UI Layer',
            'Automation Layer',
        ],
        'core_systems_count' => [
            'ERP' => 1,
            'Backend' => 1,
            'Runtime' => 1,
            'API Gateway' => 1,
            'Queue' => 1,
            'Workflow' => 1,
            'Memory' => 1,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 最终原则
    |--------------------------------------------------------------------------
    */
    'principles' => [
        'max_domains' => 'unlimited',
        'core_systems' => [
            'backend' => 1,
            'runtime' => 1,
            'api_gateway' => 1,
            'queue' => 1,
            'workflow' => 1,
            'erp_core' => 1,
            'memory' => 1,
        ],
        'ai_layer' => 'access_layer_only',
        'not_second_system' => true,
    ],

];
