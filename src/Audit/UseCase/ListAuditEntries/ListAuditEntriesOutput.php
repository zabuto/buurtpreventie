<?php

declare(strict_types=1);

namespace App\Audit\UseCase\ListAuditEntries;

use ArrayObject;
use OpenApi\Attributes as OA;

final readonly class ListAuditEntriesOutput
{
    private const array COLUMNS = ['occurredAt', 'action', 'actor', 'actorId', 'actorName', 'subjectType', 'subjectId', 'channel', 'changes'];

    /**
     * Where a spreadsheet reads a formula: at the start of a cell, which for one that splits on semicolons is also after
     * a semicolon or line break inside a cell of this file. Spaces, also a non-breaking one, and quotes before the formula
     * do not stop it.
     */
    private const string FORMULA_START = '/(^|[;\n]|(?<!^)\r)(?=(?:[\s"]|\xC2\xA0)*+[=+\-@]|[\t\r])/';

    /**
     * @param list<array{
     *     occurredAt: string,
     *     action: string,
     *     actor: string,
     *     actorId: string|null,
     *     actorName: string|null,
     *     subjectType: string,
     *     subjectId: string,
     *     channel: string,
     *     changes: ArrayObject<string, array{old: scalar|null, new: scalar|null}>,
     * }> $entries newest first; actor is member, removed_member (erased, without a name) or system
     */
    public function __construct(
        #[OA\Property(items: new OA\Items(
            required: ['occurredAt', 'action', 'actor', 'actorId', 'actorName', 'subjectType', 'subjectId', 'channel', 'changes'],
            properties: [
                new OA\Property(property: 'occurredAt', type: 'string', format: 'date-time'),
                new OA\Property(property: 'action', type: 'string'),
                new OA\Property(
                    property: 'actor',
                    description: 'removed_member is an erased member, without a name.',
                    type: 'string',
                    enum: ['member', 'removed_member', 'system'],
                ),
                new OA\Property(property: 'actorId', type: ['string', 'null'], format: 'uuid'),
                new OA\Property(property: 'actorName', type: ['string', 'null']),
                new OA\Property(property: 'subjectType', type: 'string'),
                new OA\Property(property: 'subjectId', type: 'string', format: 'uuid'),
                new OA\Property(property: 'channel', type: 'string', enum: ['web', 'api', 'mcp', 'cron', 'console']),
                new OA\Property(
                    property: 'changes',
                    description: 'The old and new value per field.',
                    type: 'object',
                    additionalProperties: new OA\AdditionalProperties(
                        required: ['old', 'new'],
                        properties: [
                            new OA\Property(property: 'old', type: ['string', 'number', 'boolean', 'null']),
                            new OA\Property(property: 'new', type: ['string', 'number', 'boolean', 'null']),
                        ],
                        type: 'object',
                    ),
                ),
            ],
            type: 'object',
        ))]
        public array $entries,
        public ?int $nextPage,
    ) {
    }

    /**
     * Writes the entries as CSV with a header, columns in a fixed order, changes as JSON, and every cell a spreadsheet
     * would run as a formula prefixed with an apostrophe.
     *
     * @param resource $file
     */
    public function writeCsv($file): void
    {
        \fputcsv($file, self::COLUMNS, escape: '');
        foreach ($this->entries as $entry) {
            $cells = [...$entry, 'changes' => \json_encode($entry['changes'], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE)];
            \fputcsv(
                $file,
                \array_map(
                    static fn(string $column): string => self::neutralised((string) $cells[$column]),
                    self::COLUMNS,
                ),
                escape: '',
            );
        }
    }

    private static function neutralised(string $cell): string
    {
        return (string) \preg_replace(self::FORMULA_START, "$1'", $cell);
    }
}
