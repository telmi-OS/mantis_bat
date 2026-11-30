<?php

declare(strict_types=1);

namespace MantisBat\CrmCore;

use DateTimeImmutable;
use DateTimeZone;
use JsonException;
use RuntimeException;
use stdClass;

final class CrmError extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $kind,
        string $message,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }
}

final class Input
{
    // ISO 4217 list one, published by the maintenance agency SIX on 2026-09-17.
    private const CURRENCIES =
        'AED AFN ALL AMD AOA ARS AUD AWG AZN BAM BBD BDT BHD BIF BMD BND BOB BOV BRL BSD BTN BWP BYN BZD '
        . 'CAD CDF CHE CHF CHW CLF CLP CNY COP COU CRC CUP CVE CZK DJF DKK DOP DZD EGP ERN ETB EUR FJD FKP '
        . 'GBP GEL GHS GIP GMD GNF GTQ GYD HKD HNL HTG HUF IDR ILS INR IQD IRR ISK JMD JOD JPY KES KGS KHR '
        . 'KMF KPW KRW KWD KYD KZT LAK LBP LKR LRD LSL LYD MAD MDL MGA MKD MMK MNT MOP MRU MUR MVR MWK MXN '
        . 'MXV MYR MZN NAD NGN NIO NOK NPR NZD OMR PAB PEN PGK PHP PKR PLN PYG QAR RON RSD RUB RWF SAR SBD '
        . 'SCR SDG SEK SGD SHP SLE SOS SRD SSP STN SVC SYP SZL THB TJS TMT TND TOP TRY TTD TWD TZS UAH UGX '
        . 'USD USN UYI UYU UYW UZS VED VES VND VUV WST XAD XAF XAG XAU XBA XBB XBC XBD XCD XCG XDR XOF XPD '
        . 'XPF XPT XSU XTS XUA XXX YER ZAR ZMW ZWG';

    public static function invalid(string $message): never
    {
        throw new CrmError(422, 'validation_error', $message);
    }

    public static function json(string $raw): stdClass
    {
        try {
            $value = json_decode($raw, false, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new CrmError(400, 'invalid_json', 'Expected a valid JSON object.');
        }
        if (!$value instanceof stdClass) {
            throw new CrmError(400, 'invalid_json', 'Expected a JSON object.');
        }
        return $value;
    }

    public static function object(mixed $value, string $label): array
    {
        if (!$value instanceof stdClass) self::invalid("$label must be an object.");
        return get_object_vars($value);
    }

    public static function keys(array $input, array $allowed): void
    {
        if (array_diff(array_keys($input), $allowed)) self::invalid('The input contains an unknown field.');
    }

    public static function list(mixed $value, string $label): array
    {
        if (!is_array($value)) self::invalid("$label must be an array.");
        return $value;
    }

    public static function string(mixed $value, string $label, int $max = 4096): string
    {
        if (!is_string($value) || strlen($value) > $max || str_contains($value, "\0")
            || preg_match('/[^\p{Z}\s]/u', $value) !== 1) {
            self::invalid("$label must be nonblank text of at most $max bytes.");
        }
        return $value;
    }

    public static function number(mixed $value, string $label, int $min, int $max): int
    {
        if (!is_int($value) || $value < $min || $value > $max) self::invalid("$label is outside its integer range.");
        return $value;
    }

    public static function id(mixed $value, ?string $prefix = null): string
    {
        if (!is_string($value) || !preg_match('/^([A-Z]{3})-([0-9]{6,12})$/D', $value, $match)
            || ($prefix !== null && $match[1] !== $prefix)
            || (int) $match[2] < 1 || sprintf('%06d', (int) $match[2]) !== $match[2]) {
            self::invalid('Invalid CRM ID.');
        }
        return $value;
    }

    public static function date(mixed $value, string $label, bool $timestamp): string
    {
        $value = self::string($value, $label, 32);
        $format = $timestamp ? 'Y-m-d\TH:i:s\Z' : 'Y-m-d';
        $date = DateTimeImmutable::createFromFormat('!' . $format, $value, new DateTimeZone('UTC'));
        if (!$date || $date->format($format) !== $value || substr($value, 0, 4) === '0000') {
            self::invalid("$label must use " . ($timestamp ? 'YYYY-MM-DDTHH:MM:SSZ.' : 'YYYY-MM-DD.'));
        }
        return $value;
    }

    public static function attributes(string $entity, mixed $raw, bool $partial): array
    {
        $fields = Model::ENTITIES[$entity][1];
        $values = self::object($raw, 'attributes');
        self::keys($values, array_keys($fields));
        foreach ($fields as $field => $rule) {
            if (!array_key_exists($field, $values)) {
                if (!$partial && $rule[1]) self::invalid("$field is required.");
                continue;
            }
            $values[$field] = self::field($field, $rule, $values[$field]);
        }
        return $values;
    }

    public static function field(string $field, array $rule, mixed $value, bool $member = false): mixed
    {
        [$type, $required] = $rule;
        if ($value === null && !$required && !$member) return null;
        switch ($type) {
            case 'money':
                $value = self::object($value, $field);
                self::keys($value, ['amount_minor', 'currency']);
                $currency = $value['currency'] ?? null;
                if (!is_int($value['amount_minor'] ?? null) || !is_string($currency)
                    || !in_array($currency, explode(' ', self::CURRENCIES), true)) {
                    self::invalid("$field requires integer amount_minor and an ISO 4217 currency code.");
                }
                return ['amount_minor' => $value['amount_minor'], 'currency' => $currency];
            case 'string_set':
                if ($member) return self::string($value, $field, 512);
                $items = self::list($value, $field);
                if (count($items) > 100) self::invalid("$field supports at most 100 values.");
                foreach ($items as $item) self::string($item, $field, 512);
                if (count(array_unique($items)) !== count($items)) self::invalid("$field contains duplicates.");
                return $items;
            case 'datetime':
            case 'date':
                return self::date($value, $field, $type === 'datetime');
            case 'enum':
                if (!in_array($value, $rule[3], true)) self::invalid("$field has an invalid value.");
                return $value;
            default:
                $value = self::string($value, $field, $type === 'text' ? 65536 : 4096);
                if ($type === 'uri' && (!preg_match('/^[a-z][a-z0-9+.-]*:[^\s]+$/iD', $value)
                    || preg_match('/[\x00-\x20\x7f]/', $value))) {
                    self::invalid("$field must be an absolute URI.");
                }
                if ($field === 'country' && !preg_match('/^[A-Z]{2}$/D', $value)) {
                    self::invalid('country must be an uppercase alpha-2 code.');
                }
                return $value;
        }
    }
}
