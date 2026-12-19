<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model\Api;

use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Mindzer\SupplierProducts\Model\Config;

/**
 * Thin HTTP layer: one authenticated GET, returns the decoded JSON body.
 */
class Client
{
    private const MAX_ERROR_BODY = 300;

    public function __construct(
        private readonly CurlFactory $curlFactory,
        private readonly Config $config,
        private readonly Json $json
    ) {
    }

    /**
     * @return array Decoded JSON payload
     * @throws ApiException
     */
    public function get(string $url): array
    {
        $timeout = $this->config->getTimeout();

        $curl = $this->curlFactory->create();
        $curl->setTimeout($timeout);
        $curl->setOption(CURLOPT_CONNECTTIMEOUT, min(5, $timeout));
        $curl->addHeader('Accept', 'application/json');
        $curl->addHeader($this->config->getTokenHeader(), $this->config->getToken());
        $curl->addHeader($this->config->getPrivateKeyHeader(), $this->config->getPrivateKey());

        try {
            $curl->get($url);
        } catch (\Exception $e) {
            throw new ApiException(__('Supplier API request to %1 failed: %2', $url, $e->getMessage()), $e);
        }

        $status = (int)$curl->getStatus();
        $body = (string)$curl->getBody();

        if ($status < 200 || $status >= 300) {
            throw new ApiException(__(
                'Supplier API returned HTTP %1 for %2: %3',
                $status,
                $url,
                mb_substr(trim($body), 0, self::MAX_ERROR_BODY)
            ));
        }

        try {
            $payload = $this->json->unserialize($body);
        } catch (\InvalidArgumentException $e) {
            throw new ApiException(__(
                'Supplier API returned a response that is not valid JSON: %1',
                mb_substr(trim($body), 0, self::MAX_ERROR_BODY)
            ), $e);
        }

        if (!is_array($payload)) {
            throw new ApiException(__('Supplier API returned JSON that is not a list or an object.'));
        }

        return $payload;
    }
}
