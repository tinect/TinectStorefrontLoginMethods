<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Tests\Unit\OAuth\Controller;

use PHPUnit\Framework\TestCase;
use Tinect\StorefrontLoginMethods\OAuth\Controller\OAuthIntent;

final class OAuthIntentTest extends TestCase
{
    public function testLoginSuccessRoute(): void
    {
        self::assertSame('frontend.account.home.page', OAuthIntent::LOGIN->successRoute());
    }

    public function testLoginErrorRoute(): void
    {
        self::assertSame('frontend.account.login.page', OAuthIntent::LOGIN->errorRoute());
    }

    public function testConnectSuccessRoute(): void
    {
        self::assertSame('frontend.account.profile.page', OAuthIntent::CONNECT->successRoute());
    }

    public function testConnectErrorRoute(): void
    {
        self::assertSame('frontend.account.profile.page', OAuthIntent::CONNECT->errorRoute());
    }
}