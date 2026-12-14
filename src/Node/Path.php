<?php
declare(strict_types=1);

namespace Node\Path;

const sep = \DIRECTORY_SEPARATOR;
const delimiter = \PATH_SEPARATOR;

function normalize(string $p): string
{
    $p = \str_replace('\\', '/', $p);
    $parts = \explode('/', $p);
    $out = [];
    foreach ($parts as $part) {
        if ($part === '.' || $part === '') {
            continue;
        }
        if ($part === '..') {
            if ($out !== [] && \end($out) !== '..') {
                \array_pop($out);
            } else {
                $out[] = $part;
            }
        } else {
            $out[] = $part;
        }
    }
    $prefix = \str_starts_with($p, '/') ? '/' : '';
    $res = $prefix . \implode('/', $out);
    return $res === '' ? '.' : $res;
}

function concat(array $segments): string
{
    return normalize(\implode('/', $segments));
}

function resolve(array $from, string $to): string
{
    $cwd = \getcwd() ?: '';
    $paths = \array_merge([$cwd], $from, [$to]);
    return normalize(\implode('/', $paths));
}

function relative(string $from, string $to): string
{
    // Node-like POSIX relative path: resolve both sides, drop the common
    // prefix, then climb out of the remaining from-segments.
    $cwd = \getcwd() ?: '';
    $fromAbs = normalize(\str_starts_with($from, '/') ? $from : $cwd . '/' . $from);
    $toAbs = normalize(\str_starts_with($to, '/') ? $to : $cwd . '/' . $to);
    if ($fromAbs === $toAbs) {
        return '';
    }
    $fromParts = \array_values(
        \array_filter(\explode('/', $fromAbs), static fn(string $p): bool => $p !== ''),
    );
    $toParts = \array_values(
        \array_filter(\explode('/', $toAbs), static fn(string $p): bool => $p !== ''),
    );
    $i = 0;
    $min = \min(\count($fromParts), \count($toParts));
    while ($i < $min && $fromParts[$i] === $toParts[$i]) {
        $i++;
    }
    $segments = \array_merge(
        \array_fill(0, \count($fromParts) - $i, '..'),
        \array_slice($toParts, $i),
    );
    return \implode('/', $segments);
}

function dirname(string $p): string
{
    return \dirname($p);
}

function basename(string $p): string
{
    return \basename($p);
}

function basenameWithoutExt(string $p, string $ext): string
{
    return \basename($p, $ext);
}

function extname(string $p): string
{
    $base = \basename($p);
    $dot = \strrpos($base, '.');
    if ($dot === false || $dot === 0) {
        return '';
    }
    return \substr($base, $dot);
}

function parse(string $p): array
{
    $info = \pathinfo($p);
    return [
        'root' => \str_starts_with($p, '/') ? '/' : '',
        'dir' => $info['dirname'] ?? '',
        'base' => $info['basename'] ?? '',
        'ext' => isset($info['extension']) ? '.' . $info['extension'] : '',
        'name' => $info['filename'] ?? '',
    ];
}

function isAbsolute(string $p): bool
{
    return \str_starts_with($p, '/') || \preg_match('/^[a-zA-Z]:\\\\/', $p) === 1;
}
