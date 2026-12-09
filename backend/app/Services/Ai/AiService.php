<?php

namespace App\Services\Ai;

use App\Models\AiUsage;
use App\Models\User;
use App\Services\Team\TeamContext;
use App\Settings\AiSettings;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Schema\ObjectSchema;
use Prism\Prism\Schema\StringSchema;
use Prism\Prism\ValueObjects\Media\Image;
use Prism\Prism\ValueObjects\Messages\AssistantMessage;
use Prism\Prism\ValueObjects\Messages\SystemMessage;
use Prism\Prism\ValueObjects\Messages\UserMessage;
use Prism\Prism\ValueObjects\Usage;
use Throwable;

/**
 * The single entry point for AI calls. Reads the global AiSettings on every call, so a model switch in the
 * admin panel applies to all users immediately, and logs every call (tokens, estimated cost) to ai_usage.
 */
class AiService
{
    public function __construct(private AiSettings $settings) {}

    public function provider(): string
    {
        return $this->settings->provider;
    }

    public function model(): string
    {
        return $this->settings->model;
    }

    /**
     * Ask for JSON matching $schema.
     *
     * @param  string  $system  stable instructions + reference data (cached by providers that support it)
     * @param  string  $prompt  the per-request part
     * @return array<string, mixed>
     */
    public function structured(string $feature, ?User $user, string $system, string $prompt, ObjectSchema $schema): array
    {
        $s = $this->settings;
        $key = $s->keyFor($s->provider);
        if (blank($key)) {
            $this->log($feature, $user, null, 0, false, 'missing_api_key');
            throw new AiException("No API key is set for provider [{$s->provider}].");
        }

        $systemMessage = new SystemMessage($system);
        if ($s->provider === 'anthropic') {
            // The system prompt holds the instructions and the full food catalog, which is the same for every user,
            // so it is marked for prompt caching.
            $systemMessage = $systemMessage->withProviderOptions(['cacheType' => 'ephemeral']);
        }

        $request = Prism::structured()
            ->using($s->provider, $s->model, ['api_key' => $key])
            ->withSystemPrompt($systemMessage)
            ->withPrompt($prompt)
            ->withSchema($schema)
            ->withMaxTokens($s->max_tokens)
            ->withClientOptions(['timeout' => $s->timeout_seconds])
            ->withClientRetry(2, 2000);

        if ($s->provider === 'anthropic') {
            $request = $request->withProviderOptions(['effort' => $s->effort]);
        } elseif ($s->temperature !== null) {
            $request = $request->usingTemperature($s->temperature);
        }

        $started = hrtime(true);
        try {
            $response = $request->asStructured();
        } catch (Throwable $e) {
            $this->log($feature, $user, null, $this->elapsedMs($started), false, $e->getMessage());
            throw new AiException('AI request failed: '.$e->getMessage(), previous: $e);
        }

        $elapsed = $this->elapsedMs($started);

        if ($response->finishReason === FinishReason::Refusal) {
            $this->log($feature, $user, $response->usage, $elapsed, false, 'refusal');
            throw new AiException('The model declined the request.');
        }
        if ($response->finishReason === FinishReason::Length) {
            $this->log($feature, $user, $response->usage, $elapsed, false, 'max_tokens');
            throw new AiException('The response was cut off (max tokens reached).');
        }
        if (! is_array($response->structured) || $response->structured === []) {
            $this->log($feature, $user, $response->usage, $elapsed, false, 'invalid_json');
            throw new AiException('The model did not return valid JSON.');
        }

        $this->log($feature, $user, $response->usage, $elapsed, true);

        return $response->structured;
    }

    /**
     * A free-text reply in a conversation (coach chat).
     *
     * @param  array<int, array{role: 'user'|'assistant', content: string}>  $messages  oldest first, ending with the user's turn
     */
    public function chat(string $feature, ?User $user, string $system, array $messages, int $maxTokens = 1200): string
    {
        $s = $this->settings;
        $key = $this->keyOrFail($feature, $user, $s->provider);

        $request = Prism::text()
            ->using($s->provider, $s->model, ['api_key' => $key])
            ->withSystemPrompt($system)
            ->withMessages(array_map(
                fn (array $m) => $m['role'] === 'assistant' ? new AssistantMessage($m['content']) : new UserMessage($m['content']),
                $messages,
            ))
            ->withMaxTokens(min($maxTokens, $s->max_tokens))
            ->withClientOptions(['timeout' => min($s->timeout_seconds, 90)])
            ->withClientRetry(1, 1000);

        if ($s->provider === 'anthropic') {
            $request = $request->withProviderOptions(['effort' => 'low']);
        } elseif ($s->temperature !== null) {
            $request = $request->usingTemperature($s->temperature);
        }

        $started = hrtime(true);
        try {
            $response = $request->asText();
        } catch (Throwable $e) {
            $this->log($feature, $user, null, $this->elapsedMs($started), false, $e->getMessage());
            throw new AiException('AI request failed: '.$e->getMessage(), previous: $e);
        }

        $text = trim($response->text);
        if ($text === '' || $response->finishReason === FinishReason::Refusal) {
            $this->log($feature, $user, $response->usage, $this->elapsedMs($started), false, 'empty_reply');
            throw new AiException('The model returned no answer.');
        }

        $this->log($feature, $user, $response->usage, $this->elapsedMs($started), true);

        return $text;
    }

