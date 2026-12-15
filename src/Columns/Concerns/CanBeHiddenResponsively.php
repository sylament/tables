<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns\Concerns;

use Closure;
use InvalidArgumentException;

trait CanBeHiddenResponsively
{
    protected string|Closure|null $hiddenFrom = null;

    protected string|Closure|null $visibleFrom = null;

    public function hiddenFrom(string|Closure|null $breakpoint): static
    {
        $this->hiddenFrom = $breakpoint;

        return $this;
    }

    public function visibleFrom(string|Closure|null $breakpoint): static
    {
        $this->visibleFrom = $breakpoint;

        return $this;
    }

    public function getHiddenFrom(): ?string
    {
        return $this->validateBreakpoint($this->evaluate($this->hiddenFrom));
    }

    public function getVisibleFrom(): ?string
    {
        return $this->validateBreakpoint($this->evaluate($this->visibleFrom));
    }

    private function validateBreakpoint(?string $breakpoint): ?string
    {
        if ($breakpoint !== null && !in_array($breakpoint, ['sm', 'md', 'lg', 'xl', '2xl'], true)) {
            throw new InvalidArgumentException(sprintf('The [%s] column cannot be hidden or shown from [%s]: use sm, md, lg, xl or 2xl.', $this->getName(), $breakpoint));
        }

        return $breakpoint;
    }
}
