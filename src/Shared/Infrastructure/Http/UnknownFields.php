<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Serializer\Exception\ExtraAttributesException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Turns the failure of the serializer on a field the input lacks into the refusal of any other invalid field, which the
 * framework leaves as an error of the server. Runs before the failure is logged, as it is one of the client.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
final readonly class UnknownFields
{
    private const string MESSAGE = 'This field was not expected.';

    /** As many as Symfony reports of its own about the type of a value: an answer needs no more to show what is wrong. */
    private const int MOST_REPORTED = 50;

    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $failure = $event->getThrowable();
        if (!$failure instanceof ExtraAttributesException) {
            return;
        }

        $event->setThrowable($this->refusal(\array_map(strval(...), \array_values($failure->getExtraAttributes())), $failure->getMessage()));
    }

    /**
     * @param list<string> $fields
     */
    public function refusal(array $fields, string $reason = ''): UnprocessableEntityHttpException
    {
        $message = $this->translator->trans(self::MESSAGE, domain: 'validators');
        $violations = new ConstraintViolationList();
        foreach (\array_slice($fields, 0, self::MOST_REPORTED) as $field) {
            $violations->add(new ConstraintViolation($message, self::MESSAGE, [], null, $field, null));
        }

        return new UnprocessableEntityHttpException($reason, new ValidationFailedException(null, $violations));
    }
}
