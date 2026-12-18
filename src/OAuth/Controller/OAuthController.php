<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Controller;

use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\Framework\Util\Random;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Storefront\Page\GenericPageLoaderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tinect\StorefrontLoginMethods\OAuth\Contract\RedirectBehaviour;
use Tinect\StorefrontLoginMethods\OAuth\Exception\OAuthException;
use Tinect\StorefrontLoginMethods\OAuth\Service\ClientLoader;
use Tinect\StorefrontLoginMethods\OAuth\Service\ConnectConfirmationService;
use Tinect\StorefrontLoginMethods\OAuth\Service\CustomerResolver;

#[AutoconfigureTag('monolog.logger', ['channel' => 'tinect-storefront-login-methods'])]
#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => ['storefront']])]
class OAuthController extends StorefrontController
{
    public function __construct(
        private readonly ClientLoader $clientLoader,
        private readonly CustomerResolver $customerResolver,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $tinectStorefrontLoginMethodsLogger,
        private readonly ConnectConfirmationService $connectConfirmation,
        #[Autowire(service: 'Shopware\Storefront\Page\GenericPageLoader')]
        private readonly GenericPageLoaderInterface $genericPageLoader,
    ) {
    }

    #[Route(
        path: '/account/oauth/{clientId}',
        name: 'widgets.tinect.oauth.redirect',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true],
        methods: ['GET'],
    )]
    public function oauthRedirect(string $clientId, Request $request, SalesChannelContext $context): Response
    {
        $routes = OAuthIntent::LOGIN;

        try {
            $client = $this->clientLoader->load($clientId, $context->getContext());
        } catch (OAuthException $e) {
            $this->addOAuthFlash($e);

            return $this->redirectToRoute($routes->errorRoute(), $request->query->all());
        }

        $session = $request->getSession();

        $this->storeOAuthSession($session, $clientId, OAuthIntent::LOGIN, $request->getLocale());
        $session->set($this->getSuccessUrlKey($clientId), $this->getSuccessLoginUrl($request, $routes));
        $session->set($this->getErrorUrlKey($clientId), $this->generateUrl($routes->errorRoute(), $request->query->all(), UrlGeneratorInterface::ABSOLUTE_URL));

        return new RedirectResponse($client->getLoginUrl(
            $session->get($this->getStateKey($clientId)),
            $this->buildRedirectBehaviour($clientId),
        ));
    }

    /**
     * Shows the confirmation, connecting starts only after it, see oauthConnectConfirm().
     */
    #[Route(
        path: '/account/oauth/{clientId}/connect',
        name: 'widgets.tinect.oauth.connect',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true, PlatformRequest::ATTRIBUTE_LOGIN_REQUIRED => true],
        methods: ['GET'],
    )]
    public function oauthConnect(string $clientId, Request $request, SalesChannelContext $context): Response
    {
        try {
            $entity = $this->clientLoader->getEntity($clientId, $context->getContext());
        } catch (OAuthException $e) {
            $this->addOAuthFlash($e);

            return $this->redirectToRoute(OAuthIntent::CONNECT->errorRoute());
        }

        $customer = $this->getLoggedInCustomer($context);
        $method = $this->connectConfirmation->getMethod($customer, $context);

        if ($method === ConnectConfirmationService::METHOD_EMAIL && !$this->connectConfirmation->hasPendingCode($request, $customer)) {
            $this->sendConnectCode($request, $customer, $context);
        }

        return $this->renderStorefront('@TinectStorefrontLoginMethods/storefront/page/account/oauth/connect-confirm.html.twig', [
            'page' => $this->genericPageLoader->load($request, $context),
            'clientId' => $clientId,
            'providerName' => $entity->name,
            'method' => $method,
            'maskedEmail' => self::maskEmail($customer->getEmail()),
        ]);
    }

    #[Route(
        path: '/account/oauth/{clientId}/connect',
        name: 'frontend.tinect.oauth.connect.confirm',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true, PlatformRequest::ATTRIBUTE_LOGIN_REQUIRED => true],
        methods: ['POST'],
    )]
    public function oauthConnectConfirm(string $clientId, Request $request, SalesChannelContext $context): Response
    {
        $routes = OAuthIntent::CONNECT;

        try {
            $client = $this->clientLoader->load($clientId, $context->getContext());
        } catch (OAuthException $e) {
            $this->addOAuthFlash($e);

            return $this->redirectToRoute($routes->errorRoute());
        }

        $customer = $this->getLoggedInCustomer($context);

        try {
            $confirmed = $this->connectConfirmation->getMethod($customer, $context) === ConnectConfirmationService::METHOD_PASSWORD
                ? $this->connectConfirmation->confirmWithPassword($request, $customer, $request->request->getString('password'), $context)
                : $this->connectConfirmation->confirmWithCode($request, $customer, $request->request->getString('code'));
        } catch (RateLimitExceededException $e) {
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.connectConfirm.throttled', ['%seconds%' => $e->getWaitTime()]));

            return $this->redirectToRoute('widgets.tinect.oauth.connect', ['clientId' => $clientId]);
        }

        if (!$confirmed) {
            $this->tinectStorefrontLoginMethodsLogger->warning('OAuth connect confirmation failed', ['clientId' => $clientId, 'customerId' => $customer->getId()]);
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.connectConfirm.failed'));

            return $this->redirectToRoute('widgets.tinect.oauth.connect', ['clientId' => $clientId]);
        }

        $session = $request->getSession();

        $this->storeOAuthSession($session, $clientId, OAuthIntent::CONNECT, $request->getLocale());
        $session->set($this->getSuccessUrlKey($clientId), $this->generateUrl($routes->successRoute(), [], UrlGeneratorInterface::ABSOLUTE_URL));
        $session->set($this->getErrorUrlKey($clientId), $this->generateUrl($routes->errorRoute(), [], UrlGeneratorInterface::ABSOLUTE_URL));

        return new RedirectResponse($client->getLoginUrl(
            $session->get($this->getStateKey($clientId)),
            $this->buildRedirectBehaviour($clientId),
        ));
    }

    #[Route(
        path: '/account/oauth/{clientId}/connect/resend',
        name: 'frontend.tinect.oauth.connect.resend',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true, PlatformRequest::ATTRIBUTE_LOGIN_REQUIRED => true],
        methods: ['POST'],
    )]
    public function oauthConnectResend(string $clientId, Request $request, SalesChannelContext $context): Response
    {
        $customer = $this->getLoggedInCustomer($context);

        if ($this->connectConfirmation->getMethod($customer, $context) === ConnectConfirmationService::METHOD_EMAIL) {
            $waitTime = $this->connectConfirmation->getResendWaitTime($request, $customer);

            if ($waitTime > 0) {
                $this->addFlash(self::DANGER, $this->trans('tinect-oauth.connectConfirm.throttled', ['%seconds%' => $waitTime]));
            } elseif ($this->sendConnectCode($request, $customer, $context)) {
                $this->addFlash(self::SUCCESS, $this->trans('tinect-oauth.connectConfirm.codeResent'));
            }
        }

        return $this->redirectToRoute('widgets.tinect.oauth.connect', ['clientId' => $clientId]);
    }

    #[Route(
        path: '/account/oauth/{clientId}/callback',
        name: 'tinect.oauth.callback',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true],
        methods: ['GET'],
    )]
    public function callback(string $clientId, Request $request, SalesChannelContext $context): Response
    {
        $stateKey = $this->getStateKey($clientId);
        $intentKey = $this->getIntentKey($clientId);
        $session = $request->getSession();

        $locale = $session->get($this->getLocaleKey($clientId));
        $session->remove($this->getLocaleKey($clientId));
        if ($locale !== null && $this->translator instanceof LocaleAwareInterface) {
            $this->translator->setLocale($locale);
        }

        $sessionState = $session->get($stateKey);
        $intent = OAuthIntent::from($session->get($intentKey, OAuthIntent::LOGIN->value));

        $successUrl = $session->get($this->getSuccessUrlKey($clientId)) ?? $this->generateUrl($intent->successRoute(), [], UrlGeneratorInterface::ABSOLUTE_URL);
        $errorUrl = $session->get($this->getErrorUrlKey($clientId)) ?? $this->generateUrl($intent->errorRoute(), [], UrlGeneratorInterface::ABSOLUTE_URL);

        $session->remove($this->getSuccessUrlKey($clientId));
        $session->remove($this->getErrorUrlKey($clientId));

        if (!$sessionState || $sessionState !== $request->query->getString('state')) {
            $this->tinectStorefrontLoginMethodsLogger->warning('OAuth state validation failed', ['clientId' => $clientId]);
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.error.invalidState'));

            return new RedirectResponse($errorUrl);
        }

        $session->remove($stateKey);
        $session->remove($intentKey);

        $error = $request->query->getString('error');
        if ($error !== '') {
            $description = $request->query->getString('error_description', $error);
            $this->tinectStorefrontLoginMethodsLogger->warning('OAuth provider returned an error', ['clientId' => $clientId, 'error' => $error]);
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.error.providerError', ['%error%' => $description]));

            return new RedirectResponse($errorUrl);
        }

        $code = $request->query->getString('code');
        if ($code === '') {
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.error.missingCode'));

            return new RedirectResponse($errorUrl);
        }

        if ($intent === OAuthIntent::CONNECT) {
            return $this->handleConnect($clientId, $sessionState, $code, $context, $successUrl, $errorUrl);
        }

        return $this->handleLogin($clientId, $sessionState, $code, $context, $successUrl, $errorUrl);
    }

    #[Route(
        path: '/account/oauth/{clientId}/disconnect',
        name: 'widgets.tinect.oauth.disconnect',
        defaults: [PlatformRequest::ATTRIBUTE_LOGIN_REQUIRED => true],
        methods: ['POST'],
    )]
    public function disconnect(string $clientId, SalesChannelContext $context): Response
    {
        try {
            // a connection to a deactivated client can still be removed
            $entity = $this->clientLoader->getEntity($clientId, $context->getContext(), activeOnly: false);
            // the route requires a login, the check only satisfies the nullable return type
            $customer = $context->getCustomer() ?? throw new \RuntimeException('No customer logged in');
            $this->customerResolver->disconnect($clientId, $customer->getId(), $context);
        } catch (\Exception $e) {
            $this->tinectStorefrontLoginMethodsLogger->error('OAuth disconnect failed', ['clientId' => $clientId, 'exception' => $e]);
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.error.disconnectFailed'));

            return $this->redirectToRoute('frontend.account.profile.page');
        }

        $this->addFlash(self::SUCCESS, $this->trans('tinect-oauth.disconnect.success', ['%provider%' => $entity->name]));

        return $this->redirectToRoute('frontend.account.profile.page');
    }

    private function handleLogin(string $clientId, string $state, string $code, SalesChannelContext $context, string $successUrl, string $errorUrl): Response
    {
        try {
            $entity = $this->clientLoader->getEntity($clientId, $context->getContext());
            $user = $this->clientLoader->load($clientId, $context->getContext(), $entity)
                ->getUser($state, $code, $this->buildRedirectBehaviour($clientId));

            $this->customerResolver->resolve($user, $clientId, $entity->name, $context, allowRegistration: !$entity->connectOnly, trustEmail: $entity->trustEmail, updateEmailOnLogin: $entity->updateEmailOnLogin, disablePasswordLogin: $entity->disablePasswordLogin);
        } catch (OAuthException $e) {
            $this->addOAuthFlash($e);

            return new RedirectResponse($errorUrl);
        } catch (\Exception $e) {
            $this->tinectStorefrontLoginMethodsLogger->error('OAuth login failed', ['clientId' => $clientId, 'exception' => $e]);
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.error.loginFailed'));

            return new RedirectResponse($errorUrl);
        }

        return new RedirectResponse($successUrl);
    }

    private function handleConnect(string $clientId, string $state, string $code, SalesChannelContext $context, string $successUrl, string $errorUrl): Response
    {
        if ($context->getCustomer() === null) {
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.error.loginRequired'));

            return new RedirectResponse($errorUrl);
        }

        try {
            $entity = $this->clientLoader->getEntity($clientId, $context->getContext());
            $user = $this->clientLoader->load($clientId, $context->getContext(), $entity)
                ->getUser($state, $code, $this->buildRedirectBehaviour($clientId));

            $this->customerResolver->connect($user, $clientId, $context->getCustomer()->getId(), $context, trustEmail: $entity->trustEmail, disablePasswordLogin: $entity->disablePasswordLogin);
        } catch (OAuthException $e) {
            $this->addOAuthFlash($e);

            return new RedirectResponse($errorUrl);
        } catch (\Exception $e) {
            $this->tinectStorefrontLoginMethodsLogger->error('OAuth connect failed', ['clientId' => $clientId, 'exception' => $e]);
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.error.connectFailed'));

            return new RedirectResponse($errorUrl);
        }

        $this->addFlash(self::SUCCESS, $this->trans('tinect-oauth.connect.success', ['%provider%' => $entity->name]));

        return new RedirectResponse($successUrl);
    }

    private function sendConnectCode(Request $request, CustomerEntity $customer, SalesChannelContext $context): bool
    {
        try {
            if ($this->connectConfirmation->sendCode($request, $customer, $context)) {
                return true;
            }

            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.connectConfirm.codeNotSent'));
        } catch (RateLimitExceededException $e) {
            $this->addFlash(self::DANGER, $this->trans('tinect-oauth.connectConfirm.throttled', ['%seconds%' => $e->getWaitTime()]));
        }

        return false;
    }

    private function getLoggedInCustomer(SalesChannelContext $context): CustomerEntity
    {
        $customer = $context->getCustomer();

        // the routes require a login, guests have no account to connect
        if ($customer === null || $customer->getGuest()) {
            throw $this->createAccessDeniedException();
        }

        return $customer;
    }

    private static function maskEmail(string $email): string
    {
        $at = strrpos($email, '@');
        if ($at === false || $at === 0) {
            return $email;
        }

        return mb_substr($email, 0, 1) . str_repeat('*', max(3, $at - 1)) . substr($email, $at);
    }

    private function storeOAuthSession(SessionInterface $session, string $clientId, OAuthIntent $intent, string $locale): void
    {
        $session->set($this->getStateKey($clientId), Random::getString(32));
        $session->set($this->getIntentKey($clientId), $intent->value);
        $session->set($this->getLocaleKey($clientId), $locale);
    }

    private function buildRedirectBehaviour(string $clientId): RedirectBehaviour
    {
        return new RedirectBehaviour(
            expectState: true,
            redirectUri: $this->generateUrl(
                'tinect.oauth.callback',
                ['clientId' => $clientId],
                UrlGeneratorInterface::ABSOLUTE_URL,
            ),
        );
    }

    private function addOAuthFlash(OAuthException $e): void
    {
        $this->addFlash(self::DANGER, $this->trans($e->getSnippetKey(), $e->getSnippetParams()));
    }

    private function getStateKey(string $clientId): string
    {
        return 'tinect_oauth_state_' . $clientId;
    }

    private function getIntentKey(string $clientId): string
    {
        return 'tinect_oauth_intent_' . $clientId;
    }

    private function getLocaleKey(string $clientId): string
    {
        return 'tinect_oauth_locale_' . $clientId;
    }

    private function getSuccessUrlKey(string $clientId): string
    {
        return 'tinect_oauth_success_url_' . $clientId;
    }

    private function getErrorUrlKey(string $clientId): string
    {
        return 'tinect_oauth_error_url_' . $clientId;
    }

    private function getSuccessLoginUrl(Request $request, OAuthIntent $routes): string
    {
        if (!$request->query->has('redirectTo')) {
            $request->query->set('redirectTo', $routes->successRoute());
        }

        $actionResponse = $this->createActionResponse($request);

        if ($actionResponse instanceof RedirectResponse) {
            return $actionResponse->getTargetUrl();
        }

        return $this->generateUrl($routes->successRoute(), $request->query->all(), UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
