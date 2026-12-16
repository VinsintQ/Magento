<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\ServicesIdGraphQlServer\Plugin;

use Magento\Backend\Model\Auth;
use Magento\Framework\AuthorizationInterface;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlAuthorizationException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;

/**
 * Requires the Commerce Services Connector ACL resource on every ServicesId GraphQL resolver.
 *
 * The admin GraphQL gateway only enforces Magento_GraphQlServer::admin_graphql at the controller
 * level (see \Magento\GraphQlServer\Controller\Adminhtml\Graphql\Gateway::_isAllowed()). That
 * resource grants access to the gateway itself, not to any specific resolver's underlying
 * resource. This plugin additionally requires Magento_ServicesId::configuration, the resource
 * enforced by the Commerce Services Connector page.
 *
 * Scoping note: this single plugin class is intentionally reused across the 7 affected
 * resolvers (see etc/adminhtml/di.xml), but it is bound per concrete resolver class, not to
 * the shared Magento\Framework\GraphQl\Query\ResolverInterface. Do NOT wire this plugin
 * against ResolverInterface itself — that would make Magento generate an interceptor for,
 * and invoke this check on, every GraphQL resolver in the application (including resolvers
 * owned by unrelated modules), which is both unnecessary overhead and out of this module's
 * authorization responsibility. Each new resolver added to this module's schema must get its
 * own <type> entry in di.xml for this check to apply to it.
 */
class RequireConnectorPermission
{
    private const CONNECTOR_RESOURCE = 'Magento_ServicesId::configuration';

    /**
     * @var Auth
     */
    private $adminAuth;

    /**
     * @var AuthorizationInterface
     */
    private $authorization;

    /**
     * @param Auth $adminAuth
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        Auth $adminAuth,
        AuthorizationInterface $authorization
    ) {
        $this->adminAuth = $adminAuth;
        $this->authorization = $authorization;
    }

    /**
     * Deny access to the intercepted ServicesId resolver unless the current admin has the Connector ACL.
     *
     * $subject is one of the 7 resolver classes this plugin is explicitly bound to in
     * etc/adminhtml/di.xml (never the interface) - no runtime class check is needed here.
     *
     * @param ResolverInterface $subject
     * @param Field $field
     * @param mixed $context
     * @param ResolveInfo $info
     * @param array|null $value
     * @param array|null $args
     * @return void
     * @throws GraphQlAuthorizationException
     */
    public function beforeResolve(
        ResolverInterface $subject,
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ): void {
        if (!$this->adminAuth->isLoggedIn() || !$this->authorization->isAllowed(self::CONNECTOR_RESOURCE)) {
            throw new GraphQlAuthorizationException(
                __('You are not authorized to access Commerce Services configuration.')
            );
        }
    }
}
