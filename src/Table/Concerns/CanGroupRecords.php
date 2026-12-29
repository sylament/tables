<?php

declare(strict_types=1);

namespace Sylament\Tables\Table\Concerns;

use Closure;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Tables\Grouping\Group;
use Sylament\Tables\Twig\TablesIconAlias;
use Symfony\Component\Translation\TranslatableMessage;

trait CanGroupRecords
{
    protected string|Group|Closure|null $defaultGroup = null;

    /**
     * @var array<string|Group>|Closure
     */
    protected array|Closure $groups = [];

    protected bool|Closure $isGroupsOnly = false;

    protected bool|Closure $areGroupingSettingsInDropdownOnDesktop = false;

    protected bool|Closure $areGroupingSettingsHidden = false;

    protected bool|Closure $isGroupingDirectionSettingHidden = false;

    protected bool|Closure $areGroupsCollapsedByDefault = false;

    protected Action|Closure|null $modifyGroupRecordsTriggerActionUsing = null;

    /**
     * @var array<string, Group>
     */
    protected ?array $cachedGroups;

    /**
     * @param array<string|Group>|Closure $groups
     */
    public function groups(array|Closure $groups): static
    {
        $this->groups = $groups;

        return $this;
    }

    public function defaultGroup(string|Group|Closure|null $group): static
    {
        $this->defaultGroup = $group;

        return $this;
    }

    public function groupsOnly(bool|Closure $condition = true): static
    {
        $this->isGroupsOnly = $condition;

        return $this;
    }

    public function groupingSettingsInDropdownOnDesktop(bool|Closure $condition = true): static
    {
        $this->areGroupingSettingsInDropdownOnDesktop = $condition;

        return $this;
    }

    public function groupingSettingsHidden(bool|Closure $condition = true): static
    {
        $this->areGroupingSettingsHidden = $condition;

        return $this;
    }

    public function groupingDirectionSettingHidden(bool|Closure $condition = true): static
    {
        $this->isGroupingDirectionSettingHidden = $condition;

        return $this;
    }

    public function collapsedGroupsByDefault(bool|Closure $condition = true): static
    {
        $this->areGroupsCollapsedByDefault = $condition;

        return $this;
    }

    public function groupRecordsTriggerAction(?Closure $callback): static
    {
        $this->modifyGroupRecordsTriggerActionUsing = $callback;

        return $this;
    }

    /**
     * The groups the user may choose between, keyed by id and each bound to this
     * table.
     *
     * @return array<string, Group>
     */
    public function getGroups(): array
    {
        if (isset($this->cachedGroups)) {
            return $this->cachedGroups;
        }

        $groups = [];

        foreach ($this->evaluate($this->groups) as $group) {
            if (!$group instanceof Group) {
                $group = Group::make($group);
            }

            $groups[$group->getId()] = $group->table($this);
        }

        return $this->cachedGroups = $groups;
    }

    public function getGroup(string $id): ?Group
    {
        return $this->getGroups()[$id] ?? null;
    }

    /**
     * The group a table falls back to — a declared instance, the registered
     * group of that id, or one built on the spot for an id `groups()` never
     * offered, which is how a table groups by something the user cannot change.
     * A declared instance may not share the id of a group `groups()` offers
     * unless it is that instance, since the table uses the offered one and the
     * instance's own configuration would be dropped in silence.
     */
    public function getDefaultGroup(): ?Group
    {
        $defaultGroup = $this->evaluate($this->defaultGroup);

        if ($defaultGroup === null) {
            return null;
        }

        if ($defaultGroup instanceof Group) {
            $offeredGroup = $this->getGroup($defaultGroup->getId());

            if ($offeredGroup instanceof Group && $offeredGroup !== $defaultGroup) {
                throw new LogicException(sprintf('The default group [%1$s] is also offered by groups(), whose group the table uses: pass defaultGroup(\'%1$s\') and configure the group in groups().', $defaultGroup->getId()));
            }

            return $defaultGroup->table($this);
        }

        return $this->getGroup($defaultGroup) ?? Group::make($defaultGroup)->table($this);
    }

    /**
     * Whether the default group is one of the offered ones — the test that
     * decides whether the default is seeded into the host's property at mount
     * (so the selector can show it, and offer no grouping beside it) or resolved
     * fresh on every read and never shown at all.
     */
    public function isDefaultGroupSelectable(): bool
    {
        $defaultGroup = $this->getDefaultGroup();

        return $defaultGroup instanceof Group && $this->getGroup($defaultGroup->getId()) instanceof Group;
    }

    public function getGrouping(): ?Group
    {
        return $this->getLiveComponent()->getTableGrouping();
    }

    public function isGroupsOnly(): bool
    {
        return (bool) $this->evaluate($this->isGroupsOnly);
    }

    public function areGroupingSettingsInDropdownOnDesktop(): bool
    {
        return (bool) $this->evaluate($this->areGroupingSettingsInDropdownOnDesktop);
    }

    public function areGroupingSettingsHidden(): bool
    {
        return (bool) $this->evaluate($this->areGroupingSettingsHidden);
    }

    public function isGroupingDirectionSettingHidden(): bool
    {
        return (bool) $this->evaluate($this->isGroupingDirectionSettingHidden);
    }

    public function areGroupsCollapsedByDefault(): bool
    {
        return (bool) $this->evaluate($this->areGroupsCollapsedByDefault);
    }

    public function getGroupRecordsTriggerAction(): Action
    {
        $action = Action::make('groupRecords')
            ->label(new TranslatableMessage('table.actions.group.label', domain: 'sylament-tables'))
            ->iconButton()
            ->icon($this->resolveIcon(TablesIconAlias::ACTIONS_GROUP, 'heroicons:rectangle-stack-20-solid'))
            ->color('gray')
            ->liveComponentClickHandlerEnabled(false)
            ->table($this)
            ->authorize(true);

        return $this->evaluate($this->modifyGroupRecordsTriggerActionUsing, ['action' => $action]) ?? $action;
    }
}
