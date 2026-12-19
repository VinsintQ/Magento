<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Typed access to the module's admin settings (Stores > Configuration > Mindzer > Supplier Products).
 */
class Config
{
    private const XML_PATH_ENABLED = 'mindzer_supplier_products/api/enabled';
    private const XML_PATH_API_URL = 'mindzer_supplier_products/api/api_url';
    private const XML_PATH_TOKEN = 'mindzer_supplier_products/api/token';
    private const XML_PATH_PRIVATE_KEY = 'mindzer_supplier_products/api/private_key';
    private const XML_PATH_TOKEN_HEADER = 'mindzer_supplier_products/api/token_header';
    private const XML_PATH_PRIVATE_KEY_HEADER = 'mindzer_supplier_products/api/private_key_header';
    private const XML_PATH_TIMEOUT = 'mindzer_supplier_products/api/timeout';
    private const XML_PATH_CACHE_LIFETIME = 'mindzer_supplier_products/api/cache_lifetime';
    private const XML_PATH_TITLE = 'mindzer_supplier_products/display/title';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly EncryptorInterface $encryptor
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    /**
     * Enabled and has everything needed to call the API.
     */
    public function isConfigured(): bool
    {
        return $this->isEnabled()
            && $this->getApiUrl() !== ''
            && $this->getToken() !== ''
            && $this->getPrivateKey() !== '';
    }

    public function getApiUrl(): string
    {
        return trim((string)$this->scopeConfig->getValue(self::XML_PATH_API_URL));
    }

    public function getToken(): string
    {
        return $this->getSecret(self::XML_PATH_TOKEN);
    }

    public function getPrivateKey(): string
    {
        return $this->getSecret(self::XML_PATH_PRIVATE_KEY);
    }

    public function getTokenHeader(): string
    {
        return trim((string)$this->scopeConfig->getValue(self::XML_PATH_TOKEN_HEADER)) ?: 'Token';
    }

    public function getPrivateKeyHeader(): string
    {
        return trim((string)$this->scopeConfig->getValue(self::XML_PATH_PRIVATE_KEY_HEADER)) ?: 'Private-Key';
    }

    public function getTimeout(): int
    {
        return max(1, (int)$this->scopeConfig->getValue(self::XML_PATH_TIMEOUT));
    }

    public function getCacheLifetime(): int
    {
        return max(60, (int)$this->scopeConfig->getValue(self::XML_PATH_CACHE_LIFETIME));
    }

    public function getTitle(?int $storeId = null): string
    {
        return trim((string)$this->scopeConfig->getValue(self::XML_PATH_TITLE, ScopeInterface::SCOPE_STORE, $storeId));
    }

    /**
     * Fingerprint of everything that changes the API response, used in cache keys so that
     * new credentials or a new URL never serve products cached under the old ones.
     */
    public function getFingerprint(): string
    {
        return sha1(implode('|', [
            $this->getApiUrl(),
            $this->getTokenHeader(),
            $this->getToken(),
            $this->getPrivateKeyHeader(),
            $this->getPrivateKey(),
        ]));
    }

    /**
     * Values saved through the admin are encrypted; values set with
     * `bin/magento config:set` on an encrypted field are encrypted too. A value
     * written straight into core_config_data is plain text, so fall back to it.
     */
    private function getSecret(string $path): string
    {
        $value = trim((string)$this->scopeConfig->getValue($path));
        if ($value === '') {
            return '';
        }
        $decrypted = (string)$this->encryptor->decrypt($value);

        return $decrypted !== '' ? $decrypted : $value;
    }
}
