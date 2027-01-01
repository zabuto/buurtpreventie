<?php

declare(strict_types=1);

namespace App\Tools\Lit;

use DateTimeImmutable;
use UnexpectedValueException;

/**
 * The issues that the workflows of this repository opened. Anyone can open one with the same title, so only the author
 * tells them apart.
 */
final readonly class WorkflowIssues
{
    private const string AUTHOR = 'github-actions[bot]';

    /**
     * @return list<array{title: string, opened: DateTimeImmutable}>
     */
    public static function parse(string $json): array
    {
        $issues = \json_decode($json, true);
        if (!\is_array($issues) || !\array_is_list($issues)) {
            throw new UnexpectedValueException('GitHub returned no list of issues.');
        }

        $opened = [];
        foreach ($issues as $issue) {
            if (!\is_array($issue) || !\is_array($issue['user'] ?? null) || self::AUTHOR !== ($issue['user']['login'] ?? null)) {
                continue;
            }

            $opened = [...$opened, ...self::factsOf($issue['title'] ?? null, $issue['created_at'] ?? null)];
        }

        return $opened;
    }

    /**
     * @return list<array{title: string, opened: DateTimeImmutable}>
     */
    private static function factsOf(mixed $title, mixed $time): array
    {
        return \is_string($title) && \is_string($time) ? [['title' => $title, 'opened' => new DateTimeImmutable($time)]] : [];
    }
}
