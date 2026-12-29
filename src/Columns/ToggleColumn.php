<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns;

use Sylament\Forms\Components\Concerns\HasToggleColors;
use Sylament\Forms\Components\Concerns\HasToggleIcons;
use Sylament\Tables\Columns\Concerns\CanBeAuthorized;
use Sylament\Tables\Columns\Concerns\CanBeValidated;
use Sylament\Tables\Columns\Concerns\CanUpdateState;
use Sylament\Tables\Columns\Contracts\Editable;
use Symfony\Component\Validator\Constraints\Type;

class ToggleColumn extends Column implements Editable
{
    // Security: Authorization is opt-in. Use `authorize()` to restrict editing.

    use CanBeAuthorized;
    use CanBeValidated;
    use CanUpdateState;
    use HasToggleColors;
    use HasToggleIcons;

    protected string $template = '@SylamentTables/partials/ToggleColumn/index.html.twig';

    protected function setUp(): void
    {
        parent::setUp();

        $this->disabledClick();

        $this->constraint(new Type('bool'));
    }

    /**
     * @internal
     */
    protected function hasBooleanClientState(): bool
    {
        return true;
    }
}
