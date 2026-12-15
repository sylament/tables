<?php

declare(strict_types=1);

namespace Sylament\Tables\Concerns;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\UX\TwigComponent\Attribute\PostMount;

use function Sylament\Support\blank;

/**
 * The browsing state a table remembers between visits — sort, search, the
 * per-column search terms, filters and the per-page choice — read once per mount
 * and written back wherever the state changes.
 *
 * The read runs above the filters mount hook and below UX's own query-string
 * seeding, which is the whole precedence rule: the URL wins, the session fills
 * what the URL left blank, and the table's own defaults fill the rest. Per-page
 * is the exception Filament ships and this port keeps — it has no opt-out and
 * is read and written whether or not anything opted in.
 */
trait CanPersistTableState
{
    /**
     * @internal the service `setTableStateRequestStack()` injects
     */
    protected ?RequestStack $tableStateRequestStack = null;

    #[Required]
    public function setTableStateRequestStack(RequestStack $requestStack): void
    {
        $this->tableStateRequestStack = $requestStack;
    }

    #[PostMount(priority: 10)]
    public function mountTablePersistedState(): void
    {
        $table = $this->getTable();

        if ($table->persistsFiltersInSession() && $this->tableFilters === []) {
            $storedFilters = $this->readTableSessionState('filters', isTenantScoped: true);

            if (self::isPersistedTableFilterBag($storedFilters)) {
                $this->tableFilters = $storedFilters;
            }
        }

        if ($table->persistsSearchInSession() && blank($this->tableSearch)) {
            $storedSearch = $this->readTableSessionState('search', isTenantScoped: true);

            if (is_string($storedSearch)) {
                $this->tableSearch = $storedSearch;
            }
        }

        if ($table->persistsColumnSearchesInSession() && $this->tableColumnSearches === []) {
            $storedSearches = $this->readTableSessionState('column_search', isTenantScoped: true);

            if (self::isPersistedTableFilterBag($storedSearches)) {
                $this->tableColumnSearches = $storedSearches;
            }
        }

        if ($table->persistsSortInSession() && blank($this->tableSort)) {
            $storedSort = $this->readTableSessionState('sort');

            if (is_string($storedSort)) {
                $this->tableSort = $storedSort;
            }
        }

        $this->persistTableSearchInSession();
        $this->persistTableColumnSearchesInSession();
        $this->persistTableSortInSession();

        if (!$table->isPaginated()) {
            return;
        }

        $this->tableRecordsPerPage ??= $this->readPersistedTableRecordsPerPage();

        $this->persistTableRecordsPerPageInSession();
    }

    /**
     * `sylament.tables.{sha256(class)}.{key}`: the host class alone, so two
     * instances of one page share a table's remembered state and two different
     * pages never do. `$isTenantScoped` is accepted for Filament's signature and
     * adds no segment until tenancy exists.
     */
    public function getTableSessionKey(string $key, bool $isTenantScoped = false): string
    {
        $table = hash('sha256', static::class);

        return "sylament.tables.{$table}.{$key}";
    }

    /**
     * @internal
     */
    protected function persistTableStateToSession(string $key, mixed $value, bool $isTenantScoped = false): void
    {
        $this->getTableStateSession()?->set($this->getTableSessionKey($key, $isTenantScoped), $value);
    }

    /**
     * @internal
     */
    protected function readTableSessionState(string $key, bool $isTenantScoped = false): mixed
    {
        return $this->getTableStateSession()?->get($this->getTableSessionKey($key, $isTenantScoped));
    }

    /**
     * @internal
     */
    protected function forgetTableSessionState(string $key, bool $isTenantScoped = false): void
    {
        $this->getTableStateSession()?->remove($this->getTableSessionKey($key, $isTenantScoped));
    }

    /**
     * @internal
     */
    protected function persistTableSortInSession(): void
    {
        if (!$this->getTable()->persistsSortInSession()) {
            return;
        }

        $this->persistTableStateToSession('sort', $this->tableSort);
    }

    /**
     * @internal
     */
    protected function persistTableSearchInSession(): void
    {
        if (!$this->getTable()->persistsSearchInSession()) {
            return;
        }

        $this->persistTableStateToSession('search', $this->tableSearch, isTenantScoped: true);
    }

    /**
     * @internal
     */
    protected function persistTableColumnSearchesInSession(): void
    {
        if (!$this->getTable()->persistsColumnSearchesInSession()) {
            return;
        }

        $this->persistTableStateToSession('column_search', $this->tableColumnSearches, isTenantScoped: true);
    }

    /**
     * @internal
     */
    protected function persistTableFiltersInSession(): void
    {
        if (!$this->getTable()->persistsFiltersInSession()) {
            return;
        }

        $this->persistTableStateToSession('filters', $this->tableFilters, isTenantScoped: true);
    }

    /**
     * @internal
     */
    protected function persistTableRecordsPerPageInSession(): void
    {
        if ($this->tableRecordsPerPage === null) {
            return;
        }

        $this->persistTableStateToSession('per_page', $this->tableRecordsPerPage);
    }

    /**
     * The request the page was loaded with, which is where a query string lives
     * — a live round trip's own request carries the live route's parameters
     * instead, and never the page's.
     *
     * @internal
     */
    protected function getTableStateMainRequest(): ?Request
    {
        return $this->tableStateRequestStack?->getMainRequest();
    }

    /**
     * A filter bag arriving from outside the component — the session, whose
     * contents an earlier request wrote against a table that may have looked
     * nothing like this one, or the query string — is as untrusted as any other
     * client value, so one that is not filter-name-keyed is left where it is.
     *
     * @phpstan-assert-if-true array<string, mixed> $value
     */
    private static function isPersistedTableFilterBag(mixed $value): bool
    {
        return is_array($value) && array_all(array_keys($value), static fn(int|string $key): bool => is_string($key));
    }

    /**
     * A remembered per-page choice, validated against the options the table
     * offers now; one that no longer exists is forgotten rather than left to
     * fail validation on every later visit.
     */
    private function readPersistedTableRecordsPerPage(): ?string
    {
        $stored = $this->readTableSessionState('per_page');

        if (!is_string($stored)) {
            return null;
        }

        $normalized = match (true) {
            $stored === 'all' => 'all',
            is_numeric($stored) => (int) $stored,
            default => null,
        };

        if ($normalized !== null && in_array($normalized, $this->getTable()->getPaginationPageOptions(), true)) {
            return $stored;
        }

        $this->forgetTableSessionState('per_page');

        return null;
    }

    /**
     * Null wherever there is no session to reach — a console command, a
     * sub-request, a test mounting the component by hand — which turns every
     * read and write below into a no-op rather than an exception.
     */
    private function getTableStateSession(): ?SessionInterface
    {
        $request = $this->tableStateRequestStack?->getCurrentRequest();

        if ($request === null || !$request->hasSession()) {
            return null;
        }

        return $request->getSession();
    }
}
