<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Exception;

final class OAuthEmailConfirmationRequiredException extends OAuthException
{
    public function getSnippetKey(): string
    {
        return 'tinect-oauth.error.emailConfirmationRequired';
    }
}
