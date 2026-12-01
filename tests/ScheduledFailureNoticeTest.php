<?php

declare(strict_types=1);

/*
 * A scheduled workflow's failure has to reach someone, and it has to say what failed.
 *
 * Both halves were measured as broken here. `mutation.yml` had no notifier at all, and it was the
 * EARLIEST detector of the 2026-11-23 batch-exists regression -- four days before the 13.x-dev
 * canary and eight before the stable resolve reddened pull requests. `laravel-13-dev.yml` did
 * notify, and that is the more instructive failure: issue #43 collected NINETEEN comments between
 * 2026-11-11 and 2026-11-30, every one of them reporting `Test outcome: failure` and naming no
 * test. The one that mattered -- `withoutTrashed` accepting soft-deleted rows -- was
 * indistinguishable from the eighteen before it, so it read as upstream churn and was ignored
 * until the bug reached `prefer-stable`.
 *
 * So the rule has two parts, and a notifier that satisfies only the first is what produced the
 * nineteen: a scheduled workflow must tell someone it failed, AND the notice must carry the
 * failure itself rather than its outcome.
 *
 * This reads every workflow file rather than the known ones, so a scheduled workflow added later
 * inherits the rule, and it counts what it read so a glob that stops matching fails here instead
 * of reporting a clean sweep.
 */

/**
 * Workflows that are deliberately silent, each with the reason.
 *
 * An entry is a ceiling, not a licence: the test below fails if a key here is not a scheduled
 * workflow any more, so a stale exemption cannot quietly cover something new.
 *
 * @var array<string, string>
 */
const SILENT_SCHEDULED_WORKFLOWS = [
    'keepalive.yml' => 'Its only job is to keep the cron registered, so its failure IS the thing a '
        . 'notifier would report, and the next run reports it by existing.',
    'tag-currency.yml' => 'A failure means a release is due rather than that something broke, and '
        . 'the shared hygiene workflow already surfaces it as a warning.',
];

/** @return array<string, string> every workflow file, basename => comment-stripped body */
function workflowBodies(): array
{
    $dir = __DIR__ . '/../.github/workflows';
    $files = [];

    // glob() answers false on failure, so each result is checked rather than coalesced: this
    // repository's PHPStan config forbids the short ternary, and the copies in the family keep
    // one shape.
    foreach (['*.yml', '*.yaml'] as $pattern) {
        $matched = glob($dir . '/' . $pattern);

        if (is_array($matched)) {
            $files = [...$files, ...$matched];
        }
    }

    // A glob that stops matching must fail here rather than report a clean sweep.
    expect(count($files))->toBeGreaterThanOrEqual(13);

    $bodies = [];

    foreach ($files as $file) {
        $raw = file_get_contents($file);
        $lines = is_string($raw) ? explode("\n", $raw) : [];

        // Drop comment lines first. The prose beside a step names `gh issue create` and
        // `GITHUB_STEP_SUMMARY` too, and a comment is not a notifier.
        $bodies[basename($file)] = implode("\n", array_filter(
            $lines,
            static fn (string $line): bool => preg_match('/^\s*#/', $line) !== 1,
        ));
    }

    return $bodies;
}

/** @return array<string, string> only the workflows that run on a schedule, minus the exemptions */
function scheduledWorkflowsThatMustNotify(): array
{
    $scheduled = array_filter(
        workflowBodies(),
        static fn (string $body): bool => preg_match('/^\s{2,}schedule:/m', $body) === 1,
    );

    // Non-vacuity: a predicate that stops matching would otherwise pass everything below. Four
    // scheduled workflows as of 2026-12-01 -- keepalive, laravel-13-dev, mutation, tag-currency.
    expect(count($scheduled))->toBeGreaterThanOrEqual(4);

    return array_diff_key($scheduled, SILENT_SCHEDULED_WORKFLOWS);
}

it('notifies someone when a scheduled run fails', function (): void {
    $silent = [];

    foreach (scheduledWorkflowsThatMustNotify() as $name => $body) {
        if (! str_contains($body, 'gh issue') || preg_match('/failure\(\)/', $body) !== 1) {
            $silent[] = $name;
        }
    }

    // The label is load-bearing twice over. It makes the failure diff NAME the offending
    // workflow, where `toBeEmpty()` would say only that something was not empty; and it keeps the
    // comparison off an empty literal, which `SimplifyToLiteralBooleanRector` rewrites straight
    // back to `toBeEmpty()`. `toContain`'s extra arguments are further needles rather than a
    // message, which is how the first draft of this test failed for its own reason.
    expect('silent: ' . implode(', ', $silent))->toBe('silent: ');
});

it('puts the failure in the notice, not just the outcome', function (): void {
    $outcomeOnly = [];

    foreach (scheduledWorkflowsThatMustNotify() as $name => $body) {
        // The nineteen ignored comments all carried `outcome` and nothing else. A notice earns its
        // place by naming the failing tests, which means capturing the run's output somewhere a
        // reader lands: the job summary, and for a single-job workflow the issue body too.
        if (! str_contains($body, 'GITHUB_STEP_SUMMARY')) {
            $outcomeOnly[] = $name;
        }
    }

    expect('outcome only: ' . implode(', ', $outcomeOnly))->toBe('outcome only: ');
});

it('keeps every silence exemption pointed at a real scheduled workflow', function (): void {
    $scheduled = array_filter(
        workflowBodies(),
        static fn (string $body): bool => preg_match('/^\s{2,}schedule:/m', $body) === 1,
    );

    expect(SILENT_SCHEDULED_WORKFLOWS)->not->toBeEmpty();

    $stale = array_values(array_diff(
        array_keys(SILENT_SCHEDULED_WORKFLOWS),
        array_keys($scheduled),
    ));

    // A stale exemption is worse than none: it reads as a decision while covering nothing.
    expect('stale: ' . implode(', ', $stale))->toBe('stale: ');

    $unreasoned = [];

    foreach (SILENT_SCHEDULED_WORKFLOWS as $name => $reason) {
        if (mb_strlen($reason) <= 40) {
            $unreasoned[] = $name;
        }
    }

    expect('unreasoned: ' . implode(', ', $unreasoned))->toBe('unreasoned: ');
});
