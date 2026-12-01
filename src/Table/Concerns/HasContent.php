<?php

declare(strict_types=1);

namespace Sylament\Tables\Table\Concerns;

use Closure;
use Sylament\Support\Twig\Template;
use Twig\Markup;

trait HasContent
{
    protected Markup|Template|Closure|null $content = null;

    protected Markup|Template|Closure|null $contentFooter = null;

    public function content(Markup|Template|Closure|null $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function contentFooter(Markup|Template|Closure|null $footer): static
    {
        $this->contentFooter = $footer;

        return $this;
    }

    public function getContent(): Markup|Template|null
    {
        return $this->evaluate($this->content);
    }

    public function getContentFooter(): Markup|Template|null
    {
        return $this->evaluate($this->contentFooter);
    }

    /**
     * Renders a content template with the data the partial hands it merged over its own context; a `Markup` prints as it is.
     *
     * @internal
     *
     * @param array<string, mixed> $data
     */
    public function generateCustomContentHtml(Markup|Template $content, array $data): Markup
    {
        return $this->renderTemplate($content, $data);
    }
}
