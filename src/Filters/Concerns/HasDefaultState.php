<?php

declare(strict_types=1);

namespace Sylament\Tables\Filters\Concerns;

trait HasDefaultState
{
    protected mixed $defaultState = null;

    /**
     * @internal memo: the developer's own chain set the default, after configure() returned
     */
    protected bool $isDefaultByCaller = false;

    public function default(mixed $state = true): static
    {
        $this->defaultState = $state;
        $this->isDefaultByCaller = $this->isConfigured;

        return $this;
    }

    public function getDefaultState(): mixed
    {
        return $this->evaluate($this->defaultState);
    }
}
