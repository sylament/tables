<?php

declare(strict_types=1);

namespace Sylament\Tables\Translation;

use LogicException;
use MessageFormatter;

/**
 * One number per plural category a locale gives an integer, for the server to render a count text in each category
 * that the browser then picks by `Intl.PluralRules`.
 *
 * @internal
 */
class PluralSamples
{
    private const string CATEGORIES = '{n, plural, zero {zero} one {one} two {two} few {few} many {many} other {other}}';

    private const array ORDER = ['zero', 'one', 'two', 'few', 'many', 'other'];

    /**
     * The non-integer that stands for `other` where no integer reaches it (Polish, Russian), so the browser's fallback is never empty.
     */
    private const float FRACTION = 1.5;

    /**
     * @var array<string, array<string, int|float>>
     */
    private array $samples = [];

    /**
     * Each category's smallest sample ≥ 2 (≥ 1 for `one`), else its smallest, scanning 0 to 200 and the powers of ten to 10⁹, since French `many` first holds a million.
     *
     * @return array<string, int|float> category → sample, in CLDR's category order
     */
    public function forLocale(string $locale): array
    {
        return $this->samples[$locale] ??= $this->scan($locale);
    }

    /**
     * @return array<string, int|float>
     */
    private function scan(string $locale): array
    {
        $formatter = new MessageFormatter($locale, self::CATEGORIES);
        $members = [];

        foreach ([...range(0, 200), ...array_map(static fn (int $exponent): int => 10 ** $exponent, range(3, 9))] as $number) {
            $category = $formatter->format(['n' => $number]);

            if ($category === false) {
                throw new LogicException(sprintf('MessageFormatter could not select a plural category for %d in the "%s" locale: %s', $number, $locale, $formatter->getErrorMessage()));
            }

            $members[$category][] = $number;
        }

        $samples = [];

        foreach (self::ORDER as $category) {
            if (isset($members[$category])) {
                $floor = $category === 'one' ? 1 : 2;
                $samples[$category] = array_find($members[$category], static fn (int $number): bool => $number >= $floor) ?? $members[$category][0];
            }
        }

        $samples['other'] ??= self::FRACTION;

        return $samples;
    }
}
