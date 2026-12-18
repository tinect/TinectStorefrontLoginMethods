<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Service;

use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\Uuid\Uuid;
use Tinect\StorefrontLoginMethods\OAuth\Contract\ClientContract;
use Tinect\StorefrontLoginMethods\OAuth\Contract\ClientFactory;
use Tinect\StorefrontLoginMethods\OAuth\Database\OAuthClientCollection;
use Tinect\StorefrontLoginMethods\OAuth\Database\OAuthClientEntity;
use Tinect\StorefrontLoginMethods\OAuth\Exception\OAuthClientNotFoundException;

final readonly class ClientLoader
{
    /**
     * @param EntityRepository<OAuthClientCollection> $clientsRepository
     */
    public function __construct(
        private EntityRepository $clientsRepository,
        private ClientFactory $clientFactory,
    ) {
    }

    public function load(string $clientId, Context $context, ?OAuthClientEntity $entity = null): ClientContract
    {
        $entity ??= $this->getEntity($clientId, $context);

        return $this->clientFactory->create($entity->provider ?? '', $entity->config ?? []);
    }

    /**
     * @param bool $activeOnly false only where an inactive client must still be found, e.g. to remove a connection.
     *                         Logging in and connecting must never use an inactive client: deactivating a client is
     *                         how the merchant stops a compromised or misconfigured provider.
     */
    public function getEntity(string $clientId, Context $context, bool $activeOnly = true): OAuthClientEntity
    {
        if (!Uuid::isValid($clientId)) {
            throw new OAuthClientNotFoundException($clientId);
        }

        $criteria = new Criteria([$clientId]);
        if ($activeOnly) {
            $criteria->addFilter(new EqualsFilter('active', true));
        }

        /** @var OAuthClientCollection $entities */
        $entities = $this->clientsRepository->search($criteria, $context)->getEntities();
        $entity = $entities->first();

        if (!$entity instanceof OAuthClientEntity) {
            throw new OAuthClientNotFoundException($clientId);
        }

        return $entity;
    }

    public function getActiveClients(Context $context): OAuthClientCollection
    {
        $criteria = new Criteria();
        $criteria->addFilter(new EqualsFilter('active', true));

        /** @var OAuthClientCollection $entities */
        $entities = $this->clientsRepository->search($criteria, $context)->getEntities();

        return $entities;
    }
}
