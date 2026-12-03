<?php

declare(strict_types=1);

namespace Rajufix;


/**
 * Hook and Filter API
 *
 * Simple, dependency-free extension API equivalent to:
 *   add_action() / do_action() / add_filter() / apply_filters()
 *
 * Predictable callback execution order via priority. Multiple callbacks per
 * hook. Duplicate registration prevented at the same priority.
 */
final class Hook
{
    /** @var array<string, array<int, list<array{fn: callable, args: int}>>> */
    private array $actions = [];

    /** @var array<string, array<int, list<array{fn: callable, args: int}>>> */
    private array $filters = [];

    // ---------------------------------------------------------------------
    // Actions
    // ---------------------------------------------------------------------

    /** Register an action callback. Duplicate callbacks at the same priority are ignored. */
    public function addAction(string $tag, callable $fn, int $priority = 10, int $args = 1): void
    {
        foreach (($this->actions[$tag][$priority] ?? []) as $hook) {
            if ($hook['fn'] === $fn) {
                return;
            }
        }
        $this->actions[$tag][$priority][] = ['fn' => $fn, 'args' => $args];
    }

    /** Execute all callbacks registered to an action tag. */
    public function doAction(string $tag, mixed ...$params): void
    {
        if (empty($this->actions[$tag])) {
            return;
        }

        ksort($this->actions[$tag]);

        foreach ($this->actions[$tag] as $group) {
            foreach ($group as $hook) {
                $pass = $hook['args'] === 0
                    ? []
                    : array_slice($params, 0, $hook['args']);

                ($hook['fn'])(...$pass);
            }
        }
    }

    /** Remove a specific action callback. */
    public function removeAction(string $tag, callable $fn, int $priority = 10): void
    {
        $this->removeCallback($this->actions, $tag, $fn, $priority);
    }

    /** Remove all actions, optionally scoped to a tag. */
    public function removeAllActions(?string $tag = null): void
    {
        if ($tag === null) {
            $this->actions = [];
        } else {
            unset($this->actions[$tag]);
        }
    }

    // ---------------------------------------------------------------------
    // Filters
    // ---------------------------------------------------------------------

    /** Register a filter callback. Duplicate callbacks at the same priority are ignored. */
    public function addFilter(string $tag, callable $fn, int $priority = 10, int $args = 1): void
    {
        foreach (($this->filters[$tag][$priority] ?? []) as $hook) {
            if ($hook['fn'] === $fn) {
                return;
            }
        }
        $this->filters[$tag][$priority][] = ['fn' => $fn, 'args' => $args];
    }

    /** Apply all filter callbacks to a value, returning the final result. */
    public function applyFilters(string $tag, mixed $value, mixed ...$params): mixed
    {
        if (empty($this->filters[$tag])) {
            return $value;
        }

        ksort($this->filters[$tag]);

        foreach ($this->filters[$tag] as $group) {
            foreach ($group as $hook) {
                if ($hook['args'] === 0) {
                    $value = ($hook['fn'])();
                } else {
                    $args = array_merge([$value], $params);
                    $pass = array_slice($args, 0, $hook['args']);
                    $value = ($hook['fn'])(...$pass);
                }
            }
        }

        return $value;
    }

    /** Remove a specific filter callback. */
    public function removeFilter(string $tag, callable $fn, int $priority = 10): void
    {
        $this->removeCallback($this->filters, $tag, $fn, $priority);
    }

    /** Remove all filters, optionally scoped to a tag. */
    public function removeAllFilters(?string $tag = null): void
    {
        if ($tag === null) {
            $this->filters = [];
        } else {
            unset($this->filters[$tag]);
        }
    }

    // ---------------------------------------------------------------------
    // Internal helpers
    // ---------------------------------------------------------------------

    /**
     * Remove a callback from a hooks storage array.
     *
     * @param array<string, array<int, list<array{fn: callable, args: int}>>> $storage
     */
    private function removeCallback(
        array &$storage,
        string $tag,
        callable $fn,
        int $priority
    ): void {
        if (empty($storage[$tag][$priority])) {
            return;
        }

        foreach ($storage[$tag][$priority] as $i => $hook) {
            if ($hook['fn'] === $fn) {
                unset($storage[$tag][$priority][$i]);

                // Re-index to keep the list contiguous.
                $storage[$tag][$priority] = array_values($storage[$tag][$priority]);

                // Clean up empty priority buckets / tags.
                if (empty($storage[$tag][$priority])) {
                    unset($storage[$tag][$priority]);
                }
                if (empty($storage[$tag])) {
                    unset($storage[$tag]);
                }

                return;
            }
        }
    }
}