<?php

declare(strict_types=1);

namespace Sylament\Tables\Table\Concerns;

use LogicException;
use Sylament\Actions\Action;
use Sylament\Tables\Columns\Column;

trait HasColumns
{
    /**
     * @var array<string, Column>
     */
    protected array $columns = [];

    /**
     * @var array<string, Column>|null
     */
    protected ?array $cachedVisibleColumns = null;

    /**
     * @param array<Column> $columns
     *
     * @throws LogicException when two columns of the set share a name
     */
    public function columns(array $columns): static
    {
        $newColumns = [];

        foreach ($columns as $column) {
            if (isset($newColumns[$column->getName()])) {
                throw new LogicException(sprintf('The table lists more than one column named [%s]: give the second its own name and a state().', $column->getName()));
            }

            $newColumns[$column->getName()] = $column;
        }

        $existingActions = [];

        foreach ($this->columns as $existingColumn) {
            $existingAction = $existingColumn->getAction();

            if (!$existingAction instanceof Action) {
                continue;
            }

            $existingActions[] = $existingAction;
        }

        $this->columns = [];
        $this->cachedVisibleColumns = null;

        $this->removeCachedActions($existingActions);

        foreach ($newColumns as $name => $column) {
            $column->table($this);

            $this->columns[$name] = $column;
        }

        foreach ($this->columns as $column) {
            $action = $column->getAction();

            if (!$action instanceof Action) {
                continue;
            }

            $this->cacheAction($action->table($this));
        }

        return $this;
    }

    /**
     * @return array<string, Column>
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /**
     * The columns the table renders — the developer's visibility first, the
     * user's manager choice second. Memoized: every render walks it three
     * times and the toggle half hops through the host.
     *
     * @return array<string, Column>
     */
    public function getVisibleColumns(): array
    {
        return $this->cachedVisibleColumns ??= array_filter(
            $this->getColumns(),
            static fn(Column $column): bool => $column->getCloneForRecord(null)->isVisible() && !$column->isToggledHidden(),
        );
    }

    public function flushCachedVisibleColumns(): void
    {
        $this->cachedVisibleColumns = null;
    }

    public function getColumn(string $name): ?Column
    {
        return $this->getColumns()[$name] ?? null;
    }
}
