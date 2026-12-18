<?php

declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\TwoFactor\Service;

use Shopware\Core\System\SystemConfig\SystemConfigService;
use Tinect\StorefrontLoginMethods\Login\LoginMethod;

readonly class ConfigurationService
{
    public const CONFIGURATION_KEY = 'TinectStorefrontLoginMethods.config.';

    public function __construct(private SystemConfigService $systemConfig)
    {
    }

    public function isStorefrontEnabled(?string $salesChannelId = null): bool
    {
        return $this->systemConfig->getBool(self::CONFIGURATION_KEY . 'twoFactorEnabled', $salesChannelId);
    }

    public function isStorefrontForced(?string $salesChannelId = null): bool
    {
        return $this->systemConfig->getBool(self::CONFIGURATION_KEY . 'twoFactorForce', $salesChannelId);
    }

    /**
     * Whether enforcing applies to a customer with this e-mail address: for all customers or for the domain.
     */
    public function isStorefrontForcedForEmail(string $email, ?string $salesChannelId = null): bool
    {
        if ($this->isStorefrontForced($salesChannelId)) {
            return true;
        }

        $domains = $this->getStorefrontForceDomains($salesChannelId);
        if ($domains === []) {
            return false;
        }

        $position = strrpos($email, '@');
        if ($position === false) {
            return false;
        }

        $domain = self::normalizeDomain(substr($email, $position + 1));

        return $domain !== '' && \in_array($domain, $domains, true);
    }

    /**
     * Normalized domains of the "Enforce 2FA for e-mail domains" option: lowercase, punycode, without a leading "@".
     *
     * @return list<string>
     */
    public function getStorefrontForceDomains(?string $salesChannelId = null): array
    {
        $value = $this->systemConfig->getString(self::CONFIGURATION_KEY . 'twoFactorForceDomains', $salesChannelId);

        $domains = [];
        foreach (preg_split('/[\s,;]+/', $value) ?: [] as $domain) {
            $domain = self::normalizeDomain($domain);
            if ($domain !== '') {
                $domains[$domain] = $domain;
            }
        }

        return array_values($domains);
    }

    /**
     * Whether a login with this method asks for the second factor. A passkey is a second factor of its own, and
     * social login providers usually have their own; both can be turned off per sales channel.
     * Unset counts as on (skip), like the defaults in config.xml.
     * A login with a code by e-mail has no option: it replaces the password, not the second factor.
     */
    public function isSkippedAfter(LoginMethod $method, ?string $salesChannelId = null): bool
    {
        $key = match ($method) {
            LoginMethod::Passkey => 'twoFactorSkipAfterPasskey',
            LoginMethod::OAuth => 'twoFactorSkipAfterOAuth',
            LoginMethod::EmailCode => null,
        };

        if ($key === null) {
            return false;
        }

        return $this->systemConfig->get(self::CONFIGURATION_KEY . $key, $salesChannelId) !== false;
    }

    public function isEmailCodeLoginEnabled(?string $salesChannelId = null): bool
    {
        return $this->systemConfig->getBool(self::CONFIGURATION_KEY . 'emailCodeLoginEnabled', $salesChannelId);
    }

    public function getStorefrontTrustedDeviceDays(?string $salesChannelId = null): int
    {
        return max(0, $this->systemConfig->getInt(self::CONFIGURATION_KEY . 'twoFactorTrustedDeviceDays', $salesChannelId));
    }

    public function getStorefrontCompany(?string $salesChannelId = null): string
    {
        return $this->systemConfig->getString(self::CONFIGURATION_KEY . 'twoFactorCompany', $salesChannelId);
    }

    private static function normalizeDomain(string $domain): string
    {
        $domain = rtrim(ltrim(trim($domain), '@'), '.');
        if ($domain === '') {
            return '';
        }

        // Shopware stores e-mail addresses with internationalized domains in punycode.
        if (!mb_check_encoding($domain, 'ASCII')) {
            $ascii = idn_to_ascii($domain);
            if (\is_string($ascii)) {
                $domain = $ascii;
            }
        }

        return strtolower($domain);
    }
}
