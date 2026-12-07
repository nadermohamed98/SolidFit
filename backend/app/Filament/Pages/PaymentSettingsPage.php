<?php

namespace App\Filament\Pages;

use App\Settings\PaymentSettings;
use BackedEnum;
use Filament\Actions\Action;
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

/** Where members send InstaPay transfers and how long they wait for review. Super-admin only. */
class PaymentSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?string $slug = 'payment-settings';

    protected static ?int $navigationSort = 3;

    public ?array $data = [];

    private const FIELDS = [
        'instapay_enabled', 'instapay_address', 'instapay_phone', 'account_name', 'instapay_link',
        'review_hours', 'instructions_en', 'instructions_ar',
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
        return __('admin.payment_settings.title');
    }

    public function getTitle(): string
    {
        return __('admin.payment_settings.title');
    }

    public function mount(): void
    {
        $s = app(PaymentSettings::class);
        $this->form->fill(collect(self::FIELDS)->mapWithKeys(fn ($f) => [$f => $s->{$f}])->all());
    }

    public function form(Schema $schema): Schema
    {
        $t = fn (string $key) => __("admin.payment_settings.{$key}");

        return $schema
            ->statePath('data')
            ->components([
                Toggle::make('instapay_enabled')->label($t('enabled'))->helperText($t('enabled_help')),
                Section::make($t('receiving'))->description($t('receiving_help'))->schema([
                    Grid::make(2)->schema([
                        TextInput::make('instapay_address')->label($t('instapay_address'))->placeholder('solidfit@instapay')->maxLength(100),
                        TextInput::make('instapay_phone')->label($t('instapay_phone'))->tel()->placeholder('01XXXXXXXXX')->maxLength(20),
                        TextInput::make('account_name')->label($t('account_name'))->maxLength(100),
                        TextInput::make('instapay_link')->label($t('instapay_link'))->url()->placeholder('https://ipn.eg/S/…')->maxLength(255),
                    ]),
                ]),
                Section::make($t('review'))->schema([
                    TextInput::make('review_hours')->label($t('review_hours'))->numeric()->integer()->required()->minValue(1)->maxValue(72),
                ]),
                Section::make($t('instructions'))->collapsible()->schema([
                    Grid::make(2)->schema([
                        Textarea::make('instructions_en')->label($t('instructions_en'))->rows(3)->maxLength(1000),
                        Textarea::make('instructions_ar')->label($t('instructions_ar'))->rows(3)->maxLength(1000)->extraAttributes(['dir' => 'rtl']),
                    ]),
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
        if (($data['instapay_enabled'] ?? false) && blank($data['instapay_address'] ?? null) && blank($data['instapay_phone'] ?? null)) {
            throw ValidationException::withMessages(['data.instapay_address' => __('admin.payment_settings.need_target')]);
        }

        $s = app(PaymentSettings::class);
        foreach (self::FIELDS as $field) {
            $value = $data[$field] ?? null;
            $s->{$field} = match (true) {
                $field === 'instapay_enabled' => (bool) $value,
                $field === 'review_hours' => (int) $value,
                default => filled($value) ? trim((string) $value) : null,
            };
        }
        $s->save();

        Notification::make()->title(__('admin.payment_settings.saved'))->success()->send();
    }
}
