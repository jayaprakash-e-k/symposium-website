<?php

namespace Tests\Unit;

use App\Enums\PhoneFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneFormatTest extends TestCase
{
    /**
     * @return array<string, array{PhoneFormat, string, bool}>
     */
    public static function numbers(): array
    {
        return [
            'indian mobile' => [PhoneFormat::IndianMobile, '9876543210', true],
            'indian mobile starting with 5' => [PhoneFormat::IndianMobile, '5876543210', false],
            'indian mobile too short' => [PhoneFormat::IndianMobile, '987654321', false],
            'indian mobile with country code' => [PhoneFormat::IndianMobile, '+919876543210', false],
            'international e164' => [PhoneFormat::International, '+447911123456', true],
            'international without plus' => [PhoneFormat::International, '447911123456', true],
            'international leading zero' => [PhoneFormat::International, '+0447911123456', false],
            'international letters' => [PhoneFormat::International, '+44abc123456', false],
            'any with spaces' => [PhoneFormat::Any, '+1 555 010 2030', true],
            'any with dashes' => [PhoneFormat::Any, '044-2345-6789', true],
            'any trailing dash' => [PhoneFormat::Any, '044-2345-', false],
            'any too short' => [PhoneFormat::Any, '12345', false],
        ];
    }

    #[DataProvider('numbers')]
    public function test_patterns_accept_only_valid_numbers(PhoneFormat $format, string $number, bool $valid): void
    {
        $this->assertSame($valid, preg_match($format->pattern(), $number) === 1);
    }

    public function test_html_pattern_is_the_regex_without_delimiters_or_anchors(): void
    {
        foreach (PhoneFormat::cases() as $format) {
            $this->assertSame($format->pattern(), '/^'.$format->htmlPattern().'$/');
        }
    }

    public function test_placeholders_match_their_own_format(): void
    {
        foreach (PhoneFormat::cases() as $format) {
            $this->assertMatchesRegularExpression($format->pattern(), $format->placeholder(), $format->name);
        }
    }
}
