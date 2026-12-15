<?php

declare(strict_types=1);

namespace Sylament\Tables\Table\Concerns;

use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Actions\BulkAction;

trait HasActions
{
    /**
     * @var array<string, Action>
     */
    protected array $flatActions = [];

    /**
     * @var array<string, BulkAction>
     */
    protected array $flatBulkActions = [];

    public function getAction(string $name): ?Action
    {
        return $this->getFlatActions()[$name] ?? null;
    }

    public function getBulkAction(string $name): ?BulkAction
    {
        return $this->getFlatBulkActions()[$name] ?? null;
    }

    /**
     * @return array<string, Action>
     */
    public function getFlatActions(): array
    {
        return $this->flatActions;
    }

    /**
     * @return array<string, BulkAction>
     */
    public function getFlatBulkActions(): array
    {
        return $this->flatBulkActions;
    }

    public function hasAction(string $name): bool
    {
        return array_key_exists($name, $this->getFlatActions());
    }

    public function hasBulkAction(string $name): bool
    {
        return array_key_exists($name, $this->getFlatBulkActions());
    }

    /**
     * The two maps split on the class, not on `isBulk()`: an
     * `Action::make(…)->bulk()` that is no `BulkAction` lands in the record map,
     * where a bulk mount reaches it only through the resolver's fall-through.
     *
     * @throws LogicException when a `BulkAction` is made `bulk(false)`
     */
    protected function cacheAction(Action $action, bool $shouldOverwriteExistingAction = true): void
    {
        if ($action instanceof BulkAction && !$action->isBulk()) {
            throw new LogicException(sprintf('The bulk action [%s] is made bulk(false), but a BulkAction always runs on the selected records; make it an Action instead.', $action->getName()));
        }

        if (!$shouldOverwriteExistingAction) {
            if ($action instanceof BulkAction) {
                $this->flatBulkActions[$action->getName()] ??= $action;

                return;
            }

            $this->flatActions[$action->getName()] ??= $action;

            return;
        }

        if ($action instanceof BulkAction) {
            $this->flatBulkActions[$action->getName()] = $action;

            return;
        }

        $this->flatActions[$action->getName()] = $action;
    }

    /**
     * @param array<string, Action> $actions
     */
    protected function mergeCachedFlatActions(array $actions): void
    {
        foreach ($actions as $action) {
            $this->cacheAction($action);
        }
    }

    /**
     * Evicts by identity, never by name, so a set re-registering itself cannot
     * drop a same-named action another registration owns, and keeps an action
     * another list or a column still holds. A setter empties its own list
     * before it calls this, or the pass finds the replaced actions still there.
     *
     * @param array<Action> $actions
     */
    protected function removeCachedActions(array $actions): void
    {
        $remainingActions = [];

        foreach ([...$this->headerActions, ...$this->toolbarActions, ...$this->recordActions, ...$this->emptyStateActions] as $action) {
            if ($action instanceof ActionGroup) {
                $remainingActions = [...$remainingActions, ...array_values($action->getFlatActions())];
            } else {
                $remainingActions[] = $action;
            }
        }

        foreach ($this->columns as $column) {
            $remainingActions[] = $column->getAction();
        }

        $actions = array_filter(
            $actions,
            static fn(Action $action): bool => !in_array($action, $remainingActions, true),
        );

        $this->flatActions = array_filter(
            $this->flatActions,
            static fn(Action $existingAction): bool => !in_array($existingAction, $actions, true),
        );

        $this->flatBulkActions = array_filter(
            $this->flatBulkActions,
            static fn(Action $existingAction): bool => !in_array($existingAction, $actions, true),
        );
    }
}
