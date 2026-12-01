<?php

declare(strict_types=1);

namespace Sylament\Tables\Filters;

use Closure;
use Sylament\Support\Components\Component;
use Sylament\Support\Components\Concerns\HasColor;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

class Indicator extends Component
{
    use HasColor;

    protected string $evaluationIdentifier = 'indicator';

    protected string|Markup|Template|TranslatableInterface|Closure $label = '';

    protected bool|Closure $isRemovable = true;

    protected string|Closure|null $removeField = null;

    public static function make(string|Markup|Template|TranslatableInterface|Closure $label): static
    {
        $indicator = static::newInstance();

        $indicator->label($label);

        $indicator->configure();

        return $indicator;
    }

    public function label(string|Markup|Template|TranslatableInterface|Closure $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getLabel(): string|Markup
    {
        $label = $this->evaluate($this->label);

        return $this->translateText($this->renderTemplate($label));
    }

    public function removable(bool|Closure $condition = true): static
    {
        $this->isRemovable = $condition;

        return $this;
    }

    public function isRemovable(): bool
    {
        return (bool) $this->evaluate($this->isRemovable);
    }

    public function removeField(string|Closure|null $name): static
    {
        $this->removeField = $name;

        return $this;
    }

    public function getRemoveField(): ?string
    {
        return $this->evaluate($this->removeField);
    }
}
