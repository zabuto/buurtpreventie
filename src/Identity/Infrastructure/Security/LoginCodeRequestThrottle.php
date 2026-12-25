<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\UseCase\RequestLoginCode\RequestLoginCodeController;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Holds requests for a login code to 3 per hour per address and 10 per hour per IP address, or per /64 network for
 * IPv6, where one client has them all, so nobody floods a member's mailbox or tries addresses in bulk. Every request
 * counts, for a member or not. The keys are keyed hashes, so neither the cache nor the name of a lock file tells an
 * address or an IP address.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
final readonly class LoginCodeRequestThrottle
{
    public function __construct(
        #[Autowire(service: 'limiter.login_code_per_address')]
        private RateLimiterFactoryInterface $perAddress,
        #[Autowire(service: 'limiter.login_code_per_ip')]
        private RateLimiterFactoryInterface $perIp,
        #[Autowire(param: 'kernel.secret')]
        #[SensitiveParameter]
        private string $secret,
    ) {
    }

    /**
     * @throws TooManyRequestsHttpException with the seconds to wait in Retry-After
     */
    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || RequestLoginCodeController::ROUTE !== $request->attributes->get('_route')) {
            return;
        }

        foreach ([
            $this->perIp->create($this->keyOf(self::networkOf($request))),
            $this->perAddress->create($this->keyOf(self::addressOf($request))),
        ] as $limiter) {
            $limit = $limiter->consume();
            if (!$limit->isAccepted()) {
                $wait = \max(1, (int) \ceil((float) $limit->getRetryAfter()->format('U.u') - \microtime(true)));

                throw new TooManyRequestsHttpException($wait, 'Too many requests for a login code.');
            }
        }
    }

    private function keyOf(string $value): string
    {
        return \hash_hmac('sha256', $value, $this->secret);
    }

    private static function networkOf(Request $request): string
    {
        $ip = $request->getClientIp();

        return null === $ip ? '' : IpUtils::anonymize($ip, 0, 8);
    }

    private static function addressOf(Request $request): string
    {
        try {
            $email = $request->toArray()['email'] ?? '';
        } catch (JsonException) {
            $email = '';
        }

        return \mb_strtolower(\trim(\is_string($email) ? $email : ''));
    }
}
