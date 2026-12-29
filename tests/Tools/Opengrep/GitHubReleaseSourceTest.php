<?php

declare(strict_types=1);

namespace App\Tests\Tools\Opengrep;

use App\Tools\Opengrep\GitHubReleaseSource;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SensitiveParameter;

final class GitHubReleaseSourceTest extends TestCase
{
    /**
     * PHP repeats a header at the address a redirect names, on any host.
     */
    #[Test]
    public function it_sends_the_token_without_following_a_redirect(): void
    {
        // @mago-expect lint:no-literal-password - a made-up token, sent nowhere
        $options = new GitHubReleaseSource(timeoutSeconds: 1.0, token: 'made-up')->options();

        $this->assertContains('Authorization: Bearer made-up', $options['header']);
        $this->assertSame(0, $options['follow_location']);
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function missingTokens(): iterable
    {
        yield 'no variable' => [null];
        yield 'an empty variable, as a workflow gives a token it does not have' => [''];
    }

    #[DataProvider('missingTokens')]
    #[Test]
    public function it_sends_no_authorization_header_without_a_token(#[SensitiveParameter] ?string $token): void
    {
        $options = new GitHubReleaseSource(timeoutSeconds: 1.0, token: $token)->options();

        $this->assertSame(
            ['Accept: application/vnd.github+json', 'User-Agent: buurtpreventie-opengrep-release'],
            $options['header'],
        );
    }
}
