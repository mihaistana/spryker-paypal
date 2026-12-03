<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business\Checkout;

use Generated\Shared\Transfer\CheckoutErrorTransfer;
use Generated\Shared\Transfer\CheckoutResponseTransfer;
use Generated\Shared\Transfer\PaypalCreateOrderRequestTransfer;
use Generated\Shared\Transfer\QuoteTransfer;
use Generated\Shared\Transfer\SaveOrderTransfer;
use MihaiStana\Shared\Paypal\PaypalConfig as SharedPaypalConfig;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderFinalizerInterface;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderCreatorInterface;
use MihaiStana\Zed\Paypal\PaypalConfig;
use Spryker\Shared\Log\LoggerTrait;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;
use Throwable;

class CheckoutResponseExpander implements CheckoutResponseExpanderInterface
{
    use LoggerTrait;

    protected const string MESSAGE_INVALID_APPROVE_URL = 'PayPal returned an approve link with an unexpected host.';

    protected const string MESSAGE_CREATE_ORDER_FAILED = 'Creating the PayPal order failed unexpectedly.';

    protected const string MESSAGE_EXPRESS_FINALIZATION_FAILED = 'Updating the PayPal express order failed unexpectedly.';

    protected const string MESSAGE_EXPRESS_RETURN_URL_MISSING = 'No PayPal return URL for the express order; the payment is completed by the synchronization.';

    protected const string QUERY_PARAMETER_TOKEN = 'token';

    public function __construct(
        protected PaypalOrderCreatorInterface $paypalOrderCreator,
        protected ExpressOrderFinalizerInterface $expressOrderFinalizer,
        protected PaypalConfig $paypalConfig,
        protected LocaleFacadeInterface $localeFacade,
    ) {
    }

    public function expandWithPaypalRedirect(QuoteTransfer $quoteTransfer, CheckoutResponseTransfer $checkoutResponseTransfer): CheckoutResponseTransfer
    {
        $paymentTransfer = $quoteTransfer->getPayment();
        $saveOrderTransfer = $checkoutResponseTransfer->getSaveOrder();

        if (
            $paymentTransfer === null
            || $paymentTransfer->getPaymentSelection() !== SharedPaypalConfig::PAYMENT_METHOD_PAYPAL
            || !$checkoutResponseTransfer->getIsSuccess()
            || $saveOrderTransfer === null
        ) {
            return $checkoutResponseTransfer;
        }

        $quotePaypalPaymentTransfer = $paymentTransfer->getPaypal();

        if ($quotePaypalPaymentTransfer?->getPaypalOrderId() !== null) {
            return $this->expandWithExpressReturn($quoteTransfer, $checkoutResponseTransfer, $saveOrderTransfer);
        }

        try {
            $paypalOrderResponseTransfer = $this->paypalOrderCreator->createOrder(
                (new PaypalCreateOrderRequestTransfer())
                    ->setQuote($quoteTransfer)
                    ->setIdSalesOrder($saveOrderTransfer->getIdSalesOrder())
                    ->setOrderReference($saveOrderTransfer->getOrderReference())
                    ->setReturnUrl($quotePaypalPaymentTransfer?->getReturnUrl() ?? $this->paypalConfig->getDefaultReturnUrl())
                    ->setCancelUrl($quotePaypalPaymentTransfer?->getCancelUrl() ?? $this->paypalConfig->getDefaultCancelUrl())
                    ->setLocale($quotePaypalPaymentTransfer?->getLocale() ?? $this->localeFacade->getCurrentLocaleName()),
            );
        } catch (Throwable $throwable) {
            // The order is already placed: never report success without a PayPal redirect.
            $this->getLogger()->error(static::MESSAGE_CREATE_ORDER_FAILED, [
                'orderReference' => $saveOrderTransfer->getOrderReference(),
                'exception' => $throwable,
            ]);

            return $this->addError($checkoutResponseTransfer);
        }

        $approveUrl = $paypalOrderResponseTransfer->getApproveUrl();

        if (!$paypalOrderResponseTransfer->getIsSuccessful() || $approveUrl === null || !$this->isAllowedApproveUrl($approveUrl)) {
            return $this->addError($checkoutResponseTransfer);
        }

        return $checkoutResponseTransfer
            ->setIsExternalRedirect(true)
            ->setRedirectUrl($approveUrl);
    }

    /**
     * The buyer already approved on PayPal. The order is updated to the final amount and the buyer is sent to the
     * return URL, which completes the payment exactly like after a redirect, including the failure handling.
     * A failed update is not reported here: the payment is `create_failed`, the return answers with a failure
     * and the OMS cancels the order.
     */
    protected function expandWithExpressReturn(
        QuoteTransfer $quoteTransfer,
        CheckoutResponseTransfer $checkoutResponseTransfer,
        SaveOrderTransfer $saveOrderTransfer,
    ): CheckoutResponseTransfer {
        $paypalOrderId = $quoteTransfer->getPaymentOrFail()->getPaypalOrFail()->getPaypalOrderIdOrFail();

        try {
            $this->expressOrderFinalizer->finalizeExpressOrder($quoteTransfer, $saveOrderTransfer);
        } catch (Throwable $throwable) {
            $this->getLogger()->error(static::MESSAGE_EXPRESS_FINALIZATION_FAILED, [
                'orderReference' => $saveOrderTransfer->getOrderReference(),
                'exception' => $throwable,
            ]);
        }

        $returnUrl = $quoteTransfer->getPaymentOrFail()->getPaypalOrFail()->getReturnUrl() ?? $this->paypalConfig->getDefaultReturnUrl();

        if ($returnUrl === null) {
            $this->getLogger()->warning(static::MESSAGE_EXPRESS_RETURN_URL_MISSING, ['orderReference' => $saveOrderTransfer->getOrderReference()]);

            return $checkoutResponseTransfer;
        }

        return $checkoutResponseTransfer
            ->setIsExternalRedirect(true)
            ->setRedirectUrl($this->appendToken($returnUrl, $paypalOrderId));
    }

    protected function appendToken(string $url, string $paypalOrderId): string
    {
        return sprintf(
            '%s%s%s',
            $url,
            str_contains($url, '?') ? '&' : '?',
            http_build_query([static::QUERY_PARAMETER_TOKEN => $paypalOrderId]),
        );
    }

    protected function isAllowedApproveUrl(string $approveUrl): bool
    {
        $isAllowed = parse_url($approveUrl, PHP_URL_SCHEME) === 'https'
            && in_array(parse_url($approveUrl, PHP_URL_HOST), $this->paypalConfig->getApproveUrlHosts(), true);

        if (!$isAllowed) {
            $this->getLogger()->error(static::MESSAGE_INVALID_APPROVE_URL, ['host' => parse_url($approveUrl, PHP_URL_HOST)]);
        }

        return $isAllowed;
    }

    protected function addError(CheckoutResponseTransfer $checkoutResponseTransfer): CheckoutResponseTransfer
    {
        return $checkoutResponseTransfer
            ->setIsSuccess(false)
            ->addError((new CheckoutErrorTransfer())->setMessage($this->paypalConfig->getCreateOrderErrorMessage()));
    }
}
