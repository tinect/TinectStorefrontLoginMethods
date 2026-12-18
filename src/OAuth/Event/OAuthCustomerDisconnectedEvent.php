<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Event;

use Shopware\Core\System\SalesChannel\SalesChannelContext;

readonly class OAuthCustomerDisconnectedEvent
{
    public function __construct(
        public string $customerId,
        public string $clientId,
        public SalesChannelContext $salesChannelContext,
    ) {
    }
}
