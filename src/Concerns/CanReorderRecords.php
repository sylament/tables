<?php

declare(strict_types=1);

namespace Sylament\Tables\Concerns;

use Doctrine\ORM\QueryBuilder;
use LogicException;
use Sylament\Schemas\Identity\IdentifierConstraint;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;

trait CanReorderRecords
{
    /**
     * A transient UI mode rather than browsing state, so it carries no URL
     * mapping and no session half; it mutates only through
     * {@see toggleTableReordering()}.
     */
    #[LiveProp]
    public bool $isTableReordering = false;

    #[LiveAction]
    public function toggleTableReordering(): void
    {
        $this->isTableReordering = !$this->isTableReordering;

        $this->flushCachedTableRecords();
    }

    /**
     * Re-gated by the definition on every read, so a flag left standing by a
     * table that has since lost its reorder column is inert.
     */
    public function isTableReordering(): bool
    {
        return $this->getTable()->isReorderable() && $this->isTableReordering;
    }

    /**
     * The new order the drag produced, as record keys. Every key is untrusted,
     * so the write re-resolves them through the table's own query, and a key it
     * does not answer for takes no position. The records it does answer for
     * swap the positions they already hold, in the order posted, so the records
     * the order leaves out (another page, or rows a search or filter hides)
     * keep their place; the positions are numbered from 1 instead when one is
     * null or two tie. One flush carries the lot, so lifecycle callbacks,
     * versioning and the unit of work stay honest.
     *
     * @param array<mixed> $order
     */
    #[LiveAction]
    public function reorderTable(#[LiveArg] array $order): void
    {
        $table = $this->getTable();

        if (!$table->isReorderable()) {
            return;
        }

        $order = array_values(array_unique(array_map(
            static fn(mixed $key): string => (string) $key,
            array_filter($order, static fn(mixed $key): bool => is_scalar($key) && !is_bool($key)),
        )));

        $column = (string) $table->getReorderColumn();
        $query = $table->hasQuery() ? $table->getQuery() : null;
        $entityManager = $table->getQueryEntityManager();

        if (!$query instanceof QueryBuilder || $entityManager === null) {
            throw new LogicException(sprintf('Table [%s] reorders records it does not query; a position column is written through the [query()] and [relationship()] lanes only.', static::class));
        }

        $table->callBeforeReordering($order);

        $records = $this->resolveReorderedTableRecords($query, $order);
        $accessor = $table->getPropertyAccessor();

        $ordered = array_values(array_filter(array_map(
            static fn(string $key): ?object => $records[$key] ?? null,
            $table->getReorderDirection() === 'desc' ? array_reverse($order) : $order,
        )));

        $positions = array_map(
            static fn(object $record): mixed => $accessor->getFromRecord($record, $column),
            $ordered,
        );

        if (in_array(null, $positions, true) || count(array_unique($positions, SORT_REGULAR)) !== count($positions)) {
            $positions = $ordered === [] ? [] : range(1, count($ordered));
        } else {
            sort($positions);
        }

        foreach ($ordered as $index => $record) {
            $accessor->setOnRecord($record, $column, $positions[$index]);
        }

        $entityManager->flush();

        $this->flushCachedTableRecords();

        $table->callAfterReordering($order);
    }

    /**
     * Swaps the record with its neighbour above or below in the listed order
     * and writes the whole order through {@see reorderTable()}. The key is only
     * compared against the listed records' own keys, so the order written is
     * the server's; an unknown key, a direction other than `up` or `down`, a
     * move past either end and a table outside the reorder mode write nothing.
     */
    #[LiveAction]
    public function moveTableRecord(#[LiveArg] string $recordKey, #[LiveArg] string $direction): void
    {
        if (!$this->isTableReordering() || !in_array($direction, ['up', 'down'], true)) {
            return;
        }

        $order = array_map(
            fn(object|array $record): string => $this->getTableRecordKey($record),
            array_values($this->getTable()->getRecords()),
        );

        $recordIndex = array_search($recordKey, $order, true);

        if ($recordIndex === false) {
            return;
        }

        $newRecordIndex = $recordIndex + ($direction === 'up' ? -1 : 1);

        if (!array_key_exists($newRecordIndex, $order)) {
            return;
        }

        [$order[$recordIndex], $order[$newRecordIndex]] = [$order[$newRecordIndex], $order[$recordIndex]];

        $this->reorderTable($order);
    }

    /**
     * The submitted keys as managed entities, keyed by record key — the
     * selection lane's re-resolution, one statement per chunk of the order.
     * Reordering is unpaginated by default, so the order is the whole table and
     * a single predicate over it would be the widest statement the toolkit
     * builds. Each chunk narrows a **copy** of the query, because a second
     * predicate ANDed onto the first answers nothing, and every chunk keeps the
     * one parameter base: a base carrying a chunk index of its own is what
     * {@see IdentifierConstraint::assertParameterBase()} refuses.
     *
     * @param list<string> $order
     *
     * @return array<string, object>
     */
    private function resolveReorderedTableRecords(QueryBuilder $query, array $order): array
    {
        if ($order === []) {
            return [];
        }

        [$rootAlias, $recordClass] = $this->resolveTableRecordKeyTarget($query);

        $keyedRecords = [];

        foreach (IdentifierConstraint::chunk($query->getEntityManager(), $recordClass, $order) as $chunk) {
            $chunkQuery = clone $query;

            /** @var list<object> $records */
            $records = $chunkQuery
                ->andWhere(IdentifierConstraint::in($chunkQuery, $rootAlias, $recordClass, $chunk, 'sylament_reordered_record_keys'))
                ->getQuery()
                ->getResult();

            foreach ($records as $record) {
                $keyedRecords[$this->getTableRecordKey($record)] = $record;
            }
        }

        return $keyedRecords;
    }
}
