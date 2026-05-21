<?php

namespace App\AI\Browser;

use Carbon\Carbon;

class BrowserCommand
{
    public const TYPE_CLICK = 'click';
    public const TYPE_TYPE = 'type';
    public const TYPE_WAIT = 'wait';
    public const TYPE_EXTRACT = 'extract';
    public const TYPE_NAVIGATE = 'navigate';
    public const TYPE_SCREENSHOT = 'screenshot';
    public const TYPE_SCROLL = 'scroll';
    public const TYPE_HOVER = 'hover';
    public const TYPE_SELECT = 'select';
    public const TYPE_CHECK = 'check';
    public const TYPE_UNCHECK = 'uncheck';

    protected string $type;
    protected array $payload;
    protected string $commandId;
    protected ?Carbon $createdAt = null;

    public function __construct(string $type, array $payload = [])
    {
        $this->commandId = uniqid('browser_cmd_', true);
        $this->type = $type;
        $this->payload = $payload;
        $this->createdAt = Carbon::now();
    }

    public static function click(string $selector, ?int $x = null, ?int $y = null): self
    {
        return new self(self::TYPE_CLICK, [
            'selector' => $selector,
            'x' => $x,
            'y' => $y,
        ]);
    }

    public static function type(string $selector, string $value, bool $clear = true): self
    {
        return new self(self::TYPE_TYPE, [
            'selector' => $selector,
            'value' => $value,
            'clear' => $clear,
        ]);
    }

    public static function wait(int $seconds = 1, ?string $selector = null, string $condition = 'timeout'): self
    {
        return new self(self::TYPE_WAIT, [
            'seconds' => $seconds,
            'selector' => $selector,
            'condition' => $condition,
        ]);
    }

    public static function waitForSelector(string $selector, int $timeout = 30): self
    {
        return new self(self::TYPE_WAIT, [
            'selector' => $selector,
            'condition' => 'selector_visible',
            'timeout' => $timeout,
        ]);
    }

    public static function extract(string $selector, string $attribute = 'text', bool $multiple = false): self
    {
        return new self(self::TYPE_EXTRACT, [
            'selector' => $selector,
            'attribute' => $attribute,
            'multiple' => $multiple,
        ]);
    }

    public static function navigate(string $url): self
    {
        return new self(self::TYPE_NAVIGATE, [
            'url' => $url,
        ]);
    }

    public static function screenshot(?string $path = null, bool $fullPage = false): self
    {
        return new self(self::TYPE_SCREENSHOT, [
            'path' => $path,
            'full_page' => $fullPage,
        ]);
    }

    public static function scroll(int $x = 0, int $y = 0, ?string $selector = null): self
    {
        return new self(self::TYPE_SCROLL, [
            'x' => $x,
            'y' => $y,
            'selector' => $selector,
        ]);
    }

    public static function hover(string $selector): self
    {
        return new self(self::TYPE_HOVER, [
            'selector' => $selector,
        ]);
    }

    public static function select(string $selector, string $value): self
    {
        return new self(self::TYPE_SELECT, [
            'selector' => $selector,
            'value' => $value,
        ]);
    }

    public static function check(string $selector): self
    {
        return new self(self::TYPE_CHECK, [
            'selector' => $selector,
        ]);
    }

    public static function uncheck(string $selector): self
    {
        return new self(self::TYPE_UNCHECK, [
            'selector' => $selector,
        ]);
    }

    public function getCommandId(): string
    {
        return $this->commandId;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->payload[$key] ?? $default;
    }

    public function set(string $key, mixed $value): self
    {
        $this->payload[$key] = $value;
        return $this;
    }

    public function getCreatedAt(): ?Carbon
    {
        return $this->createdAt;
    }

    public function isClick(): bool
    {
        return $this->type === self::TYPE_CLICK;
    }

    public function isType(): bool
    {
        return $this->type === self::TYPE_TYPE;
    }

    public function isWait(): bool
    {
        return $this->type === self::TYPE_WAIT;
    }

    public function isExtract(): bool
    {
        return $this->type === self::TYPE_EXTRACT;
    }

    public function isNavigate(): bool
    {
        return $this->type === self::TYPE_NAVIGATE;
    }

    public function isScreenshot(): bool
    {
        return $this->type === self::TYPE_SCREENSHOT;
    }

    public function toArray(): array
    {
        return [
            'command_id' => $this->commandId,
            'type' => $this->type,
            'payload' => $this->payload,
            'created_at' => $this->createdAt?->toDateTimeString(),
        ];
    }

    public function toText(): string
    {
        $text = "【Browser Command】\n";
        $text .= "Command ID: {$this->commandId}\n";
        $text .= "Type: {$this->type}\n";

        if (!empty($this->payload)) {
            $text .= "Payload:\n";
            foreach ($this->payload as $key => $value) {
                $text .= "  {$key}: " . (is_array($value) ? json_encode($value) : $value) . "\n";
            }
        }

        $text .= "Created at: {$this->createdAt?->toDateTimeString()}\n";
        return $text;
    }
}
