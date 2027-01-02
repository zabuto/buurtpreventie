<?php

declare(strict_types=1);

namespace App\Patrol\UseCase\RoundStatistics;

use OpenApi\Attributes as OA;

final readonly class RoundStatisticsOutput
{
    /**
     * Every count is a number of rounds, except incidents: reports with an outcome of the kind incident. A percentage
     * counts the rounds that are over (walked, not walked and cancelled), rounded to one decimal, and is null when
     * none are.
     *
     * @param list<array{
     *     group: string,
     *     planned: int,
     *     walked: int,
     *     notWalked: int,
     *     cancelled: int,
     *     upcoming: int,
     *     incidents: int,
     *     walkedPercentage: float|null,
     *     notWalkedPercentage: float|null,
     * }> $groups every month, weekday (monday first) or daypart (morning first) of the period, also without rounds
     * @param array{
     *     planned: int,
     *     walked: int,
     *     notWalked: int,
     *     cancelled: int,
     *     upcoming: int,
     *     incidents: int,
     *     walkedPercentage: float|null,
     *     notWalkedPercentage: float|null,
     * } $total
     * @param array{
     *     from: string,
     *     to: string,
     *     planned: int,
     *     walked: int,
     *     notWalked: int,
     *     cancelled: int,
     *     upcoming: int,
     *     incidents: int,
     *     walkedPercentage: float|null,
     *     notWalkedPercentage: float|null,
     * } $previous the same counts for the period to compare with: as many whole months before, or one of as many
     *            days right before
     */
    public function __construct(
        public string $from,
        public string $to,
        public string $groupBy,
        #[OA\Property(items: new OA\Items(
            required: ['group', 'planned', 'walked', 'notWalked', 'cancelled', 'upcoming', 'incidents', 'walkedPercentage', 'notWalkedPercentage'],
            properties: [
                new OA\Property(property: 'group', description: 'A month such as 2026-11, a weekday or a daypart, as groupBy asks.', type: 'string'),
                new OA\Property(property: 'planned', type: 'integer'),
                new OA\Property(property: 'walked', type: 'integer'),
                new OA\Property(property: 'notWalked', type: 'integer'),
                new OA\Property(property: 'cancelled', type: 'integer'),
                new OA\Property(property: 'upcoming', type: 'integer'),
                new OA\Property(property: 'incidents', type: 'integer'),
                new OA\Property(
                    property: 'walkedPercentage',
                    description: 'Of the rounds that are over, to one decimal; null when none are.',
                    type: ['number', 'null'],
                ),
                new OA\Property(
                    property: 'notWalkedPercentage',
                    description: 'Of the rounds that are over, to one decimal; null when none are.',
                    type: ['number', 'null'],
                ),
            ],
            type: 'object',
        ))]
        public array $groups,
        #[OA\Property(
            required: ['planned', 'walked', 'notWalked', 'cancelled', 'upcoming', 'incidents', 'walkedPercentage', 'notWalkedPercentage'],
            properties: [
                new OA\Property(property: 'planned', type: 'integer'),
                new OA\Property(property: 'walked', type: 'integer'),
                new OA\Property(property: 'notWalked', type: 'integer'),
                new OA\Property(property: 'cancelled', type: 'integer'),
                new OA\Property(property: 'upcoming', type: 'integer'),
                new OA\Property(property: 'incidents', type: 'integer'),
                new OA\Property(
                    property: 'walkedPercentage',
                    description: 'Of the rounds that are over, to one decimal; null when none are.',
                    type: ['number', 'null'],
                ),
                new OA\Property(
                    property: 'notWalkedPercentage',
                    description: 'Of the rounds that are over, to one decimal; null when none are.',
                    type: ['number', 'null'],
                ),
            ],
            type: 'object',
        )]
        public array $total,
        #[OA\Property(
            required: ['from', 'to', 'planned', 'walked', 'notWalked', 'cancelled', 'upcoming', 'incidents', 'walkedPercentage', 'notWalkedPercentage'],
            properties: [
                new OA\Property(property: 'from', type: 'string', format: 'date-time'),
                new OA\Property(property: 'to', type: 'string', format: 'date-time'),
                new OA\Property(property: 'planned', type: 'integer'),
                new OA\Property(property: 'walked', type: 'integer'),
                new OA\Property(property: 'notWalked', type: 'integer'),
                new OA\Property(property: 'cancelled', type: 'integer'),
                new OA\Property(property: 'upcoming', type: 'integer'),
                new OA\Property(property: 'incidents', type: 'integer'),
                new OA\Property(
                    property: 'walkedPercentage',
                    description: 'Of the rounds that are over, to one decimal; null when none are.',
                    type: ['number', 'null'],
                ),
                new OA\Property(
                    property: 'notWalkedPercentage',
                    description: 'Of the rounds that are over, to one decimal; null when none are.',
                    type: ['number', 'null'],
                ),
            ],
            type: 'object',
        )]
        public array $previous,
    ) {
    }
}
