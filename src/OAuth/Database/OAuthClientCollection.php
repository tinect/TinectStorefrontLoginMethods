<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Database;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<OAuthClientEntity>
 */
final class OAuthClientCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return OAuthClientEntity::class;
    }
}
