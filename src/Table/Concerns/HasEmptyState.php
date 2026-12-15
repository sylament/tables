<?php

declare(strict_types=1);

namespace Sylament\Tables\Table\Concerns;

use BackedEnum;
use Closure;
use InvalidArgumentException;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Support\Twig\Template;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\wrap;

trait HasEmptyState
{
    protected Markup|Template|Closure|null $emptyState = null;

    /**
     * @var list<Action|ActionGroup>
     */
    protected array $emptyStateActions = [];

    protected string|Markup|Template|TranslatableInterface|Closure|null $emptyStateHeading = null;

    protected string|Markup|Template|TranslatableInterface|Closure|null $emptyStateDescription = null;

    protected string|BackedEnum|Markup|Template|Closure|null $emptyStateIcon = null;

    /**
     * The whole-block escape hatch: set, it replaces the icon, heading,
     * description and actions rather than joining them.
     */
    public function emptyState(Markup|Template|Closure|null $emptyState): static
    {
        $this->emptyState = $emptyState;

        return $this;
    }

    /**
     * @param array<Action|ActionGroup>|ActionGroup $actions
     */
    public function emptyStateActions(array|ActionGroup $actions, bool $shouldOverwriteExistingActions = false): static
    {
        $existingActions = $this->emptyStateActions;
        $this->emptyStateActions = [];

        foreach ($existingActions as $existingAction) {
            $this->removeCachedActions($existingAction instanceof ActionGroup
                ? $existingAction->getFlatActions()
                : [$existingAction]);
        }

        return $this->pushEmptyStateActions($actions, $shouldOverwriteExistingActions);
    }

    /**
     * @param array<Action|ActionGroup>|ActionGroup $actions
     *
     * @throws InvalidArgumentException when a member is neither an action nor a group
     */
    public function pushEmptyStateActions(array|ActionGroup $actions, bool $shouldOverwriteExistingActions = false): static
    {
        foreach (wrap($actions) as $action) {
            if ($action instanceof ActionGroup) {
                $action->table($this);

                foreach ($action->getFlatActions() as $flatAction) {
                    $this->cacheAction($flatAction, $shouldOverwriteExistingActions);
                }
            } elseif ($action instanceof Action) {
                $action->table($this);

                $this->cacheAction($action, $shouldOverwriteExistingActions);
            } else {
                throw new InvalidArgumentException(sprintf('Table empty state actions must be an instance of [%s] or [%s], got [%s].', Action::class, ActionGroup::class, get_debug_type($action)));
            }

            $this->emptyStateActions[] = $action;
        }

        return $this;
    }

    public function emptyStateHeading(string|Markup|Template|TranslatableInterface|Closure|null $heading): static
    {
        $this->emptyStateHeading = $heading;

        return $this;
    }

    public function emptyStateDescription(string|Markup|Template|TranslatableInterface|Closure|null $description): static
    {
        $this->emptyStateDescription = $description;

        return $this;
    }

    public function emptyStateIcon(string|BackedEnum|Markup|Template|Closure|null $icon): static
    {
        $this->emptyStateIcon = $icon;

        return $this;
    }

    public function getEmptyState(): ?Markup
    {
        return $this->renderTemplate($this->evaluate($this->emptyState));
    }

    /**
     * The registered set, unfiltered — the template drops the hidden ones at
     * render, the way Filament's blade does.
     *
     * @return list<Action|ActionGroup>
     */
    public function getEmptyStateActions(): array
    {
        return $this->emptyStateActions;
    }

    public function getEmptyStateHeading(): string|Markup
    {
        $heading = $this->evaluate($this->emptyStateHeading) ?? new TranslatableMessage('table.empty.heading', ['model' => $this->getPluralRecordLabel()], 'sylament-tables');

        return $this->translateText($this->renderTemplate($heading));
    }

    public function getEmptyStateDescription(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->emptyStateDescription)));
    }

    public function getEmptyStateIcon(): string|BackedEnum|Markup|null
    {
        return $this->renderTemplate($this->evaluate($this->emptyStateIcon));
    }
}
