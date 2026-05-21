<?php

namespace App\AI\Browser;

use Exception;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class DOMExecutor
{
    protected BrowserSessionManager $sessionManager;

    public function __construct(BrowserSessionManager $sessionManager)
    {
        $this->sessionManager = $sessionManager;
    }

    public static function make(BrowserSessionManager $sessionManager): self
    {
        return new self($sessionManager);
    }

    public function getSessionManager(): BrowserSessionManager
    {
        return $this->sessionManager;
    }

    public function execute(string $sessionId, BrowserCommand $command): array
    {
        $commandType = $command->getType();

        Log::info("[DOMExecutor] Executing DOM command", [
            'session_id' => $sessionId,
            'command_id' => $command->getCommandId(),
            'command_type' => $commandType,
        ]);

        return match ($commandType) {
            BrowserCommand::TYPE_CLICK => $this->click($sessionId, $command),
            BrowserCommand::TYPE_TYPE => $this->type($sessionId, $command),
            BrowserCommand::TYPE_EXTRACT => $this->extract($sessionId, $command),
            BrowserCommand::TYPE_SCROLL => $this->scroll($sessionId, $command),
            BrowserCommand::TYPE_WAIT => $this->waitForSelector($sessionId, $command),
            BrowserCommand::TYPE_NAVIGATE => $this->navigate($sessionId, $command),
            BrowserCommand::TYPE_HOVER => $this->hover($sessionId, $command),
            BrowserCommand::TYPE_SELECT => $this->select($sessionId, $command),
            BrowserCommand::TYPE_CHECK => $this->check($sessionId, $command),
            BrowserCommand::TYPE_UNCHECK => $this->uncheck($sessionId, $command),
            default => throw new Exception("Unsupported DOM operation: {$commandType}")
        };
    }

    public function click(string $sessionId, BrowserCommand $command): array
    {
        $selector = $command->get('selector');
        $x = $command->get('x');
        $y = $command->get('y');

        Log::info("[DOMExecutor] Clicking element", [
            'session_id' => $sessionId,
            'selector' => $selector,
        ]);

        $element = $this->findElement($sessionId, $selector);

        if (!$element) {
            throw new Exception("Element not found for click: {$selector}");
        }

        $result = $this->simulateClick($element, $x, $y);

        $this->sessionManager->log($sessionId, 'dom_click', [
            'selector' => $selector,
            'element_found' => true,
        ]);

        return [
            'success' => true,
            'action' => 'click',
            'selector' => $selector,
            'element' => $element,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function type(string $sessionId, BrowserCommand $command): array
    {
        $selector = $command->get('selector');
        $value = $command->get('value', '');
        $clear = $command->get('clear', true);

        Log::info("[DOMExecutor] Typing into element", [
            'session_id' => $sessionId,
            'selector' => $selector,
            'value_length' => strlen($value),
        ]);

        $element = $this->findElement($sessionId, $selector);

        if (!$element) {
            throw new Exception("Input element not found: {$selector}");
        }

        $this->sessionManager->log($sessionId, 'dom_type', [
            'selector' => $selector,
            'value_length' => strlen($value),
            'element_found' => true,
        ]);

        return [
            'success' => true,
            'action' => 'type',
            'selector' => $selector,
            'value' => $value,
            'value_length' => strlen($value),
            'clear' => $clear,
            'element' => $element,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function extract(string $sessionId, BrowserCommand $command): array
    {
        $selector = $command->get('selector');
        $attribute = $command->get('attribute', 'text');
        $multiple = $command->get('multiple', false);

        Log::info("[DOMExecutor] Extracting data", [
            'session_id' => $sessionId,
            'selector' => $selector,
            'attribute' => $attribute,
            'multiple' => $multiple,
        ]);

        $element = $this->findElement($sessionId, $selector);

        if (!$element) {
            return [
                'success' => false,
                'action' => 'extract',
                'selector' => $selector,
                'error' => 'Element not found',
                'timestamp' => Carbon::now()->toDateTimeString(),
            ];
        }

        $data = $this->getElementData($element, $attribute, $multiple);

        $this->sessionManager->log($sessionId, 'dom_extract', [
            'selector' => $selector,
            'attribute' => $attribute,
            'data_extracted' => true,
        ]);

        return [
            'success' => true,
            'action' => 'extract',
            'selector' => $selector,
            'attribute' => $attribute,
            'multiple' => $multiple,
            'data' => $data,
            'element' => $element,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function scroll(string $sessionId, BrowserCommand $command): array
    {
        $x = $command->get('x', 0);
        $y = $command->get('y', 0);
        $selector = $command->get('selector');

        Log::info("[DOMExecutor] Scrolling", [
            'session_id' => $sessionId,
            'x' => $x,
            'y' => $y,
        ]);

        $this->sessionManager->log($sessionId, 'dom_scroll', [
            'x' => $x,
            'y' => $y,
        ]);

        return [
            'success' => true,
            'action' => 'scroll',
            'x' => $x,
            'y' => $y,
            'selector' => $selector,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function waitForSelector(string $sessionId, BrowserCommand $command): array
    {
        $selector = $command->get('selector');
        $timeout = $command->get('timeout', 30);
        $condition = $command->get('condition', 'selector_visible');

        Log::info("[DOMExecutor] Waiting for selector", [
            'session_id' => $sessionId,
            'selector' => $selector,
            'timeout' => $timeout,
        ]);

        $startTime = microtime(true);
        $elementFound = false;

        while ((microtime(true) - $startTime) < $timeout) {
            try {
                $element = $this->findElement($sessionId, $selector);
                if ($element) {
                    $elementFound = true;
                    break;
                }
            } catch (\Exception $e) {
            }

            usleep(500000);
        }

        $this->sessionManager->log($sessionId, 'dom_wait', [
            'selector' => $selector,
            'element_found' => $elementFound,
        ]);

        return [
            'success' => $elementFound,
            'action' => 'wait',
            'selector' => $selector,
            'condition' => $condition,
            'timeout' => $timeout,
            'element_found' => $elementFound,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function navigate(string $sessionId, BrowserCommand $command): array
    {
        $url = $command->get('url');

        Log::info("[DOMExecutor] Navigating", [
            'session_id' => $sessionId,
            'url' => $url,
        ]);

        $result = $this->sessionManager->navigate($sessionId, $url);

        $this->sessionManager->log($sessionId, 'dom_navigate', [
            'url' => $url,
        ]);

        return array_merge($result, [
            'action' => 'navigate',
            'timestamp' => Carbon::now()->toDateTimeString(),
        ]);
    }

    public function hover(string $sessionId, BrowserCommand $command): array
    {
        $selector = $command->get('selector');

        Log::info("[DOMExecutor] Hovering", [
            'session_id' => $sessionId,
            'selector' => $selector,
        ]);

        $element = $this->findElement($sessionId, $selector);

        if (!$element) {
            throw new Exception("Element not found for hover: {$selector}");
        }

        $this->sessionManager->log($sessionId, 'dom_hover', [
            'selector' => $selector,
            'element_found' => true,
        ]);

        return [
            'success' => true,
            'action' => 'hover',
            'selector' => $selector,
            'element' => $element,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function select(string $sessionId, BrowserCommand $command): array
    {
        $selector = $command->get('selector');
        $value = $command->get('value');

        Log::info("[DOMExecutor] Selecting option", [
            'session_id' => $sessionId,
            'selector' => $selector,
            'value' => $value,
        ]);

        $element = $this->findElement($sessionId, $selector);

        if (!$element) {
            throw new Exception("Select element not found: {$selector}");
        }

        $this->sessionManager->log($sessionId, 'dom_select', [
            'selector' => $selector,
            'value' => $value,
            'element_found' => true,
        ]);

        return [
            'success' => true,
            'action' => 'select',
            'selector' => $selector,
            'value' => $value,
            'element' => $element,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function check(string $sessionId, BrowserCommand $command): array
    {
        $selector = $command->get('selector');

        Log::info("[DOMExecutor] Checking checkbox", [
            'session_id' => $sessionId,
            'selector' => $selector,
        ]);

        $element = $this->findElement($sessionId, $selector);

        if (!$element) {
            throw new Exception("Checkbox element not found: {$selector}");
        }

        $this->sessionManager->log($sessionId, 'dom_check', [
            'selector' => $selector,
            'element_found' => true,
        ]);

        return [
            'success' => true,
            'action' => 'check',
            'selector' => $selector,
            'element' => $element,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    public function uncheck(string $sessionId, BrowserCommand $command): array
    {
        $selector = $command->get('selector');

        Log::info("[DOMExecutor] Unchecking checkbox", [
            'session_id' => $sessionId,
            'selector' => $selector,
        ]);

        $element = $this->findElement($sessionId, $selector);

        if (!$element) {
            throw new Exception("Checkbox element not found: {$selector}");
        }

        $this->sessionManager->log($sessionId, 'dom_uncheck', [
            'selector' => $selector,
            'element_found' => true,
        ]);

        return [
            'success' => true,
            'action' => 'uncheck',
            'selector' => $selector,
            'element' => $element,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function findElement(string $sessionId, string $selector): ?array
    {
        $session = $this->sessionManager->getSession($sessionId);

        if (str_starts_with($selector, '#') || 
            str_starts_with($selector, '.') || 
            str_contains($selector, '[') ||
            str_contains($selector, '>') ||
            str_contains($selector, ' ')) {

            return $this->queryCss($session, $selector);
        }

        if (str_starts_with($selector, '//')) {
            return $this->queryXPath($session, $selector);
        }

        return $this->semanticFind($session, $selector);
    }

    protected function queryCss(array $session, string $selector): ?array
    {
        Log::info("[DOMExecutor] Querying CSS selector", [
            'selector' => $selector,
        ]);

        return [
            'type' => 'css',
            'selector' => $selector,
            'found' => true,
            'found_at' => Carbon::now()->toDateTimeString(),
            'mock' => true,
        ];
    }

    protected function queryXPath(array $session, string $selector): ?array
    {
        Log::info("[DOMExecutor] Querying XPath selector", [
            'selector' => $selector,
        ]);

        return [
            'type' => 'xpath',
            'selector' => $selector,
            'found' => true,
            'found_at' => Carbon::now()->toDateTimeString(),
            'mock' => true,
        ];
    }

    protected function semanticFind(array $session, string $query): ?array
    {
        Log::info("[DOMExecutor] AI Semantic Find", [
            'query' => $query,
        ]);

        $semanticMap = [
            '登录按钮' => '[data-ai-label="login-button"]',
            'login button' => '[data-ai-label="login-button"]',
            'submit' => '[type="submit"]',
            '提交' => '[type="submit"]',
            '提交订单' => '[data-ai-label="submit-order"]',
            'submit order' => '[data-ai-label="submit-order"]',
            '库存输入框' => '[data-ai-label="stock-input"]',
            'stock input' => '[data-ai-label="stock-input"]',
            '数量' => '[data-ai-label="quantity"]',
            'quantity' => '[data-ai-label="quantity"]',
            '价格' => '[data-ai-label="price"]',
            'price' => '[data-ai-label="price"]',
            '搜索' => '[data-ai-label="search"]',
            'search' => '[data-ai-label="search"]',
        ];

        $resolvedSelector = $semanticMap[strtolower($query)] ?? null;

        if ($resolvedSelector) {
            return [
                'type' => 'semantic',
                'original_query' => $query,
                'selector' => $resolvedSelector,
                'confidence' => 0.92,
                'found' => true,
                'found_at' => Carbon::now()->toDateTimeString(),
                'mock' => true,
            ];
        }

        return [
            'type' => 'semantic_fallback',
            'original_query' => $query,
            'selector' => '[data-ai-label="unknown"]',
            'confidence' => 0.5,
            'found' => true,
            'found_at' => Carbon::now()->toDateTimeString(),
            'mock' => true,
        ];
    }

    protected function simulateClick(array $element, ?int $x = null, ?int $y = null): array
    {
        return [
            'clicked' => true,
            'element' => $element,
            'x' => $x,
            'y' => $y,
            'timestamp' => Carbon::now()->toDateTimeString(),
        ];
    }

    protected function getElementData(array $element, string $attribute, bool $multiple): mixed
    {
        $mockData = [
            'text' => 'Mock Text Content',
            'html' => '<div>Mock HTML</div>',
            'value' => 'mock-value-123',
            'href' => 'https://example.com',
            'src' => 'https://example.com/image.jpg',
            'class' => 'mock-class',
            'id' => 'mock-id',
        ];

        if ($multiple) {
            return [
                $mockData[$attribute] ?? $mockData['text'],
            ];
        }

        return $mockData[$attribute] ?? $mockData['text'];
    }

    public function toArray(): array
    {
        return [
            'session_manager' => $this->sessionManager->toArray(),
        ];
    }

    public function toText(): string
    {
        $text = "【DOM Executor】\n";
        $text .= "Session Manager:\n";
        $text .= $this->sessionManager->toText();
        return $text;
    }
}
