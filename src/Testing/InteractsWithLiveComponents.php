<?php

declare(strict_types=1);

namespace Sylament\Tables\Testing;

use Sylament\Actions\Testing\InteractsWithLiveComponents as BaseInteractsWithLiveComponents;

/**
 * For a `KernelTestCase`, as UX's trait is.
 *
 * @template TTestable of Testable = Testable
 */
trait InteractsWithLiveComponents
{
    /** @use BaseInteractsWithLiveComponents<TTestable> */
    use BaseInteractsWithLiveComponents;

    /**
     * @return class-string<TTestable>
     */
    protected function getTestableClass(): string
    {
        return Testable::class;
    }
}
