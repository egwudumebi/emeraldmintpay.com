<?php

namespace App\Services\AccountDetails;

use App\Models\AccountDetail;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Issues account numbers in house, under the routing number the bank holds.
 *
 * The routing number, wire routing number, SWIFT code, bank name and address
 * are the institution's own and come from configuration: a routing number is
 * assigned by the American Bankers Association to a chartered institution and
 * cannot be generated. Until a valid one is configured nothing is issued, so
 * the request stays pending rather than showing numbers that cannot receive money.
 *
 * Account numbers are the bank's to allocate: the configured prefix (the range
 * reserved for this platform), the customer's id zero-padded to a fixed length,
 * and a Luhn check digit that catches mistyped numbers.
 */
class InHouseAccountDetailsProvider implements AccountDetailsProvider
{
    /**
     * @param  array{bank_name?: ?string, bank_address?: ?string, routing_number?: ?string, wire_routing_number?: ?string, swift_code?: ?string, account_number_prefix?: ?string, account_number_length?: int|string|null}  $settings
     */
    public function __construct(private array $settings) {}

    public function key(): string
    {
        return AccountDetail::IN_HOUSE;
    }

    public function issue(User $user): ?IssuedAccountDetails
    {
        $routing = $this->digits($this->settings['routing_number'] ?? null);
        $wireRouting = $this->digits($this->settings['wire_routing_number'] ?? null) ?: $routing;
        $bankName = trim((string) ($this->settings['bank_name'] ?? ''));

        if (! self::isValidRoutingNumber($routing) || ! self::isValidRoutingNumber($wireRouting) || $bankName === '') {
            Log::warning('In-house account details are not configured; the request stays pending.', [
                'user_id' => $user->id,
            ]);

            return null;
        }

        return new IssuedAccountDetails(
            providerReference: 'acct_'.$user->id,
            bankName: $bankName,
            bankAddress: filled($this->settings['bank_address'] ?? null) ? (string) $this->settings['bank_address'] : null,
            accountNumber: $this->accountNumberFor($user),
            achRoutingNumber: $routing,
            wireRoutingNumber: $wireRouting,
            swiftCode: filled($this->settings['swift_code'] ?? null) ? strtoupper((string) $this->settings['swift_code']) : null,
        );
    }

    /**
     * The customer's account number: prefix, zero-padded id, then a Luhn check digit.
     */
    public function accountNumberFor(User $user): string
    {
        $prefix = $this->digits($this->settings['account_number_prefix'] ?? null);
        $length = max(8, min(17, (int) ($this->settings['account_number_length'] ?? 10)));
        $bodyLength = $length - 1;
        $serial = (string) $user->id;

        if (strlen($prefix) + strlen($serial) > $bodyLength) {
            throw new \OverflowException('The account number range is full. Raise ACCOUNT_NUMBER_LENGTH or allocate a new prefix.');
        }

        $body = $prefix.str_pad($serial, $bodyLength - strlen($prefix), '0', STR_PAD_LEFT);

        return $body.self::luhnCheckDigit($body);
    }

    /**
     * ABA routing number check: nine digits whose 3-7-1 weighted sum is a multiple of ten.
     */
    public static function isValidRoutingNumber(?string $routing): bool
    {
        if ($routing === null || preg_match('/^\d{9}$/', $routing) !== 1 || $routing === '000000000') {
            return false;
        }

        $weights = [3, 7, 1, 3, 7, 1, 3, 7, 1];
        $sum = 0;

        foreach (str_split($routing) as $index => $digit) {
            $sum += (int) $digit * $weights[$index];
        }

        return $sum % 10 === 0;
    }

    public static function luhnCheckDigit(string $digits): string
    {
        $sum = 0;
        $double = true;

        for ($index = strlen($digits) - 1; $index >= 0; $index--) {
            $value = (int) $digits[$index];

            if ($double) {
                $value *= 2;
                $value = $value > 9 ? $value - 9 : $value;
            }

            $sum += $value;
            $double = ! $double;
        }

        return (string) ((10 - $sum % 10) % 10);
    }

    private function digits(mixed $value): string
    {
        return (string) preg_replace('/\D+/', '', (string) $value);
    }
}
