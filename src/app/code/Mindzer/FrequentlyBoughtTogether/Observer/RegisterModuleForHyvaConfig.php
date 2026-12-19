<?php

declare(strict_types=1);

namespace Mindzer\FrequentlyBoughtTogether\Observer;

use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Adds this module to Hyvä's generated config (app/etc/hyva-themes.json), so the
 * Tailwind build of any Hyvä theme picks up the utility classes used in our templates.
 * Without this, Tailwind purges classes it never saw and the block renders unstyled.
 */
class RegisterModuleForHyvaConfig implements ObserverInterface
{
    private const MODULE_NAME = 'Mindzer_FrequentlyBoughtTogether';

    public function __construct(
        private readonly ComponentRegistrar $componentRegistrar
    ) {
    }

    public function execute(Observer $observer): void
    {
        $config = $observer->getData('config');
        $extensions = $config->hasData('extensions') ? $config->getData('extensions') : [];

        $path = $this->componentRegistrar->getPath(ComponentRegistrar::MODULE, self::MODULE_NAME);
        // Hyvä expects the path relative to the Magento root.
        $extensions[] = ['src' => substr($path, strlen(BP) + 1)];

        $config->setData('extensions', $extensions);
    }
}
