<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\GraphQlServer\Model;

use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\UrlInterface;

/**
 * Url provider for graphql server
 *
 * @api
 */
class UrlProvider
{
    /**
     * @var UrlInterface
     */
    private $urlBuilder;

    /**
     * @var FormKey
     */
    private $formKey;

    /**
     * @param UrlInterface $urlBuilder
     * @param FormKey $formKey
     */
    public function __construct(
        UrlInterface $urlBuilder,
        FormKey $formKey
    ) {
        $this->urlBuilder = $urlBuilder;
        $this->formKey = $formKey;
    }

    /**
     * Get GraphQl server URL
     *
     * Embeds the current admin form key as a query parameter so that externally hosted
     * Admin UI SDK based frontends (which consume this URL as an opaque endpoint) carry it
     * on every request, allowing Gateway::_processUrlKeys() to validate POST requests.
     *
     * @return string
     */
    public function getUrl(): string
    {
        return $this->urlBuilder->getUrl(
            'graphqls/graphql/gateway',
            ['_query' => ['isAjax' => 'true', 'form_key' => $this->formKey->getFormKey()]]
        );
    }
}
