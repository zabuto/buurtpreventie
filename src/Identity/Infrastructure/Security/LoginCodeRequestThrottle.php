<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\UseCase\RequestLoginCode\RequestLoginCodeController;
use App\Shared\Domain\MemberDirectory;
use App\Shared\Infrastructure\Security\MemberUser;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\LimiterInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Holds requests for a login code to 3 per hour per address from one IP address, 6 per address from all of them and 10
 * per IP address, so nobody floods a mailbox or tries addresses in bulk, and one client never uses up the codes of a
 * member. Members who are logged in and ask for a code to their own address have 3 per hour of their own, which nobody
 * else uses up, so they can always confirm who they are. IPv6 counts per /64 network, where one client has every
 * address. Every accepted request counts, for a member or not. The keys are keyed hashes, so neither the cache nor the
 * name of a lock file tells an address or an IP address.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 7)]
final readonly class LoginCodeRequestThrottle
{
    private const int BLANKED_IPV4_BYTES = 0;
    private const int BLANKED_IPV6_BYTES = 8;

    public function __construct(
        #[Autowire(service: 'limiter.login_code_per_address')]
        private RateLimiterFactoryInterface $perAddress,
        #[Autowire(service: 'limiter.login_code_per_address_total')]
        private RateLimiterFactoryInterface $perAddressTotal,
        #[Autowire(service: 'limiter.login_code_per_ip')]
        private RateLimiterFactoryInterface $perIp,
        #[Autowire(service: 'limiter.login_code_per_member')]
        private RateLimiterFactoryInterface $perMember,
        private TokenStorageInterface $tokenStorage,
        private MemberDirectory $members,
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

        foreach ($this->limitersFor($request) as $limiter) {
            $limit = $limiter->consume();
            if (!$limit->isAccepted()) {
                $wait = \max(1, (int) \ceil((float) $limit->getRetryAfter()->format('U.u') - \microtime(true)));

                throw new TooManyRequestsHttpException($wait, 'Too many requests for a login code.');
            }
        }
    }

    /**
     * @return list<LimiterInterface>
     */
    private function limitersFor(Request $request): array
    {
        $network = self::networkOf($request);
        $address = self::addressOf($request);
        $member = $this->memberAt($address);
        if (null !== $member) {
            return [$this->perMember->create($this->keyOf($member->toRfc4122()))];
        }

        // The total comes last: a request refused for its own client must not use it up.
        return [
            $this->perIp->create($this->keyOf($network)),
            $this->perAddress->create($this->keyOf($address . '-' . $network)),
            $this->perAddressTotal->create($this->keyOf($address)),
        ];
    }

    /**
     * The member of the session, when the address is theirs. An API token is no session: only the member at the screen
     * confirms who they are.
     */
    private function memberAt(string $address): ?Uuid
    {
        $token = $this->tokenStorage->getToken();
        $user = $token?->getUser();
        if (!$user instanceof MemberUser || null !== ApiTokenAuthenticator::tokenIdOf($token)) {
            return null;
        }

        return $address === $this->members->emailOf($user->memberId)?->value ? $user->memberId : null;
    }

    private function keyOf(string $value): string
    {
        return \hash_hmac('sha256', $value, $this->secret);
    }

    private static function networkOf(Request $request): string
    {
        $ip = $request->getClientIp();

        return null === $ip ? '' : IpUtils::anonymize($ip, self::BLANKED_IPV4_BYTES, self::BLANKED_IPV6_BYTES);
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
