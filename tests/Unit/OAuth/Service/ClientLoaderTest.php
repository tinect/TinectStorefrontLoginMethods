<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Tests\Unit\OAuth\Service;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Tinect\StorefrontLoginMethods\OAuth\Contract\ClientFactory;
use Tinect\StorefrontLoginMethods\OAuth\Contract\ClientProviderRepositoryContract;
use Tinect\StorefrontLoginMethods\OAuth\Database\OAuthClientCollection;
use Tinect\StorefrontLoginMethods\OAuth\Database\OAuthClientEntity;
use Tinect\StorefrontLoginMethods\OAuth\Exception\OAuthClientNotFoundException;
use Tinect\StorefrontLoginMethods\OAuth\Service\ClientLoader;

final class ClientLoaderTest extends TestCase
{
    private const CLIENT_ID = '0198c1a1d7aa7d55b3b3c1a1d7aa7d55';

    public function testOnlyFindsActiveClientsByDefault(): void
    {
        $criteria = null;
        $loader = $this->createLoader($criteria, found: true);

        $loader->getEntity(self::CLIENT_ID, Context::createDefaultContext());

        static::assertInstanceOf(Criteria::class, $criteria);
        static::assertEquals([new EqualsFilter('active', true)], $criteria->getFilters());
    }

    public function testDeactivatedClientIsNotFound(): void
    {
        $criteria = null;
        $loader = $this->createLoader($criteria, found: false);

        $this->expectException(OAuthClientNotFoundException::class);

        $loader->getEntity(self::CLIENT_ID, Context::createDefaultContext());
    }

    public function testFindsInactiveClientsWhenAsked(): void
    {
        $criteria = null;
        $loader = $this->createLoader($criteria, found: true);

        $loader->getEntity(self::CLIENT_ID, Context::createDefaultContext(), activeOnly: false);

        static::assertInstanceOf(Criteria::class, $criteria);
        static::assertSame([], $criteria->getFilters());
    }

    public function testInvalidIdIsNotFound(): void
    {
        $criteria = null;
        $loader = $this->createLoader($criteria, found: true);

        try {
            $loader->getEntity('not-a-uuid', Context::createDefaultContext());
            static::fail('An invalid client id must not be looked up.');
        } catch (OAuthClientNotFoundException) {
            static::assertNull($criteria);
        }
    }

    private function createLoader(?Criteria &$criteria, bool $found): ClientLoader
    {
        $entity = new OAuthClientEntity();
        $entity->id = self::CLIENT_ID;
        $entity->setUniqueIdentifier(self::CLIENT_ID);

        $result = static::createStub(EntitySearchResult::class);
        $result->method('getEntities')->willReturn(new OAuthClientCollection($found ? [$entity] : []));

        $repository = static::createStub(EntityRepository::class);
        $repository->method('search')->willReturnCallback(static function (Criteria $searched) use (&$criteria, $result): EntitySearchResult {
            $criteria = $searched;

            return $result;
        });

        return new ClientLoader($repository, new ClientFactory(new ClientProviderRepositoryContract([])));
    }
}
