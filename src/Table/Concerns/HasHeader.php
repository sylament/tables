<?php

declare(strict_types=1);

namespace Sylament\Tables\Table\Concerns;

use Closure;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

trait HasHeader
{
    protected string|Markup|Template|TranslatableInterface|Closure|null $heading = null;

    protected Markup|Template|Closure|null $header = null;

    protected string|Markup|Template|TranslatableInterface|Closure|null $description = null;

    public function header(Markup|Template|Closure|null $header): static
    {
        $this->header = $header;

        return $this;
    }

    public function heading(string|Markup|Template|TranslatableInterface|Closure|null $heading): static
    {
        $this->heading = $heading;

        return $this;
    }

    public function description(string|Markup|Template|TranslatableInterface|Closure|null $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getHeader(): ?Markup
    {
        return $this->renderTemplate($this->evaluate($this->header));
    }

    public function getHeading(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->heading)));
    }

    public function getDescription(): string|Markup|null
    {
        return $this->translateText($this->renderTemplate($this->evaluate($this->description)));
    }
}
