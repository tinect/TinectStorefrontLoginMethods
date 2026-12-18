<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Event;

use Shopware\Core\System\SalesChannel\SalesChannelContext;

readonly class OAuthCustomerEmailUpdatedEvent
{
    public function __construct(
        public string $customerId,
        public string $clientId,
        public string $oldEmail,
        public string $newEmail,
        public SalesChannelContext $salesChannelContext,
    ) {
    }
}
