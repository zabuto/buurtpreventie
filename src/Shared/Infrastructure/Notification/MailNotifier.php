<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Notification;

use App\Shared\Domain\BrandingSource;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Domain\Notification;
use App\Shared\Domain\Notifier;
use App\Shared\Infrastructure\Mail\MailComposers;
use LogicException;
use Override;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Mails a member every message, in HTML and text, with the branding of the association and in the language of the
 * member, or that of the association for a member without one. The address it comes from is the one the mail server may
 * send from; replies go to the contact of the association, if any. The logo travels inside the mail, so no mail program
 * fetches anything from the server. The mail goes out in this process, without a queue, so the log line after it says
 * that the mail server took it, not that it arrived.
 */
final readonly class MailNotifier implements Notifier
{
    private const string LOGO = 'logo';

    public function __construct(
        private MemberDirectory $members,
        private MailerInterface $mailer,
        private MailComposers $composers,
        private BrandingSource $branding,
        private LoggerInterface $logger,
        #[Autowire(env: 'MAILER_FROM')]
        private string $from,
    ) {
    }

    /**
     * @throws LogicException for a type of message without a mail
     */
    #[Override]
    public function send(Notification $notification): void
    {
        $composer = $this->composers->for($notification->type);

        $email = $this->members->emailOf($notification->recipientId);
        if (null === $email) {
            $this->logger->notice('No address for notification {type} for member {recipient}', [
                'type' => $notification->type,
                'recipient' => $notification->recipientId->toRfc4122(),
            ]);

            return;
        }

        $branding = $this->branding->now($this->members->languageOf($notification->recipientId));
        $mail = $composer->compose($notification, $branding);
        $message = new Email()
            ->from(new Address($this->from, $branding->senderName()))
            ->to(new Address($email->value))
            ->subject($mail->subject)
            ->text($mail->text)
            ->html($mail->html)
        ;

        $contact = $branding->contactEmail();
        if (null !== $contact) {
            $message->replyTo(new Address($contact));
        }

        $logo = $branding->mailLogo();
        if (null !== $logo) {
            $message->embed($logo, self::LOGO, 'image/png');
        }

        $this->mailer->send($message);
        $this->logger->notice('Mail {type} for member {recipient} accepted by the mail server', [
            'type' => $notification->type,
            'recipient' => $notification->recipientId->toRfc4122(),
        ]);
    }
}
