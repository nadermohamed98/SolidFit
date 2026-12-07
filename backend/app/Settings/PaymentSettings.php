<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/** Where members send InstaPay transfers, edited by the super-admin in /admin. */
class PaymentSettings extends Settings
{
    public bool $instapay_enabled;

    /** InstaPay payment address, e.g. solidfit@instapay. */
    public ?string $instapay_address;

    /** Mobile number linked to the receiving account (members can send to it too). */
    public ?string $instapay_phone;

    /** Name members will see on the receiving account, so they know they're paying the right person. */
    public ?string $account_name;

    /** Optional InstaPay payment link (ipn.eg/...). */
    public ?string $instapay_link;

    /** Promise shown to members: payments are reviewed within this many hours. */
    public int $review_hours;

    public ?string $instructions_en;

    public ?string $instructions_ar;

    public static function group(): string
    {
        return 'payments';
    }

    /** Ready for members: switched on and with somewhere to send money. */
    public function ready(): bool
    {
        return $this->instapay_enabled && (filled($this->instapay_address) || filled($this->instapay_phone));
    }
}
