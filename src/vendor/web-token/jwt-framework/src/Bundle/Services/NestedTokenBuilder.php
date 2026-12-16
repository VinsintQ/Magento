<?php

declare(strict_types=1);

namespace Jose\Bundle\JoseFramework\Services;

use Jose\Bundle\JoseFramework\Event\NestedTokenIssuedEvent;
use Jose\Component\Encryption\JWEBuilderInterface;
use Jose\Component\Encryption\Serializer\JWESerializerManager;
use Jose\Component\NestedToken\NestedTokenBuilder as BaseNestedTokenBuilder;
use Jose\Component\Signature\JWSBuilderInterface;
use Jose\Component\Signature\Serializer\JWSSerializerManager;
use Override;
use Psr\EventDispatcher\EventDispatcherInterface;

/**
 * @deprecated since 4.3.0, use EventDispatchingNestedTokenBuilder instead. The class extends a service of
 * the library that will be final in 5.0.0.
 */
final class NestedTokenBuilder extends BaseNestedTokenBuilder
{
    public function __construct(
        JWEBuilderInterface $jweBuilder,
        JWESerializerManager $jweSerializerManager,
        JWSBuilderInterface $jwsBuilder,
        JWSSerializerManager $jwsSerializerManager,
        private readonly EventDispatcherInterface $eventDispatcher
    ) {
        parent::__construct($jweBuilder, $jweSerializerManager, $jwsBuilder, $jwsSerializerManager);
    }

    #[Override]
    public function create(
        string $payload,
        array $signatures,
        string $jws_serialization_mode,
        array $jweSharedProtectedHeader,
        array $jweSharedHeader,
        array $recipients,
        string $jwe_serialization_mode,
        ?string $aad = null
    ): string {
        $nestedToken = parent::create(
            $payload,
            $signatures,
            $jws_serialization_mode,
            $jweSharedProtectedHeader,
            $jweSharedHeader,
            $recipients,
            $jwe_serialization_mode,
            $aad
        );
        $this->eventDispatcher->dispatch(new NestedTokenIssuedEvent($nestedToken));

        return $nestedToken;
    }
}
