<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Login\Event;

use Monolog\Level;
use Shopware\Core\Checkout\Customer\CustomerDefinition;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Content\Flow\Dispatching\Aware\ScalarValuesAware;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Event\CustomerAware;
use Shopware\Core\Framework\Event\EventData\EntityType;
use Shopware\Core\Framework\Event\EventData\EventDataCollection;
use Shopware\Core\Framework\Event\EventData\MailRecipientStruct;
use Shopware\Core\Framework\Event\EventData\ScalarValueType;
use Shopware\Core\Framework\Event\FlowEventAware;
use Shopware\Core\Framework\Event\MailAware;
use Shopware\Core\Framework\Event\SalesChannelAware;
use Shopware\Core\Framework\Event\ShopwareSalesChannelEvent;
use Shopware\Core\Framework\Log\LogAware;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Contracts\EventDispatcher\Event;
use Tinect\StorefrontLoginMethods\Login\AccountNoticeDetails;

/**
 * Flow event to tell the customer about a change of their login, so a change by someone else does not go unnoticed.
 * Carries when, from which device and from which (shortened) IP address it happened, see AccountNoticeDetails.
 */
abstract class AbstractAccountNoticeEvent extends Event implements SalesChannelAware, ShopwareSalesChannelEvent, CustomerAware, MailAware, ScalarValuesAware, FlowEventAware, LogAware
{
    final public const PROFILE_URL = 'profileUrl';

    final public const CREATED_AT = 'createdAt';

    final public const IP_ADDRESS = 'ipAddress';

    final public const DEVICE = 'device';

    public function __construct(
        private readonly SalesChannelContext $salesChannelContext,
        private readonly CustomerEntity $customer,
        private readonly AccountNoticeDetails $details,
    ) {
    }

    /**
     * @return array<string, scalar|array<mixed>|null>
     */
    public function getValues(): array
    {
        return [
            self::PROFILE_URL => $this->details->profileUrl,
            self::CREATED_AT => $this->details->createdAt,
            self::IP_ADDRESS => $this->details->ipAddress,
            self::DEVICE => $this->details->device,
        ];
    }

    public function getCustomer(): CustomerEntity
    {
        return $this->customer;
    }

    public function getCustomerId(): string
    {
        return $this->customer->getId();
    }

    public function getSalesChannelContext(): SalesChannelContext
    {
        return $this->salesChannelContext;
    }

    public function getContext(): Context
    {
        return $this->salesChannelContext->getContext();
    }

    public function getSalesChannelId(): string
    {
        return $this->salesChannelContext->getSalesChannelId();
    }

    public function getDetails(): AccountNoticeDetails
    {
        return $this->details;
    }

    public static function getAvailableData(): EventDataCollection
    {
        return (new EventDataCollection())
            ->add(CustomerAware::CUSTOMER, new EntityType(CustomerDefinition::class))
            ->add(self::PROFILE_URL, new ScalarValueType(ScalarValueType::TYPE_STRING))
            ->add(self::CREATED_AT, new ScalarValueType(ScalarValueType::TYPE_STRING))
            ->add(self::IP_ADDRESS, new ScalarValueType(ScalarValueType::TYPE_STRING))
            ->add(self::DEVICE, new ScalarValueType(ScalarValueType::TYPE_STRING));
    }

    public function getMailStruct(): MailRecipientStruct
    {
        return new MailRecipientStruct([
            $this->customer->getEmail() => trim($this->customer->getFirstName() . ' ' . $this->customer->getLastName()),
        ]);
    }

    /**
     * Without the IP address and device, so they are only sent to the customer and not kept in the event log
     */
    public function getLogData(): array
    {
        return [
            'customerId' => $this->customer->getId(),
            'customerNumber' => $this->customer->getCustomerNumber(),
        ];
    }

    public function getLogLevel(): Level
    {
        return Level::Notice;
    }
}
