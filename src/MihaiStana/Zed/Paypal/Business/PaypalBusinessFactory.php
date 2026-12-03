<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MihaiStana\Zed\Paypal\Business;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use MihaiStana\Zed\Paypal\Business\Api\Auth\AccessTokenProvider;
use MihaiStana\Zed\Paypal\Business\Api\Auth\AccessTokenProviderInterface;
use MihaiStana\Zed\Paypal\Business\Api\Http\PaypalHttpClient;
use MihaiStana\Zed\Paypal\Business\Api\Http\PaypalHttpClientInterface;
use MihaiStana\Zed\Paypal\Business\Api\Logger\ApiLogger;
use MihaiStana\Zed\Paypal\Business\Api\Logger\ApiLoggerInterface;
use MihaiStana\Zed\Paypal\Business\Api\Logger\SensitiveDataMasker;
use MihaiStana\Zed\Paypal\Business\Api\Logger\SensitiveDataMaskerInterface;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\AmountFormatter;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\AmountFormatterInterface;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\RequestPayloadMapper;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\RequestPayloadMapperInterface;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\ResponseMapper;
use MihaiStana\Zed\Paypal\Business\Api\Mapper\ResponseMapperInterface;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApi;
use MihaiStana\Zed\Paypal\Business\Api\PaypalApiInterface;
use MihaiStana\Zed\Paypal\Business\Checkout\CheckoutResponseExpander;
use MihaiStana\Zed\Paypal\Business\Checkout\CheckoutResponseExpanderInterface;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderApprover;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderApproverInterface;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderCreator;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderCreatorInterface;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderFinalizer;
use MihaiStana\Zed\Paypal\Business\Express\ExpressOrderFinalizerInterface;
use MihaiStana\Zed\Paypal\Business\Express\ExpressQuoteExpander;
use MihaiStana\Zed\Paypal\Business\Express\ExpressQuoteExpanderInterface;
use MihaiStana\Zed\Paypal\Business\Express\Mapper\PaypalExpressAddressMapper;
use MihaiStana\Zed\Paypal\Business\Express\Mapper\PaypalExpressAddressMapperInterface;
use MihaiStana\Zed\Paypal\Business\Oms\PaymentConditionChecker;
use MihaiStana\Zed\Paypal\Business\Oms\PaymentConditionCheckerInterface;
use MihaiStana\Zed\Paypal\Business\Order\Mapper\PaypalAddressMapper;
use MihaiStana\Zed\Paypal\Business\Order\Mapper\PaypalAddressMapperInterface;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderCreator;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderCreatorInterface;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderRequestBuilder;
use MihaiStana\Zed\Paypal\Business\Order\PaypalOrderRequestBuilderInterface;
use MihaiStana\Zed\Paypal\Business\Payment\AuthorizationCapturer;
use MihaiStana\Zed\Paypal\Business\Payment\AuthorizationCapturerInterface;
use MihaiStana\Zed\Paypal\Business\Payment\AuthorizationVoider;
use MihaiStana\Zed\Paypal\Business\Payment\AuthorizationVoiderInterface;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapper;
use MihaiStana\Zed\Paypal\Business\Payment\Mapper\PaymentTransactionMapperInterface;
use MihaiStana\Zed\Paypal\Business\Payment\OrderPaymentUpdater;
use MihaiStana\Zed\Paypal\Business\Payment\OrderPaymentUpdaterInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentRefunder;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentRefunderInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentSaver;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentSaverInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentStatusResolver;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentStatusResolverInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriter;
use MihaiStana\Zed\Paypal\Business\Payment\PaymentWriterInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalOrderCompleter;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalOrderCompleterInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalPaymentExpander;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalPaymentExpanderInterface;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalPaymentSynchronizer;
use MihaiStana\Zed\Paypal\Business\Payment\PaypalPaymentSynchronizerInterface;
use MihaiStana\Zed\Paypal\Business\Webhook\WebhookEventParser;
use MihaiStana\Zed\Paypal\Business\Webhook\WebhookEventParserInterface;
use MihaiStana\Zed\Paypal\Business\Webhook\WebhookProcessor;
use MihaiStana\Zed\Paypal\Business\Webhook\WebhookProcessorInterface;
use MihaiStana\Zed\Paypal\PaypalDependencyProvider;
use Spryker\Client\Storage\StorageClientInterface;
use Spryker\Zed\Currency\Business\CurrencyFacadeInterface;
use Spryker\Zed\Kernel\Business\AbstractBusinessFactory;
use Spryker\Zed\Locale\Business\LocaleFacadeInterface;
use Spryker\Zed\Refund\Business\RefundFacadeInterface;

