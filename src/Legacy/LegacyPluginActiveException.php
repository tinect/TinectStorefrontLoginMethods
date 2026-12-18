<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Legacy;

use Shopware\Core\Framework\HttpException;
use Symfony\Component\HttpFoundation\Response;

class LegacyPluginActiveException extends HttpException
{
    final public const CODE = 'TINECT_LOGIN__LEGACY_PLUGIN_ACTIVE';

    /**
     * @param list<LegacySource> $sources
     */
    public static function create(array $sources): self
    {
        $labels = implode(', ', array_map(static fn (LegacySource $source): string => '"' . $source->label() . '"', $sources));

        return new self(
            Response::HTTP_BAD_REQUEST,
            self::CODE,
            'Please deactivate these plugins first: {{ plugins }}. "Customer login: passkeys, social login & 2FA" replaces them and takes over their data when it is activated. "Two Factor Authentication" can stay active from version 9.0 on, it only protects administration users then.',
            ['plugins' => $labels]
        );
    }
}
