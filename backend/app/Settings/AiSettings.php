<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * The one AI model used for every user (business rule: chosen by the super-admin, never per user).
 * Changing it applies to the next AI call immediately.
 */
class AiSettings extends Settings
{
    public const PROVIDERS = ['anthropic', 'openai', 'deepseek', 'gemini', 'openrouter'];

    public string $provider;

    public string $model;

    /** Only sent to providers that accept it; current Anthropic models reject custom temperatures. */
    public ?float $temperature;

    public int $max_tokens;

    public int $timeout_seconds;

    /** Anthropic reasoning effort: low | medium | high. */
    public string $effort;

    /** Prices in USD per million tokens, used to estimate cost in the usage log. */
    public float $input_price_per_mtok;

    public float $output_price_per_mtok;

    /** Model used only to read photos (InBody reports). It needs a provider that understands images. */
    public string $vision_provider;

    public string $vision_model;

    public float $vision_input_price_per_mtok;

    public float $vision_output_price_per_mtok;

    public ?string $anthropic_key;

    public ?string $openai_key;

    public ?string $deepseek_key;

    public ?string $gemini_key;

    public ?string $openrouter_key;

    /** Providers whose models can read images (DeepSeek's chat models can't). */
    public const VISION_PROVIDERS = ['gemini', 'openai', 'anthropic', 'openrouter'];

    public function visionReady(): bool
    {
        return in_array($this->vision_provider, self::VISION_PROVIDERS, true)
            && filled($this->vision_model)
            && filled($this->keyFor($this->vision_provider));
    }

    public static function group(): string
    {
        return 'ai';
    }

    public static function encrypted(): array
    {
        return ['anthropic_key', 'openai_key', 'deepseek_key', 'gemini_key', 'openrouter_key'];
    }

    public function keyFor(string $provider): ?string
    {
        return match ($provider) {
            'anthropic' => $this->anthropic_key,
            'openai' => $this->openai_key,
            'deepseek' => $this->deepseek_key,
            'gemini' => $this->gemini_key,
            'openrouter' => $this->openrouter_key,
            default => null,
        };
    }
}
