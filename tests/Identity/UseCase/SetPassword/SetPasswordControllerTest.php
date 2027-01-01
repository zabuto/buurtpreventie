<?php

declare(strict_types=1);

namespace App\Tests\Identity\UseCase\SetPassword;

use App\Membership\Domain\Member;
use App\Tests\Identity\Infrastructure\Security\PasswordLoginTestCase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\BrowserKit\Cookie;

/**
 * A forgotten password, the whole way: the member logs in with a code, sets a new password without the old one, and
 * every other session and remembered device ends while the one that set it stays.
 */
#[Group('functional')]
final class SetPasswordControllerTest extends PasswordLoginTestCase
{
    // @mago-expect lint:no-literal-password - a made-up password the member sets
    private const string NEW_PASSWORD = 'een nieuw lang wachtwoord';

    #[Test]
    public function it_sets_a_new_password_after_a_login_with_a_code_without_the_old_one(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        $jan = self::memberWithPassword();
        self::logInWithCode($client, $jan);

        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);

        self::assertResponseStatusCodeSame(204);
        self::logIn($client, 'jan@example.org', self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(204);
    }

    #[Test]
    public function it_takes_the_old_password_no_more(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::logInWithCode($client, self::memberWithPassword());
        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);

        self::logIn($client, 'jan@example.org', self::PASSWORD);

        self::assertResponseStatusCodeSame(401);
    }

    #[Test]
    public function it_keeps_the_session_that_set_it_with_its_remembered_device(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::logInWithCode($client, self::memberWithPassword(), rememberMe: true);

        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);

        $client->request('GET', '/api/v1/_probe-identity');
        self::assertResponseIsSuccessful();
        $client->getCookieJar()->expire('MOCKSESSID');
        $client->request('GET', '/api/v1/_probe-identity');
        self::assertResponseIsSuccessful();
    }

    #[Test]
    public function it_ends_a_session_on_another_device(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        $jan = self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD);
        $otherDevice = self::cookie($client, 'MOCKSESSID');
        $client->getCookieJar()->clear();
        self::logInWithCode($client, $jan);

        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);

        $client->getCookieJar()->clear();
        $client->getCookieJar()->set($otherDevice);
        $client->request('GET', '/api/v1/_probe-identity');
        self::assertResponseStatusCodeSame(401);
    }

    #[Test]
    public function it_ends_a_remembered_device_other_than_the_one_that_set_it(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        $jan = self::memberWithPassword();
        self::logIn($client, 'jan@example.org', self::PASSWORD, rememberMe: true);
        $otherDevice = self::cookie($client, '__Host-buurtpreventie_remember');
        $client->getCookieJar()->clear();
        self::logInWithCode($client, $jan);

        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);

        $client->getCookieJar()->clear();
        $client->getCookieJar()->set($otherDevice);
        $client->request('GET', '/api/v1/_probe-identity');
        self::assertResponseStatusCodeSame(401);
    }

    /**
     * A new password is what a member reaches for when somebody else may be using their session.
     */
    #[Test]
    public function it_gives_the_session_that_set_the_password_a_new_id_and_ends_the_earlier_one(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::logInWithCode($client, self::memberWithPassword());
        $copy = \array_values($client->getCookieJar()->all());

        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);

        $client->request('GET', '/api/v1/_probe-identity');
        $current = $client->getResponse()->getStatusCode();
        self::useCookies($client, $copy);
        $client->request('GET', '/api/v1/_probe-identity');
        $this->assertSame([200, 401], [$current, $client->getResponse()->getStatusCode()]);
    }

    #[Test]
    public function it_refuses_a_new_password_in_a_session_that_is_not_recent(): void
    {
        $client = self::createClient();
        self::actingAs($client);

        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);

        self::assertResponseStatusCodeSame(403);
        $this->assertSame('urn:buurtpreventie:problem:reauthentication_required', self::json($client)['type'] ?? null);
    }

    /**
     * One confirmation covers a second try, so a password that is refused costs no new code.
     */
    #[Test]
    public function it_sets_the_first_password_of_a_member_after_one_confirmation_with_a_code_and_a_refused_try(): void
    {
        $client = self::client();
        $member = self::actingAs($client);
        self::challenge($member);
        $client->jsonRequest('POST', '/api/v1/auth/confirm', ['challengeId' => self::CHALLENGE, 'code' => '48291375']);
        // @mago-expect lint:no-literal-password - a password on the list of common passwords
        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => 'Dit wachtwoord is geheim']);
        self::assertResponseStatusCodeSame(422);

        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => self::NEW_PASSWORD]);

        self::assertResponseStatusCodeSame(204);
        self::logIn($client, 'ingelogd@example.org', self::NEW_PASSWORD);
        self::assertResponseStatusCodeSame(204);
    }

    #[Test]
    public function it_refuses_a_password_shorter_than_15_characters(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::logInWithCode($client, self::memberWithPassword());

        // @mago-expect lint:no-literal-password - a made-up password that is too short
        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => 'te kort']);

        self::assertResponseStatusCodeSame(422);
        /** @var array{violations: list<array{field: string}>} $problem */
        $problem = self::json($client);
        $this->assertSame(['password'], \array_column($problem['violations'], 'field'));
    }

    #[Test]
    public function it_refuses_a_common_password_as_too_easy_to_guess(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::logInWithCode($client, self::memberWithPassword());

        // @mago-expect lint:no-literal-password - a password on the list of common passwords
        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => 'Dit wachtwoord is geheim'], ['HTTP_ACCEPT_LANGUAGE' => 'nl-NL']);

        self::assertResponseStatusCodeSame(422);
        $this->assertSame(
            ['urn:buurtpreventie:problem:password_too_weak', 'Dit wachtwoord is te makkelijk te raden. Kies andere woorden.'],
            [self::json($client)['type'] ?? null, self::json($client)['title'] ?? null],
        );
    }

    #[Test]
    public function it_refuses_a_password_with_the_members_own_name(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        self::logInWithCode($client, self::memberWithPassword(name: 'Jan Bakker'));

        // @mago-expect lint:no-literal-password - a made-up password holding the member's surname
        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => 'Bakker fietst elke avond']);

        $this->assertSame('urn:buurtpreventie:problem:password_too_weak', self::json($client)['type'] ?? null);
    }

    #[Test]
    public function it_refuses_a_body_that_names_a_member(): void
    {
        $client = self::client(['HTTPS' => 'on']);
        $piet = self::memberWithPassword('piet@example.org', 'Piet de Vries', 'Piet V.');
        self::logInWithCode($client, self::memberWithPassword());

        $client->jsonRequest('PUT', '/api/v1/me/password', ['password' => self::NEW_PASSWORD, 'memberId' => $piet->id()->toRfc4122()]);

        self::assertResponseStatusCodeSame(422);
        self::logIn($client, 'piet@example.org', self::PASSWORD);
        self::assertResponseStatusCodeSame(204);
    }

    private static function logInWithCode(KernelBrowser $client, Member $member, bool $rememberMe = false): void
    {
        self::challenge($member);
        $client->jsonRequest('POST', '/api/v1/auth/login-code/verify', ['challengeId' => self::CHALLENGE, 'code' => '48291375', 'rememberMe' => $rememberMe]);
        self::assertResponseStatusCodeSame(204);
    }

    private static function cookie(KernelBrowser $client, string $name): Cookie
    {
        $cookie = $client->getCookieJar()->get($name, '/', 'localhost');
        self::assertNotNull($cookie);

        return $cookie;
    }
}
