<?php
declare(strict_types=1);

namespace Mindzer\SupplierProducts\Model\Api;

use Magento\Framework\Exception\LocalizedException;

/**
 * The supplier API could not be reached or returned something unusable.
 */
class ApiException extends LocalizedException
{
}
