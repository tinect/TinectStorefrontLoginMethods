<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Login;

/**
 * When, from which device and from which connection a change of the login was made.
 * Enough for the customer to tell whether it was them, but not the full IP address (data minimisation).
 */
final readonly class AccountNoticeDetails
{
    public function __construct(
        public string $profileUrl,
        public string $createdAt,
        public string $ipAddress,
        public string $device,
    ) {
    }
}