/**
 * @method \MihaiStana\Zed\Paypal\PaypalConfig getConfig()
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalRepositoryInterface getRepository()
 * @method \MihaiStana\Zed\Paypal\Persistence\PaypalEntityManagerInterface getEntityManager()
 */
class PaypalBusinessFactory extends AbstractBusinessFactory
{
    public function createPaypalOrderCreator(): PaypalOrderCreatorInterface
    {
        return new PaypalOrderCreator(
            $this->createPaypalOrderRequestBuilder(),
            $this->createPaypalApi(),
            $this->getRepository(),
            $this->createPaymentWriter(),
        );
    }

    public function createPaymentSaver(): PaymentSaverInterface
    {
        return new PaymentSaver(
            $this->createPaymentWriter(),
            $this->getConfig(),
        );
    }

    public function createPaypalOrderCompleter(): PaypalOrderCompleterInterface
    {
        return new PaypalOrderCompleter(
            $this->createPaypalApi(),
            $this->getRepository(),
            $this->createPaypalPaymentExpander(),
            $this->createPaymentTransactionMapper(),
            $this->createPaymentWriter(),
        );
    }

    public function createPaypalPaymentSynchronizer(): PaypalPaymentSynchronizerInterface
    {
        return new PaypalPaymentSynchronizer(
            $this->createPaypalApi(),
            $this->getRepository(),
            $this->createPaypalOrderCompleter(),
            $this->createPaypalPaymentExpander(),
            $this->createPaymentTransactionMapper(),
            $this->createPaymentWriter(),
        );
    }

    public function createAuthorizationCapturer(): AuthorizationCapturerInterface
    {
        return new AuthorizationCapturer(
            $this->createPaypalApi(),
            $this->getRepository(),
            $this->createPaymentStatusResolver(),
            $this->createPaymentTransactionMapper(),
            $this->createPaymentWriter(),
        );
    }

    public function createAuthorizationVoider(): AuthorizationVoiderInterface
    {
        return new AuthorizationVoider(
            $this->createPaypalApi(),
            $this->getRepository(),
            $this->createPaymentTransactionMapper(),
            $this->createPaymentWriter(),
        );
    }

    public function createPaymentRefunder(): PaymentRefunderInterface
    {
        return new PaymentRefunder(
            $this->createPaypalApi(),
            $this->getRepository(),
            $this->createPaymentTransactionMapper(),
            $this->createPaymentWriter(),
            $this->getRefundFacade(),
            $this->getCurrencyFacade(),
        );
    }

    public function createPaymentConditionChecker(): PaymentConditionCheckerInterface
    {
        return new PaymentConditionChecker($this->getRepository());
    }

    public function createWebhookProcessor(): WebhookProcessorInterface
    {
        return new WebhookProcessor(
            $this->createWebhookEventParser(),
            $this->createPaypalApi(),
            $this->createPaypalPaymentSynchronizer(),
            $this->getRepository(),
            $this->getEntityManager(),
            $this->getConfig(),
        );
    }

    public function createOrderPaymentUpdater(): OrderPaymentUpdaterInterface
    {
        return new OrderPaymentUpdater(
            $this->createPaypalOrderCompleter(),
            $this->getConfig(),
        );
    }

    public function createCheckoutResponseExpander(): CheckoutResponseExpanderInterface
    {
        return new CheckoutResponseExpander(
            $this->createPaypalOrderCreator(),
            $this->createExpressOrderFinalizer(),
            $this->getConfig(),
            $this->getLocaleFacade(),
        );
    }

    public function createExpressOrderCreator(): ExpressOrderCreatorInterface
    {
        return new ExpressOrderCreator(
            $this->createPaypalOrderCreator(),
            $this->getConfig(),
            $this->getLocaleFacade(),
        );
    }

