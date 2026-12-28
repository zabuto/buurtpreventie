<?php

declare(strict_types=1);

namespace App\Patrol\Infrastructure\Mail;

use App\Patrol\Domain\Round\RoundRepository;
use App\Shared\Domain\Branding;
use App\Shared\Domain\Notification;
use App\Shared\Infrastructure\Mail\ComposedMail;
use App\Shared\Infrastructure\Mail\LocalDateText;
use App\Shared\Infrastructure\Mail\MailComposer;
use App\Shared\Infrastructure\Mail\MailRenderer;
use DateTimeImmutable;
use Override;
use Symfony\Component\Uid\Uuid;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The subject has the date the walker knows the round by; the round itself holds the new plan.
 */
final readonly class RoundChangedMail implements MailComposer
{
    public function __construct(
        private RoundRepository $rounds,
        private RoundFacts $facts,
        private MailRenderer $renderer,
        private TranslatorInterface $translator,
    ) {
    }

    #[Override]
    public function type(): string
    {
        return 'round.changed';
    }

    #[Override]
    public function compose(Notification $notification, Branding $branding): ComposedMail
    {
        $locale = $branding->language();
        $round = $this->facts->of(
            $this->rounds->get(Uuid::fromString($notification->text('roundId'))),
            $notification->recipientId,
            $locale,
        );
        $previousDate = LocalDateText::date(new DateTimeImmutable($notification->text('previousStartsAt')), $locale);

        return $this->renderer->render(
            $branding,
            $this->translator->trans('round.changed.subject', ['date' => $previousDate], 'mail', $locale),
            'round/changed',
            ['round' => $round],
        );
    }
}
