<?php
/**
 * Copyright © Magento, Inc. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magento\GraphQlServer\Controller\Adminhtml\Graphql;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\GraphQl\Exception\ExceptionFormatter;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\GraphQlServer\Model\Server;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Backend\App\Action\Context;
use GraphQL\Language\Parser;
use GraphQL\Language\AST\OperationDefinitionNode;
use GraphQL\Error\SyntaxError;

/**
 * Graphql front controller
 */
class Gateway extends Action implements HttpGetActionInterface, HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @var SerializerInterface
     */
    private $jsonSerializer;

    /**
     * @var ExceptionFormatter
     */
    private $graphQlError;

    /**
     * @var JsonFactory
     */
    private $jsonFactory;

    /**
     * @var Server
     */
    private $server;

    /**
     * @param SerializerInterface $jsonSerializer
     * @param ExceptionFormatter $graphQlError
     * @param JsonFactory $jsonFactory
     * @param Server $server
     * @param Context $context
     */
    public function __construct(
        SerializerInterface $jsonSerializer,
        ExceptionFormatter $graphQlError,
        JsonFactory $jsonFactory,
        Server $server,
        Context $context
    ) {
        $this->jsonSerializer = $jsonSerializer;
        $this->graphQlError = $graphQlError;
        $this->jsonFactory = $jsonFactory;
        $this->server = $server;
        parent::__construct($context);
    }

    /**
     * @inheritDoc
     */
    public function execute()
    {
        $statusCode = 200;
        $jsonResult = $this->jsonFactory->create();
        $request = $this->getRequest();
        $data = $this->getDataFromRequest($request);
        $result = [];
        try {
            $query = $data['query'] ?? '';
            $variables = $data['variables'] ?? null;
            if ($request->isGet() && $this->isMutation($query)) {
                throw new GraphQlInputException(
                    __('Mutations are not allowed over GET requests.')
                );
            }
            $result = $this->server->execute($query, $variables);
        } catch (\Throwable $error) {
            $result['errors'] = isset($result['errors']) ? $result['errors'] : [];
            $result['errors'][] = $this->graphQlError->create($error);
            $statusCode = ExceptionFormatter::HTTP_GRAPH_QL_SCHEMA_ERROR_STATUS;
        }
        $jsonResult->setHttpResponseCode($statusCode);
        return $jsonResult->setData($result);
    }

    /**
     * @inheritDoc
     *
     * CSRF validation for this action is performed in {@see _processUrlKeys()} (the mechanism
     * used by all `Magento\Backend\App\AbstractAction` controllers), so defer to the default
     * framework behavior here instead of unconditionally reporting "valid".
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return null;
    }

    /**
     * @inheritDoc
     *
     * Always validates the admin form key on POST (mutating) requests and the secret key on
     * GET requests when `admin/security/use_form_key` is enabled, matching the behavior of
     * {@see \Magento\Backend\App\AbstractAction::_processUrlKeys()}, except that the form key
     * check is unconditional.
     */
    public function _processUrlKeys()
    {
        if (!$this->_auth->isLoggedIn()) {
            $this->getResponse()->representJson($this->formatError('Authentication failed'));
            return false;
        }

        $isValidFormKey = true;
        $isValidSecretKey = true;

        if ($this->getRequest()->isPost()) {
            $isValidFormKey = $this->_formKeyValidator->validate($this->getRequest());
        } elseif ($this->_backendUrl->useSecretKey()) {
            $isValidSecretKey = $this->_validateSecretKey();
        }

        if (!$isValidFormKey || !$isValidSecretKey) {
            $this->getResponse()->representJson($this->formatError('URL Key validation failed'));
            return false;
        }

        return true;
    }

    /**
     * Determine whether a GraphQL query string contains a mutation operation.
     *
     * Used to reject mutations submitted over GET. Malformed queries are treated as
     * non-mutations here because they will fail to execute anyway once parsed by the
     * query processor.
     *
     * @param string $query
     * @return bool
     */
    private function isMutation(string $query): bool
    {
        if (trim($query) === '') {
            return false;
        }

        try {
            $document = Parser::parse($query);
        } catch (SyntaxError $e) {
            return false;
        }

        foreach ($document->definitions as $definition) {
            if ($definition instanceof OperationDefinitionNode && $definition->operation === 'mutation') {
                return true;
            }
        }

        return false;
    }

    /**
     * @inheritDoc
     */
    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed('Magento_GraphQlServer::admin_graphql');
    }

    /**
     * Get data from request body or query string
     *
     * @param RequestInterface $request
     * @return array
     */
    private function getDataFromRequest(RequestInterface $request): array
    {
        /** @var Http $request */
        if ($request->isPost()) {
            $data = $this->jsonSerializer->unserialize($request->getContent());
        } elseif ($request->isGet()) {
            $data = $request->getParams();
            $data['variables'] = isset($data['variables']) ?
                $this->jsonSerializer->unserialize($data['variables']) : null;
            $data['variables'] = is_array($data['variables']) ?
                $data['variables'] : null;
        } else {
            return [];
        }
        return $data;
    }

    /**
     * Format GraphQL error
     *
     * @param string $message
     * @return string
     */
    public function formatError(string $message): string
    {
        return json_encode([
            'errors' => [
                [
                    'message' => $message
                ]
            ]
        ]);
    }
}
