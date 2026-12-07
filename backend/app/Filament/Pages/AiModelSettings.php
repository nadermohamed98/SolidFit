<?php

namespace App\Filament\Pages;

use App\Services\Ai\AiService;
use App\Settings\AiSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Throwable;

/**
 * The super-admin's control over the one AI model every member gets. Changes apply to the next AI call.
 */
class AiModelSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCpuChip;

    protected static ?string $slug = 'ai-model';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    private const KEY_FIELDS = [
        'anthropic_key' => 'Anthropic', 'openai_key' => 'OpenAI', 'deepseek_key' => 'DeepSeek',
        'gemini_key' => 'Gemini', 'openrouter_key' => 'OpenRouter',
    ];

    private const FIELDS = [
        'provider', 'model', 'effort', 'max_tokens', 'timeout_seconds', 'input_price_per_mtok', 'output_price_per_mtok',
        'vision_provider', 'vision_model', 'vision_input_price_per_mtok', 'vision_output_price_per_mtok',
    ];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.ai.title');
    }

    public function getTitle(): string
    {
        return __('admin.ai.title');
    }

    public function mount(): void
    {
        $s = app(AiSettings::class);
        // API keys are never sent to the browser; an empty key field means "keep the saved key".
        $this->form->fill([
            ...collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => $s->{$f}])->all(),
            'temperature' => $s->temperature,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $s = app(AiSettings::class);
        $keys = collect(self::KEY_FIELDS)->map(fn (string $provider, string $field) => TextInput::make($field)
            ->label(__('admin.ai.key', ['provider' => $provider]))
            ->password()
            ->revealable()
            ->autocomplete('new-password')
            ->placeholder(filled($s->{$field}) ? __('admin.common.saved_secret') : __('admin.common.not_set')))
            ->values()
            ->all();

        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('admin.ai.model_section'))
                    ->description(__('admin.ai.model_help'))
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('provider')
                                ->label(__('admin.ai.provider'))
                                ->options([
                                    'anthropic' => 'Anthropic (Claude)',
                                    'openai' => 'OpenAI',
                                    'deepseek' => 'DeepSeek',
                                    'gemini' => 'Google Gemini',
                                    'openrouter' => 'OpenRouter',
                                ])
                                ->required()
                                ->live(),
                            TextInput::make('model')
                                ->label(__('admin.ai.model'))
                                ->required()
                                ->datalist(['claude-haiku-5-5', 'claude-sonnet-5-5', 'claude-opus-5-5'])
                                ->helperText(__('admin.ai.model_hint')),
                            Select::make('effort')
                                ->label(__('admin.ai.effort'))
                                ->options(['low' => __('admin.ai.effort_low'), 'medium' => __('admin.ai.effort_medium'), 'high' => __('admin.ai.effort_high')])
                                ->required()
                                ->visible(fn ($get) => $get('provider') === 'anthropic')
                                ->helperText(__('admin.ai.effort_hint')),
                            TextInput::make('temperature')
                                ->label(__('admin.ai.temperature'))
                                ->numeric()->minValue(0)->maxValue(2)->step(0.1)
                                ->visible(fn ($get) => $get('provider') !== 'anthropic')
                                ->helperText(__('admin.ai.temperature_hint')),
                            TextInput::make('max_tokens')->label(__('admin.ai.max_tokens'))->numeric()->required()->minValue(1000)->maxValue(64000),
                            TextInput::make('timeout_seconds')->label(__('admin.ai.timeout'))->numeric()->required()->minValue(30)->maxValue(600),
                        ]),
                    ]),
                Section::make(__('admin.ai.cost_section'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('input_price_per_mtok')->label(__('admin.ai.input_price'))->numeric()->required()->minValue(0),
                            TextInput::make('output_price_per_mtok')->label(__('admin.ai.output_price'))->numeric()->required()->minValue(0),
                        ]),
                    ]),
                Section::make(__('admin.ai.vision_section'))
                    ->description(fn () => __('admin.ai.vision_help').' '.(app(AiSettings::class)->visionReady() ? __('admin.ai.vision_ready') : __('admin.ai.vision_missing')))
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('vision_provider')
                                ->label(__('admin.ai.provider'))
                                ->options(['gemini' => 'Google Gemini', 'openai' => 'OpenAI', 'anthropic' => 'Anthropic (Claude)', 'openrouter' => 'OpenRouter'])
                                ->required(),
                            TextInput::make('vision_model')->label(__('admin.ai.model'))->required()
                                ->datalist(['gemini-2.5-flash', 'gemini-2.5-flash-lite', 'claude-haiku-5-5']),
                            TextInput::make('vision_input_price_per_mtok')->label(__('admin.ai.input_price'))->numeric()->required()->minValue(0),
                            TextInput::make('vision_output_price_per_mtok')->label(__('admin.ai.output_price'))->numeric()->required()->minValue(0),
                        ]),
                    ]),
                Section::make(__('admin.ai.keys_section'))
                    ->description(__('admin.ai.keys_help'))
                    ->schema([Grid::make(2)->schema($keys)]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('admin.common.save'))->submit('save')->keyBindings(['mod+s']),
                        Action::make('test')
                            ->label(__('admin.ai.test'))
                            ->color('gray')
                            ->icon(Heroicon::OutlinedBolt)
                            ->action('testPrompt'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $s = app(AiSettings::class);

        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $s->{$field} = is_numeric($data[$field]) && ! in_array($field, ['model', 'vision_model'], true) ? $data[$field] + 0 : $data[$field];
            }
        }
        $s->temperature = filled($data['temperature'] ?? null) ? (float) $data['temperature'] : null;
        $s->model = trim($s->model);
        $s->vision_model = trim($s->vision_model);

        foreach (array_keys(self::KEY_FIELDS) as $field) {
            if (filled($data[$field] ?? null)) {
                $s->{$field} = trim($data[$field]);
            }
        }

        $s->save();
        $this->form->fill([...$data, ...array_fill_keys(array_keys(self::KEY_FIELDS), null)]);

        Notification::make()
            ->title(__('admin.ai.saved'))
            ->body(__('admin.ai.saved_body', ['provider' => $s->provider, 'model' => $s->model]))
            ->success()
            ->send();
    }

    public function testPrompt(AiService $ai): void
    {
        try {
            $reply = $ai->ping();
            Notification::make()->title(__('admin.ai.test_ok'))->body($reply)->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title(__('admin.ai.test_failed'))->body(mb_substr($e->getMessage(), 0, 300))->danger()->persistent()->send();
        }
    }
}
