<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure\Mail;

use App\Patrol\Domain\Round\RoundIdList;
use App\Patrol\Domain\Round\RoundRepository;
use App\Shared\Domain\AppUrl;
use App\Shared\Domain\Branding;
use App\Shared\Domain\Notification;
use App\Shared\Infrastructure\Mail\ComposedMail;
use App\Shared\Infrastructure\Mail\MailComposer;
use App\Shared\Infrastructure\Mail\MailRenderer;
use LogicException;
use Override;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * One mail per member per day, with every round that seeks a buddy and that they do not walk.
 */
final readonly class BuddyNeededMail implements MailComposer
{
    public function __construct(
        private RoundRepository $rounds,
        private RoundFacts $facts,
        private MailRenderer $renderer,
        private TranslatorInterface $translator,
        private AppUrl $appUrl,
    ) {
    }

    #[Override]
    public function type(): string
    {
        return 'round.buddy_needed';
    }

    #[Override]
    public function compose(Notification $notification, Branding $branding): ComposedMail
    {
        $locale = $branding->language();
        $rounds = \array_map(
            fn(string $id): array => $this->facts->of($this->rounds->get(Uuid::fromString($id)), $notification->recipientId, $locale),
            RoundIdList::parse($notification->text('roundIds')),
        );
        $first = $rounds[0] ?? throw new LogicException('A call for a buddy names at least one round.');

        return $this->renderer->render(
            $branding,
            $this->translator->trans('round.buddy_needed.subject', ['rounds' => \count($rounds), 'date' => $first['date']], 'mail', $locale),
            'round/buddy_needed',
            ['rounds' => $rounds, 'settingsLink' => $this->appUrl->to('app/#/account/notifications')],
        );
    }
}
