<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Event;

use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Tinect\StorefrontLoginMethods\OAuth\Contract\User;

readonly class OAuthCustomerRegisteredEvent
{
    public function __construct(
        public string $customerId,
        public string $clientId,
        public User $user,
        public SalesChannelContext $salesChannelContext,
    ) {
    }
}