    public function createExpressOrderApprover(): ExpressOrderApproverInterface
    {
        return new ExpressOrderApprover(
            $this->createPaypalApi(),
            $this->createExpressQuoteExpander(),
        );
    }

    public function createExpressOrderFinalizer(): ExpressOrderFinalizerInterface
    {
        return new ExpressOrderFinalizer(
            $this->createPaypalOrderRequestBuilder(),
            $this->createPaypalApi(),
            $this->getRepository(),
            $this->createPaymentWriter(),
            $this->getConfig(),
        );
    }

    public function createExpressQuoteExpander(): ExpressQuoteExpanderInterface
    {
        return new ExpressQuoteExpander(
            $this->createPaypalExpressAddressMapper(),
            $this->getConfig(),
        );
    }

    /**
     * Override in the project factory to map PayPal addresses with other street/house number conventions.
     */
    public function createPaypalExpressAddressMapper(): PaypalExpressAddressMapperInterface
    {
        return new PaypalExpressAddressMapper($this->getConfig());
    }

    public function createWebhookEventParser(): WebhookEventParserInterface
    {
        return new WebhookEventParser();
    }

    public function createPaypalPaymentExpander(): PaypalPaymentExpanderInterface
    {
        return new PaypalPaymentExpander($this->createPaymentStatusResolver());
    }

    public function createPaymentStatusResolver(): PaymentStatusResolverInterface
    {
        return new PaymentStatusResolver();
    }

    public function createPaymentTransactionMapper(): PaymentTransactionMapperInterface
    {
        return new PaymentTransactionMapper();
    }

    public function createPaymentWriter(): PaymentWriterInterface
    {
        return new PaymentWriter($this->getEntityManager());
    }

    public function createPaypalOrderRequestBuilder(): PaypalOrderRequestBuilderInterface
    {
        return new PaypalOrderRequestBuilder(
            $this->createPaypalAddressMapper(),
            $this->getConfig(),
        );
    }

    public function createPaypalAddressMapper(): PaypalAddressMapperInterface
    {
        return new PaypalAddressMapper($this->getConfig());
    }

    public function createPaypalApi(): PaypalApiInterface
    {
        return new PaypalApi(
            $this->createPaypalHttpClient(),
            $this->createRequestPayloadMapper(),
            $this->createResponseMapper(),
        );
    }

    public function createPaypalHttpClient(): PaypalHttpClientInterface
    {
        return new PaypalHttpClient(
            $this->createGuzzleClient(),
            $this->createAccessTokenProvider(),
            $this->createApiLogger(),
            $this->getConfig(),
        );
    }

    public function createAccessTokenProvider(): AccessTokenProviderInterface
    {
        return new AccessTokenProvider(
            $this->createGuzzleClient(),
            $this->getStorageClient(),
            $this->createApiLogger(),
            $this->getConfig(),
        );
    }

    public function createRequestPayloadMapper(): RequestPayloadMapperInterface
    {
        return new RequestPayloadMapper($this->createAmountFormatter());
    }

    public function createResponseMapper(): ResponseMapperInterface
    {
        return new ResponseMapper();
    }

    public function createAmountFormatter(): AmountFormatterInterface
    {
        return new AmountFormatter();
    }

    public function createApiLogger(): ApiLoggerInterface
    {
        return new ApiLogger($this->createSensitiveDataMasker());
    }

    public function createSensitiveDataMasker(): SensitiveDataMaskerInterface
    {
        return new SensitiveDataMasker($this->getConfig()->getSensitiveLogKeyParts());
    }

    public function createGuzzleClient(): ClientInterface
    {
        return new Client();
    }

    public function getStorageClient(): StorageClientInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::CLIENT_STORAGE);
    }

    public function getRefundFacade(): RefundFacadeInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::FACADE_REFUND);
    }

    public function getCurrencyFacade(): CurrencyFacadeInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::FACADE_CURRENCY);
    }

    public function getLocaleFacade(): LocaleFacadeInterface
    {
        return $this->getProvidedDependency(PaypalDependencyProvider::FACADE_LOCALE);
    }
}
