<?php

declare(strict_types=1);

namespace App\Membership\UseCase\ExportOwnData;

/**
 * The own data of the member acting, for the right of access (GDPR article 15): profile, last login, rounds, own reports
 * and comments, tokens not revoked (in the browser only) and own activity. What others did to the member's data stays
 * out, as that is also about them. A revoked token is in the activity only, where its creation and the member's own
 * revocation stand, in the browser only as well.
 */
final readonly class ExportOwnData
{
}
