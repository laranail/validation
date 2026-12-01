<?php

declare(strict_types=1);

namespace Simtabi\Laranail\Validation\Internal;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;

/**
 * Runs the batched whereIn query for exists/unique presence verification,
 * replaying Laravel's scalar where conditions (NULL / NOT_NULL / !value /
 * literal) and the unique-rule ignore clause.
 *
 * @internal
 */
final class BatchPresenceQuery
{
    private const int CHUNK_SIZE = 1000;

    /**
     * @param array<int, mixed> $values
     * @param array<int, array{column: string, value: string}> $wheres
     *
     * @return array<int, mixed>
     */
    public static function run(
        ?string $connection,
        string $table,
        string $column,
        array $values,
        array $wheres,
        mixed $ignore = null,
        string $idColumn = 'id',
    ): array {
        /** @var list<array<int, mixed>> $chunks */
        $chunks = [];

        foreach (array_chunk($values, self::CHUNK_SIZE) as $chunk) {
            $query = (
                $connection !== null
                ? DB::connection($connection)->table($table)
                : DB::table($table)
            )->useWritePdo();

            $query->whereIn($column, $chunk);

            // Replay scalar where conditions (matches DatabasePresenceVerifier::addWhere()).
            foreach ($wheres as $where) {
                self::applyWhere($query, $where);
            }

            if ($ignore !== null && $ignore !== 'NULL') {
                $query->where($idColumn, '<>', $ignore);
            }

            $chunks[] = array_values($query->pluck($column)->all());
        }

        return array_merge(...$chunks);
    }

    /**
     * Encode the `wheres` read off an `Exists`/`Unique` rule into the shape `run()` takes.
     *
     * Entries this cannot encode are dropped rather than guessed at.
     *
     * @param array<mixed, mixed> $wheres
     *
     * @return array<int, array{column: string, value: string}>
     */
    public static function encodeWheres(array $wheres): array
    {
        $encoded = [];

        foreach ($wheres as $where) {
            if (is_array($where) && isset($where['column']) && is_string($where['column'])
                && is_string($value = self::encodeWhereValue($where))) {
                $encoded[] = ['column' => $where['column'], 'value' => $value];
            }
        }

        return $encoded;
    }

    /**
     * Encode one of Laravel's `wheres` entries into the string `applyWhere()` reads.
     *
     * Mirrors `Illuminate\Validation\Rules\DatabaseRule::formatWhereValue()`: the bare
     * value for `=`, the value prefixed with `!` for `!=`, and the operator itself for
     * `NULL` and `NOT_NULL`.
     *
     * `Exists` and `Unique` carried the comparison inside `value` until Laravel moved it
     * into its own `operator` key and left `value` null for the two null checks, so both
     * shapes are read here. An entry neither shape can encode returns null and is dropped
     * by the caller rather than guessed at.
     *
     * @param array<mixed, mixed> $where
     */
    private static function encodeWhereValue(array $where): ?string
    {
        $value = $where['value'] ?? null;
        $operator = $where['operator'] ?? null;

        if (is_string($operator)) {
            return match ($operator) {
                '='     => is_scalar($value) ? (string) $value : null,
                '!='    => is_scalar($value) ? '!' . $value : null,
                default => $operator,
            };
        }

        return is_scalar($value) ? (string) $value : null;
    }

    /**
     * Apply a single Laravel-style where condition to the query.
     *
     * @param array{column: string, value: string} $where
     */
    private static function applyWhere(Builder $query, array $where): void
    {
        $extraValue = $where['value'];

        if ($extraValue === 'NULL') {
            $query->whereNull($where['column']);

            return;
        }

        if ($extraValue === 'NOT_NULL') {
            $query->whereNotNull($where['column']);

            return;
        }

        if (str_starts_with($extraValue, '!')) {
            $query->where($where['column'], '!=', mb_substr($extraValue, 1));

            return;
        }

        $query->where($where['column'], $extraValue);
    }
}
