<?php

declare(strict_types=1);

namespace Sylament\Tables\Filters\Concerns;

use Closure;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Forms\Components\Field;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Schema;

trait HasForm
{
    /**
     * @var array<Component|Action|ActionGroup>|Closure|null
     */
    protected array|Closure|null $formSchema = null;

    protected Field|Closure|null $modifyFormFieldUsing = null;

    /**
     * @param array<Component|Action|ActionGroup>|Closure|null $schema
     */
    public function form(array|Closure|null $schema): static
    {
        $this->formSchema = $schema;

        return $this;
    }

    public function modifyFormFieldUsing(?Closure $callback): static
    {
        $this->modifyFormFieldUsing = $callback;

        return $this;
    }

    /**
     * An explicit schema wins outright — the field modifier is not consulted —
     * and refuses a `default()` the developer's own chain set, which only seeds
     * the filter's own field; a default a `configureUsing()` spread stays unread.
     *
     * @return array<Component|Action|ActionGroup>
     */
    public function getFormSchema(): array
    {
        $schema = $this->evaluate($this->formSchema);

        if ($schema !== null) {
            if ($this->isDefaultByCaller && $this->getDefaultState() !== null) {
                throw new LogicException(sprintf('The filter [%s] has its own form(), so default() has nothing to seed: set default() on the fields of its form.', $this->getName()));
            }

            return $schema;
        }

        $field = $this->getFormField();

        if (!$field instanceof Field) {
            return [];
        }

        return [
            $this->evaluate(
                $this->modifyFormFieldUsing,
                namedInjections: ['field' => $field],
                typedInjections: [
                    Component::class => $field,
                    Field::class => $field,
                    $field::class => $field,
                ],
            ) ?? $field,
        ];
    }

    public function hasForm(): bool
    {
        return $this->evaluate($this->formSchema) !== null;
    }

    /**
     * The live child schema this filter's group owns inside the host's filters form.
     */
    public function getForm(): Schema
    {
        $form = $this->getLiveComponent()->getTableFiltersForm();

        foreach ($form->getComponents(withActions: false) as $component) {
            if ($component->getKey(isAbsolute: false) !== $this->getName()) {
                continue;
            }

            $childSchema = $component->getChildSchema();

            if ($childSchema instanceof Schema) {
                return $childSchema;
            }
        }

        throw new LogicException(sprintf('Filter [%s] has no group in the filters form.', $this->getName()));
    }

    public function getFormField(): ?Field
    {
        return null;
    }
}
