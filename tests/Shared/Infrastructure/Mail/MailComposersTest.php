<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Mail;

use App\Shared\Domain\Branding;
use App\Shared\Domain\Notification;
use App\Shared\Infrastructure\Mail\ComposedMail;
use App\Shared\Infrastructure\Mail\MailComposer;
use App\Shared\Infrastructure\Mail\MailComposers;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MailComposersTest extends TestCase
{
    /**
     * Two mails for one type would leave it to the order of the services which one a member gets.
     */
    #[Test]
    public function it_refuses_a_second_mail_for_the_same_type(): void
    {
        $this->expectExceptionObject(new LogicException('Two mails for messages of type "round.reminder".'));

        new MailComposers([self::composer('round.reminder'), self::composer('round.cancelled'), self::composer('round.reminder')]);
    }

    private static function composer(string $type): MailComposer
    {
        return new readonly class($type) implements MailComposer {
            public function __construct(
                private string $type,
            ) {
            }

            #[Override]
            public function type(): string
            {
                return $this->type;
            }

            #[Override]
            public function compose(Notification $notification, Branding $branding): ComposedMail
            {
                throw new LogicException('Not composed in this test.');
            }
        };
    }
}
