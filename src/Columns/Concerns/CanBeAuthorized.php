<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns\Concerns;

use BackedEnum;
use Closure;
use LogicException;
use Sylament\Support\Authorization\AccessDecisions;
use Symfony\Component\Security\Core\Authorization\AccessDecision;

trait CanBeAuthorized
{
    protected string|Closure|bool|null $authorization = null;

    public function authorize(string|BackedEnum|Closure|bool|null $ability = 'update'): static
    {
        if ($ability instanceof BackedEnum) {
            $ability = (string) $ability->value;
        }

        $this->authorization = $ability;

        return $this;
    }

    public function getAuthorizationResponse(): AccessDecision
    {
        if ($this->authorization === null) {
            return AccessDecisions::make(isGranted: true);
        }

        if (is_string($this->authorization)) {
            return $this->askAuthorizationChecker($this->authorization);
        }

        return AccessDecisions::narrow($this->evaluate($this->authorization), owner: "the column [{$this->getName()}]");
    }

    public function isAuthorized(): bool
    {
        return $this->getAuthorizationResponse()->isGranted;
    }

    public function isDisabled(): bool
    {
        if (parent::isDisabled()) {
            return true;
        }

        if (!$this->getRecord()) {
            return false;
        }

        return !$this->isAuthorized();
    }

    private function askAuthorizationChecker(string $ability): AccessDecision
    {
        $checker = $this->authorizationChecker
            ?? throw new LogicException(sprintf(
                'The column [%s] asks the ability [%s], which needs the authorization checker; install symfony/security-bundle, or give authorize() true, false or a closure.',
                $this->getName(),
                $ability,
            ));

        return AccessDecisions::ask($checker, $ability, $this->getRecord());
    }
}
