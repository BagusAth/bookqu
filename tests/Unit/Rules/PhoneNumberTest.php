<?php

declare(strict_types=1);

namespace Tests\Unit\Rules;

use App\Rules\PhoneNumber;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** BQ-191: one rule for every WhatsApp or phone number that is saved (FR-BOOKING-004). */
class PhoneNumberTest extends TestCase
{
    /** @return array<string, array{mixed, bool}> */
    public static function numbers(): array
    {
        return [
            'ten digits' => ['0812345678', true],
            'fifteen digits' => ['081234567890123', true],
            'country code, spaces and dashes' => ['+62 812-3456-7890', true],
            'nine digits' => ['081234567', false],
            'sixteen digits' => ['0812345678901234', false],
            'letters' => ['abcdefghij', false],
            'letters between digits' => ['0812x3456789', false],
            'two separators in a row' => ['0812--345678', false],
            'plus in the middle' => ['0812+3456789', false],
            'longer than the column' => ['0 8 1 2 3 4 5 6 7 8 9 0', false],
            'line break at the end' => ["081234567890\n", false],
            'not text' => [['081234567890'], false],
        ];
    }

    #[DataProvider('numbers')]
    public function test_a_number_needs_ten_to_fifteen_digits(mixed $number, bool $accepted): void
    {
        $validator = Validator::make(['nomorhp' => $number], ['nomorhp' => [new PhoneNumber]]);

        $this->assertSame($accepted, $validator->passes());
        $this->assertSame($accepted ? '' : PhoneNumber::MESSAGE, $validator->errors()->first('nomorhp'));
    }

    /** @return array<string, array{string, string}> */
    public static function typedNumbers(): array
    {
        return [
            'country code' => ['+62 812-3456-7890', '081234567890'],
            'country code without plus' => ['6281234567890', '081234567890'],
            'without a leading zero' => ['81234567890', '081234567890'],
            'brackets and dots' => ['(0812) 345.67890', '081234567890'],
            'foreign number stays foreign' => ['+65 8123 4567', '+65 8123 4567'],
            'text stays for the rule to refuse' => [' 0812 abc ', '0812 abc'],
            'only zeros' => ['000', ''],
        ];
    }

    #[DataProvider('typedNumbers')]
    public function test_an_account_number_is_stored_in_the_local_form(string $typed, string $stored): void
    {
        $this->assertSame($stored, PhoneNumber::local($typed));
    }
}
