<?php

declare(strict_types=1);

namespace Sylament\Tables;

use Sylament\Schemas\Components\Concerns\CanAccessAssociations;
use Sylament\Schemas\Components\Concerns\CanAccessProperties;
use Sylament\Support\Components\Concerns\HasExtraAttributes;
use Sylament\Support\Components\Concerns\HasIconManager;
use Sylament\Support\Components\ViewComponent;
use Sylament\Support\Concerns\HasDefaultDataFormattingSettings;
use Sylament\Support\Evaluation\ClosureParameter;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table\Concerns\BelongsToLiveComponent;
use Sylament\Tables\Table\Concerns\CanBeLazyLoaded;
use Sylament\Tables\Table\Concerns\CanBeStriped;
use Sylament\Tables\Table\Concerns\CanGroupRecords;
use Sylament\Tables\Table\Concerns\CanPaginateRecords;
use Sylament\Tables\Table\Concerns\CanPollRecords;
use Sylament\Tables\Table\Concerns\CanReorderRecords;
use Sylament\Tables\Table\Concerns\CanSearchRecords;
use Sylament\Tables\Table\Concerns\CanSortRecords;
use Sylament\Tables\Table\Concerns\CanSummarizeRecords;
use Sylament\Tables\Table\Concerns\HasActions;
use Sylament\Tables\Table\Concerns\HasAggregateValues;
use Sylament\Tables\Table\Concerns\HasBulkActions;
use Sylament\Tables\Table\Concerns\HasColumnManager;
use Sylament\Tables\Table\Concerns\HasColumns;
use Sylament\Tables\Table\Concerns\HasContent;
use Sylament\Tables\Table\Concerns\HasEmptyState;
use Sylament\Tables\Table\Concerns\HasFilterIndicators;
use Sylament\Tables\Table\Concerns\HasFilters;
use Sylament\Tables\Table\Concerns\HasHeader;
use Sylament\Tables\Table\Concerns\HasHeaderActions;
use Sylament\Tables\Table\Concerns\HasHeadings;
use Sylament\Tables\Table\Concerns\HasQuery;
use Sylament\Tables\Table\Concerns\HasQueryStringIdentifier;
use Sylament\Tables\Table\Concerns\HasRecordAction;
use Sylament\Tables\Table\Concerns\HasRecordActions;
use Sylament\Tables\Table\Concerns\HasRecordClasses;
use Sylament\Tables\Table\Concerns\HasRecords;
use Sylament\Tables\Table\Concerns\HasRecordUrl;
use Sylament\Tables\Table\Concerns\HasToolbarActions;
use Symfony\Component\Translation\TranslatableMessage;

class Table extends ViewComponent
{
    use BelongsToLiveComponent;
    use CanAccessAssociations;
    use CanAccessProperties;
    use CanBeLazyLoaded;
    use CanBeStriped;
    use CanGroupRecords;
    use CanPaginateRecords;
    use CanPollRecords;
    use CanReorderRecords;
    use CanSearchRecords;
    use CanSortRecords;
    use CanSummarizeRecords;
    use HasActions;
    use HasAggregateValues;
    use HasBulkActions;
    use HasColumnManager;
    use HasColumns;
    use HasContent;
    use HasDefaultDataFormattingSettings;
    use HasEmptyState;
    use HasExtraAttributes;
    use HasFilterIndicators;
    use HasFilters;
    use HasHeader;
    use HasHeaderActions;
    use HasHeadings;
    use HasIconManager;
    use HasQuery;
    use HasQueryStringIdentifier;
    use HasRecordAction;
    use HasRecordActions;
    use HasRecordClasses;
    use HasRecords;
    use HasRecordUrl;
    use HasToolbarActions;

    protected string $evaluationIdentifier = 'table';

    protected string $template = '@SylamentTables/partials/Table/index.html.twig';

    public static function make(InteractsWithTable $liveComponent): static
    {
        $table = static::newInstance();

        $table->liveComponent($liveComponent);

        $table->configure();

        return $table;
    }

    /**
     * The host's class, the one scope every table render hook is rendered under, as Filament's pass `$livewire::class`.
     *
     * @internal
     *
     * @return class-string<InteractsWithTable>
     */
    public function getLiveComponentClass(): string
    {
        return $this->getLiveComponent()::class;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->emptyStateDescription(fn (Table $table): ?TranslatableMessage => $table->hasAction('create')
            ? new TranslatableMessage('table.empty.description', ['model' => $table->getRecordLabel()], 'sylament-tables')
            : null);
    }

    protected function resolveDefaultClosureDependencyForEvaluationByName(string $parameterName): ?ClosureParameter
    {
        return match ($parameterName) {
            'liveComponent' => ClosureParameter::make($this->getLiveComponent()),
            default => parent::resolveDefaultClosureDependencyForEvaluationByName($parameterName),
        };
    }
}
