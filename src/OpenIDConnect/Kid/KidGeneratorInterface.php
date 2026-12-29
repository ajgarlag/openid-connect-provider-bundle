<?php

declare(strict_types=1);

namespace Ajgarlag\Bundle\OpenIDConnectProviderBundle\OpenIDConnect\Kid;

interface KidGeneratorInterface
{
    /**
     * @return non-empty-string
     */
    public function generate(): string;
}