    /** True when a photo-reading model and its key are set up in the admin panel. */
    public function canReadImages(): bool
    {
        return $this->settings->visionReady();
    }

    /**
     * Read an image (e.g. an InBody report) with the separate photo model and return JSON matching $schema.
     * The image is sent to the provider and not kept anywhere.
     *
     * @return array<string, mixed>
     */
    public function readImage(string $feature, ?User $user, string $bytes, string $mime, string $instructions, ObjectSchema $schema): array
    {
        $s = $this->settings;
        $model = [$s->vision_provider, $s->vision_model, $s->vision_input_price_per_mtok, $s->vision_output_price_per_mtok];
        if (! $s->visionReady()) {
            $this->log($feature, $user, null, 0, false, 'vision_not_configured', $model);
            throw new AiException('No photo-reading model is set up.');
        }

        $request = Prism::structured()
            ->using($s->vision_provider, $s->vision_model, ['api_key' => $s->keyFor($s->vision_provider)])
            ->withMessages([new UserMessage($instructions, [Image::fromRawContent($bytes, $mime)])])
            ->withSchema($schema)
            ->withMaxTokens(2000)
            ->withClientOptions(['timeout' => 90])
            ->withClientRetry(1, 1000);

        $started = hrtime(true);
        try {
            $response = $request->asStructured();
        } catch (Throwable $e) {
            $this->log($feature, $user, null, $this->elapsedMs($started), false, $e->getMessage(), $model);
            throw new AiException('AI request failed: '.$e->getMessage(), previous: $e);
        }

        if (! is_array($response->structured) || $response->structured === []) {
            $this->log($feature, $user, $response->usage, $this->elapsedMs($started), false, 'invalid_json', $model);
            throw new AiException('The model did not return valid JSON.');
        }
        $this->log($feature, $user, $response->usage, $this->elapsedMs($started), true, null, $model);

        return $response->structured;
    }

    private function keyOrFail(string $feature, ?User $user, string $provider): string
    {
        $key = $this->settings->keyFor($provider);
        if (blank($key)) {
            $this->log($feature, $user, null, 0, false, 'missing_api_key');
            throw new AiException("No API key is set for provider [{$provider}].");
        }

        return $key;
    }

    /** Small request used by the admin "Test prompt" button. */
    public function ping(): string
    {
        $schema = new ObjectSchema('ping', 'Test reply', [new StringSchema('reply', 'A short greeting')], ['reply']);
        $data = $this->structured('admin_test', null, 'You are a test endpoint. Reply briefly.', 'Say hello in Arabic and English in one short sentence.', $schema);

        return (string) ($data['reply'] ?? '');
    }

    /**
     * @param  array{0: string, 1: string, 2: float, 3: float}|null  $model  provider, model, input and output price; null = main model
     */
    private function log(string $feature, ?User $user, ?Usage $usage, int $ms, bool $success, ?string $error = null, ?array $model = null): void
    {
        $in = $usage?->promptTokens ?? 0;
        $out = $usage?->completionTokens ?? 0;
        $cacheRead = $usage?->cacheReadInputTokens ?? 0;
        $cacheWrite = $usage?->cacheWriteInputTokens ?? 0;
        $s = $this->settings;
        [$provider, $modelId, $inPrice, $outPrice] = $model ?? [$s->provider, $s->model, $s->input_price_per_mtok, $s->output_price_per_mtok];

        // Cache reads cost ~0.1x and cache writes ~1.25x the input price.
        $cost = ($in * $inPrice
            + $cacheRead * $inPrice * 0.1
            + $cacheWrite * $inPrice * 1.25
            + $out * $outPrice) / 1_000_000;

        $billTo = app(TeamContext::class)->billTo();

        AiUsage::create([
            'user_id' => $user?->id,
            // Set when a coach acts on a player: the AI cost belongs to the coach's plan.
            'billed_to_user_id' => $billTo && $billTo->id !== $user?->id ? $billTo->id : null,
            'feature' => $feature,
            'provider' => $provider,
            'model' => $modelId,
            'input_tokens' => $in,
            'output_tokens' => $out,
            'cache_read_tokens' => $cacheRead,
            'cache_write_tokens' => $cacheWrite,
            'cost_usd' => round($cost, 6),
            'duration_ms' => $ms,
            'success' => $success,
            'error' => $error ? mb_substr($error, 0, 500) : null,
        ]);
    }

    private function elapsedMs(int $started): int
    {
        return (int) ((hrtime(true) - $started) / 1_000_000);
    }
}
