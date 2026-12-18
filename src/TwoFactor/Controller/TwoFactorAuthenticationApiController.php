<?php

declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\TwoFactor\Controller;

use Shopware\Core\PlatformRequest;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\CustomerMethodResolver;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\SecretStorage;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\TrustedDeviceService;

/**
 * Customer 2FA in the administration. The 2FA of administration users stays in shopware6-two-factor-auth.
 */
#[AutoconfigureTag(name: 'controller.service_arguments')]
#[Route(path: '/api/_action/tinect-2fa', defaults: ['_routeScope' => ['api']])]
class TwoFactorAuthenticationApiController extends AbstractController
{
    public function __construct(
        private readonly SecretStorage $secretStorage,
        private readonly CustomerMethodResolver $customerMethodResolver,
        private readonly TrustedDeviceService $trustedDeviceService,
    ) {
    }

    #[Route(
        path: '/customer/{customerId}/status',
        name: 'api.action.tinect-2fa.customer.status',
        defaults: [PlatformRequest::ATTRIBUTE_ACL => ['customer:read']],
        methods: ['GET'],
    )]
    public function customerStatus(string $customerId): JsonResponse
    {
        $method = $this->customerMethodResolver->resolveForCustomer($customerId);

        return new JsonResponse([
            'enabled' => $method !== null,
            'method' => $method,
            // Enforced e-mail codes are no choice of the customer, so there is nothing to remove.
            'forced' => $method === CustomerMethodResolver::METHOD_EMAIL && !$this->secretStorage->hasCustomerEmail($customerId),
            'trustedDevices' => $this->trustedDeviceService->countDevices($customerId),
        ]);
    }

    #[Route(
        path: '/customer/{customerId}/secret',
        name: 'api.action.tinect-2fa.customer.secret.remove',
        defaults: [PlatformRequest::ATTRIBUTE_ACL => ['customer:update']],
        methods: ['DELETE'],
    )]
    public function removeCustomerSecret(string $customerId): JsonResponse
    {
        $this->secretStorage->removeCustomerSecret($customerId);
        $this->secretStorage->removeCustomerEmail($customerId);
        $this->trustedDeviceService->revokeAll($customerId);

        return new JsonResponse(['status' => 'OK']);
    }

    #[Route(
        path: '/customer/{customerId}/trusted-devices',
        name: 'api.action.tinect-2fa.customer.trusted-devices.remove',
        defaults: [PlatformRequest::ATTRIBUTE_ACL => ['customer:update']],
        methods: ['DELETE'],
    )]
    public function removeCustomerTrustedDevices(string $customerId): JsonResponse
    {
        $this->trustedDeviceService->revokeAll($customerId);

        return new JsonResponse(['status' => 'OK']);
    }
}
