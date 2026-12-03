<?php

if (!function_exists('hooks')) {
    function hooks(): \Rajufix\Hooks\Hook
    {
        static $hook;
        if (!isset($hook)) {
            $hook = new \Rajufix\Hooks\Hook();
        }
        return $hook;
    }
}
function add_action(string $tag, callable $fn, int $priority = 10, int $args = 1): void
{
    hooks()->addAction($tag, $fn, $priority, $args);
}
function do_action(string $tag, mixed ...$params): void
{
    hooks()->doAction($tag, ...$params);
}
function remove_action(string $tag, callable $fn, int $priority = 10): void
{
    hooks()->removeAction($tag, $fn, $priority);
}
function remove_all_actions(?string $tag = null): void
{
    hooks()->removeAllActions($tag);
}
function add_filter(string $tag, callable $fn, int $priority = 10, int $args = 1): void
{
    hooks()->addFilter($tag, $fn, $priority, $args);
}
function apply_filters(string $tag, mixed $value, mixed ...$params): mixed
{
    return hooks()->applyFilters($tag, $value, ...$params);
}
function remove_filter(string $tag, callable $fn, int $priority = 10): void
{
    hooks()->removeFilter($tag, $fn, $priority);
}
function remove_all_filters(?string $tag = null): void
{
    hooks()->removeAllFilters($tag);
}
