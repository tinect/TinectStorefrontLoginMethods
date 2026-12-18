<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Event;

use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\Event\EventData\EventDataCollection;
use Shopware\Core\Framework\Event\EventData\ScalarValueType;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Tinect\StorefrontLoginMethods\Login\AccountNoticeDetails;
use Tinect\StorefrontLoginMethods\Login\Event\AbstractAccountNoticeEvent;

/**
 * Flow event to notify the customer when a social login account was connected, by the customer or by e-mail linking.
 */
class OAuthAccountConnectedEvent extends AbstractAccountNoticeEvent
{
    final public const EVENT_NAME = 'tinect_login.oauth.connected';

    final public const PROVIDER_NAME = 'providerName';

    public function __construct(
        SalesChannelContext $salesChannelContext,
        CustomerEntity $customer,
        private readonly string $providerName,
        AccountNoticeDetails $details,
    ) {
        parent::__construct($salesChannelContext, $customer, $details);
    }

    public function getName(): string
    {
        return self::EVENT_NAME;
    }

    public function getProviderName(): string
    {
        return $this->providerName;
    }

    public function getValues(): array
    {
        return [self::PROVIDER_NAME => $this->providerName] + parent::getValues();
    }

    public static function getAvailableData(): EventDataCollection
    {
        return parent::getAvailableData()
            ->add(self::PROVIDER_NAME, new ScalarValueType(ScalarValueType::TYPE_STRING));
    }
}
