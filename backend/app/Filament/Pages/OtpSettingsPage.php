<?php

namespace App\Filament\Pages;

use App\Settings\OtpSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;

/** How login codes are delivered (SMS / WhatsApp providers and their credentials). Super-admin only. */
class OtpSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static ?string $slug = 'otp';

    protected static ?int $navigationSort = 2;

    public ?array $data = [];

    /** Secrets: never sent to the browser; an empty field keeps the saved value. */
    private const SECRETS = ['twilio_token', 'whatsapp_cloud_token'];

    private const FIELDS = [
        'sms_enabled', 'whatsapp_enabled', 'sms_driver', 'whatsapp_driver',
        'twilio_sid', 'twilio_sms_from', 'twilio_whatsapp_from',
        'whatsapp_cloud_phone_number_id', 'whatsapp_cloud_template',
        'http_url', 'http_method', 'http_body_template',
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
        return __('admin.otp.title');
    }

    public function getTitle(): string
    {
        return __('admin.otp.title');
    }

    public function mount(): void
    {
        $s = app(OtpSettings::class);
        $this->form->fill([
            ...collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => $s->{$f}])->all(),
            // Header names are shown; values (often API keys) are not.
            'http_headers' => array_fill_keys(array_keys($s->http_headers), ''),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $s = app(OtpSettings::class);
        $drivers = __('admin.otp.drivers');
        $secret = fn (string $field) => TextInput::make($field)
            ->label(__("admin.otp.{$field}"))
            ->password()->revealable()->autocomplete('new-password')
            ->placeholder(filled($s->{$field}) ? __('admin.common.saved_secret') : __('admin.common.not_set'));
        $uses = fn (string $driver) => fn ($get) => $get('sms_driver') === $driver || $get('whatsapp_driver') === $driver;

        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('admin.otp.channels'))
                    ->description(__('admin.otp.channels_help'))
                    ->schema([
                        Grid::make(2)->schema([
                            Toggle::make('sms_enabled')->label(__('admin.otp.sms_enabled')),
                            Toggle::make('whatsapp_enabled')->label(__('admin.otp.whatsapp_enabled')),
                            Select::make('sms_driver')->label(__('admin.otp.sms_driver'))->required()->live()
                                ->options(array_intersect_key($drivers, array_flip(['log', 'twilio', 'generic_http']))),
                            Select::make('whatsapp_driver')->label(__('admin.otp.whatsapp_driver'))->required()->live()
                                ->options(array_intersect_key($drivers, array_flip(['log', 'twilio', 'whatsapp_cloud']))),
                        ]),
                    ]),
                Section::make(__('admin.otp.twilio'))
                    ->visible($uses('twilio'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('twilio_sid')->label(__('admin.otp.twilio_sid')),
                            $secret('twilio_token'),
                            TextInput::make('twilio_sms_from')->label(__('admin.otp.twilio_sms_from')),
                            TextInput::make('twilio_whatsapp_from')->label(__('admin.otp.twilio_whatsapp_from')),
                        ]),
                    ]),
                Section::make(__('admin.otp.cloud'))
                    ->visible($uses('whatsapp_cloud'))
                    ->schema([
                        Grid::make(2)->schema([
                            $secret('whatsapp_cloud_token'),
                            TextInput::make('whatsapp_cloud_phone_number_id')->label(__('admin.otp.whatsapp_cloud_phone_number_id')),
                            TextInput::make('whatsapp_cloud_template')->label(__('admin.otp.whatsapp_cloud_template')),
                        ]),
                    ]),
                Section::make(__('admin.otp.http'))
                    ->visible($uses('generic_http'))
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('http_url')->label(__('admin.otp.http_url'))->url()->columnSpan(3),
                            Select::make('http_method')->label(__('admin.otp.http_method'))->options(['POST' => 'POST', 'GET' => 'GET'])->required(),
                        ]),
                        KeyValue::make('http_headers')
                            ->label(__('admin.otp.http_headers'))
                            ->keyLabel(__('admin.otp.header_name'))
                            ->valueLabel(__('admin.otp.header_value'))
                            ->helperText(__('admin.common.saved_secret')),
                        Textarea::make('http_body_template')->label(__('admin.otp.http_body_template'))->rows(3)->helperText(__('admin.otp.http_help')),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label(__('admin.common.save'))->submit('save')->keyBindings(['mod+s'])])]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        if (! ($data['sms_enabled'] ?? false) && ! ($data['whatsapp_enabled'] ?? false)) {
            throw ValidationException::withMessages(['data.sms_enabled' => __('admin.otp.one_channel')]);
        }

        $s = app(OtpSettings::class);
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $s->{$field} = is_string($data[$field]) ? trim($data[$field]) : $data[$field];
            }
        }
        foreach (self::SECRETS as $field) {
            if (filled($data[$field] ?? null)) {
                $s->{$field} = trim($data[$field]);
            }
        }
        // Headers: an empty value keeps the saved one; removed names are dropped.
        $headers = [];
        foreach ($data['http_headers'] ?? [] as $name => $value) {
            if (filled($name)) {
                $headers[$name] = filled($value) ? $value : ($s->http_headers[$name] ?? '');
            }
        }
        $s->http_headers = $headers;
        $s->save();

        $this->form->fill([...$data, ...array_fill_keys(self::SECRETS, null), 'http_headers' => array_fill_keys(array_keys($headers), '')]);
        Notification::make()->title(__('admin.otp.saved'))->success()->send();
    }
}
