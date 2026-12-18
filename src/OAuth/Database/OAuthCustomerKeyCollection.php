<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Database;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<OAuthCustomerKeyEntity>
 */
final class OAuthCustomerKeyCollection extends EntityCollection
{
    protected function getExpectedClass(): string
    {
        return OAuthCustomerKeyEntity::class;
    }
}
