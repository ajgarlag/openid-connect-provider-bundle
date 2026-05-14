<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\Utils;

final class Base64Url
{
    /**
     * @return ($value is non-empty-string ? non-empty-string : string)
     */
    public static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    public static function decode(string $value): string
    {
        if (false === $result = base64_decode(strtr($value, '-_', '+/'), true)) {
            throw new \UnexpectedValueException('Invalid Base64URL value');
        }

        return $result;
    }
}
