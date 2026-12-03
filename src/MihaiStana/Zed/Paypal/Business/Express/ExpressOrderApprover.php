<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Express;

use Generated\Shared\Transfer\PaypalApiErrorTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalRequestTransfer;
use Generated\Shared\Transfer\PaypalExpressApprovalResponseTransfer;
use Generated\Shared\Transfer\PaypalOrderActionRequestTransfer;
use Generated\Shared\Transfer\PaypalOrderResponseTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;

class ExpressOrderApprover implements ExpressOrderApproverInterface
{
    public const string ERROR_NAME_ORDER_MISMATCH = 'EXPRESS_ORDER_MISMATCH';

    public const string ERROR_NAME_ORDER_NOT_APPROVED = 'EXPRESS_ORDER_NOT_APPROVED';

    public const string ERROR_NAME_CURRENCY_MISMATCH = 'EXPRESS_CURRENCY_MISMATCH';

    public const string ERROR_NAME_SHIPPING_ADDRESS_MISSING = 'EXPRESS_SHIPPING_ADDRESS_MISSING';

    public function __construct(
        protected PaypalApiInterface $paypalApi,
        protected ExpressQuoteExpanderInterface $expressQuoteExpander,
    ) {
    }

    public function approveExpressOrder(PaypalExpressApprovalRequestTransfer $paypalExpressApprovalRequestTransfer): PaypalExpressApprovalResponseTransfer
    {
        $quoteTransfer = $paypalExpressApprovalRequestTransfer->getQuoteOrFail();
        $paypalOrderId = (string)$paypalExpressApprovalRequestTransfer->getPaypalOrderId();

        if ($paypalOrderId === '' || ($quoteTransfer->getUuid() === null && !$this->isSessionOrder($quoteTransfer, $paypalOrderId))) {
            return $this->createErrorResponse($quoteTransfer, (new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_ORDER_MISMATCH));
        }

        $paypalOrderResponseTransfer = $this->paypalApi->getOrder((new PaypalOrderActionRequestTransfer())->setPaypalOrderId($paypalOrderId));

        if ($paypalOrderResponseTransfer->getIsSuccessful() && !$this->isOrderOfQuote($quoteTransfer, $paypalOrderId, $paypalOrderResponseTransfer)) {
            return $this->createErrorResponse($quoteTransfer, (new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_ORDER_MISMATCH));
        }

        $paypalApiErrorTransfer = $this->validateOrder($paypalOrderResponseTransfer, $quoteTransfer);

        if ($paypalApiErrorTransfer !== null) {
            return $this->createErrorResponse($quoteTransfer, $paypalApiErrorTransfer);
        }

        return (new PaypalExpressApprovalResponseTransfer())
            ->setIsSuccessful(true)
            ->setQuote($this->expressQuoteExpander->expandWithApprovedOrder($quoteTransfer, $paypalOrderResponseTransfer));
    }

    /**
     * Yves remembers the created order in the session quote; headless carts are identified by the uuid PayPal
     * stores as `custom_id`.
     */
    protected function isOrderOfQuote(QuoteTransfer $quoteTransfer, string $paypalOrderId, PaypalOrderResponseTransfer $paypalOrderResponseTransfer): bool
    {
        if ($this->isSessionOrder($quoteTransfer, $paypalOrderId)) {
            return true;
        }

        $customId = $paypalOrderResponseTransfer->getCustomId();

        return $customId !== null && $quoteTransfer->getUuid() !== null && hash_equals($quoteTransfer->getUuid(), $customId);
    }

    protected function isSessionOrder(QuoteTransfer $quoteTransfer, string $paypalOrderId): bool
    {
        $expressOrderId = $quoteTransfer->getPayment()?->getPaypal()?->getExpressOrderId();

        return $expressOrderId !== null && hash_equals($expressOrderId, $paypalOrderId);
    }

    protected function validateOrder(PaypalOrderResponseTransfer $paypalOrderResponseTransfer, QuoteTransfer $quoteTransfer): ?PaypalApiErrorTransfer
    {
        if (!$paypalOrderResponseTransfer->getIsSuccessful()) {
            return $paypalOrderResponseTransfer->getError() ?? new PaypalApiErrorTransfer();
        }

        if ($paypalOrderResponseTransfer->getStatus() !== PaypalConfig::PAYPAL_ORDER_STATUS_APPROVED) {
            return (new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_ORDER_NOT_APPROVED);
        }

        // PayPal cannot change the currency of an order, so the final amount could not be patched.
        if ($paypalOrderResponseTransfer->getCurrencyCode() !== $quoteTransfer->getCurrency()?->getCode()) {
            return (new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_CURRENCY_MISMATCH);
        }

        if ($paypalOrderResponseTransfer->getShippingAddress() === null) {
            return (new PaypalApiErrorTransfer())->setName(static::ERROR_NAME_SHIPPING_ADDRESS_MISSING);
        }

        return null;
    }

    protected function createErrorResponse(QuoteTransfer $quoteTransfer, PaypalApiErrorTransfer $paypalApiErrorTransfer): PaypalExpressApprovalResponseTransfer
    {
        return (new PaypalExpressApprovalResponseTransfer())
            ->setIsSuccessful(false)
            ->setQuote($quoteTransfer)
            ->setError($paypalApiErrorTransfer);
    }
}
