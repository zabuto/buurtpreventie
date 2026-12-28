<?php

declare(strict_types=1);

namespace App\Tests\Support;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\ExpectationFailedException;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[Group('functional')]
final class DescribedApiClientTest extends ApiTestCase
{
    /**
     * Every endpoint test relies on this: the client of ApiTestCase itself refuses the answer, without an assertion.
     */
    #[Test]
    public function an_answer_that_differs_from_the_description_fails_the_request(): void
    {
        $client = self::createClient();
        $dispatcher = self::getContainer()->get('event_dispatcher');
        // @phpstan-ignore staticMethod.alreadyNarrowedType (PHPStan reads the type from the container, Mago does not)
        self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->addListener(KernelEvents::RESPONSE, static function (ResponseEvent $event): void {
            $event->setResponse(new JsonResponse(['mood' => 'fine']));
        });

        $this->expectException(ExpectationFailedException::class);
        $this->expectExceptionMessageIsOrContains('GET /api/v1/health');

        $client->request('GET', '/api/v1/health');
    }

    #[Test]
    public function a_refused_api_token_gets_an_answer_without_a_body(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/v1/rounds', server: ['HTTP_AUTHORIZATION' => 'Bearer refused']);

        self::assertSame([401, ''], [$client->getResponse()->getStatusCode(), $client->getResponse()->getContent()]);
    }
}
