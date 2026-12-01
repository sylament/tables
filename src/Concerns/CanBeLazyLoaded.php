<?php

declare(strict_types=1);

namespace Sylament\Tables\Concerns;

use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

trait CanBeLazyLoaded
{
    /**
     * Whether the lazy-loaded window has closed. A transient render mode rather
     * than browsing state, so it carries no URL mapping and no session half; it
     * mutates only through {@see loadTable()}.
     */
    #[LiveProp]
    public bool $isTableLoaded = false;

    #[LiveAction]
    public function loadTable(): void
    {
        $this->isTableLoaded = true;
    }

    /**
     * Re-gated by the definition on every read, so a table that is no longer
     * lazy loaded loads at once whatever the flag says.
     */
    public function isTableLoaded(): bool
    {
        if (!$this->getTable()->isLazyLoaded()) {
            return true;
        }

        return $this->isTableLoaded;
    }
}
