<?php

declare(strict_types=1);

use App\Security\CsrfToken;
use PHPUnit\Framework\TestCase;

final class CsrfTokenTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testIssuesAStableTokenForTheSession(): void
    {
        $first = CsrfToken::issue();

        self::assertSame($first, CsrfToken::issue());
        self::assertSame(64, strlen($first));
    }

    public function testRejectsMissingAndInvalidTokens(): void
    {
        CsrfToken::issue();

        self::assertFalse(CsrfToken::validate(null));
        self::assertFalse(CsrfToken::validate('invalid-token'));
    }

    public function testAcceptsTheIssuedToken(): void
    {
        $token = CsrfToken::issue();

        self::assertTrue(CsrfToken::validate($token));
    }

    public function testInvalidatesTheCurrentToken(): void
    {
        $originalToken = CsrfToken::issue();
        CsrfToken::invalidate();

        self::assertNotSame($originalToken, CsrfToken::issue());
    }
}
