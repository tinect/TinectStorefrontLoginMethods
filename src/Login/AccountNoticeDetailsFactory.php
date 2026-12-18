<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Login;

use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Tinect\StorefrontLoginMethods\Passkey\Service\DeviceDescriber;

final readonly class AccountNoticeDetailsFactory
{
    public function __construct(
        private RequestStack $requestStack,
        private UrlGeneratorInterface $urlGenerator,
        private DeviceDescriber $deviceDescriber,
    ) {
    }

    public function create(): AccountNoticeDetails
    {
        $request = $this->requestStack->getMainRequest();
        $clientIp = $request?->getClientIp();

        return new AccountNoticeDetails(
            $this->urlGenerator->generate('frontend.account.profile.page', [], UrlGeneratorInterface::ABSOLUTE_URL),
            (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            // IPv4 without the last octet, IPv6 reduced to the /48 prefix
            $clientIp === null ? '' : IpUtils::anonymize($clientIp, 1, 10),
            $this->deviceDescriber->describe($request?->headers->get('User-Agent')),
        );
    }
}
