<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\EmailCode\Controller;

use Psr\Log\LoggerInterface;
use Shopware\Core\Checkout\Customer\SalesChannel\AccountService;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Storefront\Framework\Routing\StorefrontRouteScope;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;
use Tinect\StorefrontLoginMethods\EmailCode\Service\EmailCodeLoginPolicy;
use Tinect\StorefrontLoginMethods\Login\LoginMethod;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\EmailCodeService;

/**
 * Login without password: the customer asks for a code by e-mail and enters it in the same browser.
 *
 * Every answer looks the same, whether an account exists or not: an unknown address gets a placeholder code,
 * which can never match. Only a hash of the code is kept, in the session of the browser that asked for it.
 */
#[Route(defaults: [PlatformRequest::ATTRIBUTE_ROUTE_SCOPE => [StorefrontRouteScope::ID]])]
class EmailCodeLoginController extends StorefrontController
{
    public const SESSION_EMAIL = 'TINECT_EMAIL_LOGIN_ADDRESS';

    private const PURPOSE = EmailCodeService::PURPOSE_EMAIL_LOGIN;

    private const MAX_EMAIL_LENGTH = 254;

    public function __construct(
        private readonly EmailCodeService $emailCodeService,
        private readonly EmailCodeLoginPolicy $policy,
        private readonly AccountService $accountService,
        private readonly RateLimiter $rateLimiter,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route(
        path: '/account/login/code',
        name: 'frontend.tinect-login.email-code.page',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true],
        methods: [Request::METHOD_GET]
    )]
    public function page(Request $request, SalesChannelContext $context): Response
    {
        if ($response = $this->guard($context)) {
            return $response;
        }

        return $this->renderStorefront('@TinectStorefrontLoginMethods/storefront/page/account/email-code/request.html.twig', [
            'email' => $request->getSession()->get(self::SESSION_EMAIL),
            'redirect' => $this->getRedirectParameters($request->query->all()),
        ]);
    }

    #[Route(
        path: '/account/login/code',
        name: 'frontend.tinect-login.email-code.request',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true],
        methods: [Request::METHOD_POST]
    )]
    public function requestCode(Request $request, SalesChannelContext $context): Response
    {
        if ($response = $this->guard($context)) {
            return $response;
        }

        $redirect = $this->getRedirectParameters($request->request->all());
        $email = trim($request->request->getString('email'));

        if ($email === '' || mb_strlen($email) > self::MAX_EMAIL_LENGTH || !str_contains($email, '@')) {
            $this->addFlash(self::DANGER, $this->trans('tinect-email-code.request.errorEmail'));

            return $this->redirectToRoute('frontend.tinect-login.email-code.page', $redirect);
        }

        try {
            $this->rateLimiter->ensureAccepted(RateLimiter::LOGIN_ROUTE, $this->getRequestRateLimitKey($request));
        } catch (RateLimitExceededException $exception) {
            $this->addFlash(self::DANGER, $this->trans('tinect-email-code.errorThrottled', ['%seconds%' => $exception->getWaitTime()]));

            return $this->redirectToRoute('frontend.tinect-login.email-code.page', $redirect);
        }

        $this->issueCode($request->getSession(), $email, $context);

        return $this->redirectToRoute('frontend.tinect-login.email-code.verify.page', $redirect);
    }

    #[Route(
        path: '/account/login/code/resend',
        name: 'frontend.tinect-login.email-code.resend',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true],
        methods: [Request::METHOD_POST]
    )]
    public function resend(Request $request, SalesChannelContext $context): Response
    {
        if ($response = $this->guard($context)) {
            return $response;
        }

        $session = $request->getSession();
        $redirect = $this->getRedirectParameters($request->request->all());
        $email = $session->get(self::SESSION_EMAIL);

        if (!\is_string($email) || $email === '') {
            return $this->redirectToRoute('frontend.tinect-login.email-code.page', $redirect);
        }

        $waitTime = $this->emailCodeService->getResendWaitTime(
            $session,
            $this->emailCodeService->getPendingCustomerId($session, self::PURPOSE) ?? '',
            self::PURPOSE
        );

        if ($waitTime > 0) {
            $this->addFlash(self::DANGER, $this->trans('tinect-email-code.errorThrottled', ['%seconds%' => $waitTime]));

            return $this->redirectToRoute('frontend.tinect-login.email-code.verify.page', $redirect);
        }

        try {
            $this->rateLimiter->ensureAccepted(RateLimiter::LOGIN_ROUTE, $this->getRequestRateLimitKey($request));
        } catch (RateLimitExceededException $exception) {
            $this->addFlash(self::DANGER, $this->trans('tinect-email-code.errorThrottled', ['%seconds%' => $exception->getWaitTime()]));

            return $this->redirectToRoute('frontend.tinect-login.email-code.verify.page', $redirect);
        }

        $this->issueCode($session, $email, $context);
        $this->addFlash(self::SUCCESS, $this->trans('tinect-email-code.verify.resent'));

        return $this->redirectToRoute('frontend.tinect-login.email-code.verify.page', $redirect);
    }

    #[Route(
        path: '/account/login/code/verify',
        name: 'frontend.tinect-login.email-code.verify.page',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true],
        methods: [Request::METHOD_GET]
    )]
    public function verifyPage(Request $request, SalesChannelContext $context): Response
    {
        if ($response = $this->guard($context)) {
            return $response;
        }

        $session = $request->getSession();
        $redirect = $this->getRedirectParameters($request->query->all());
        $email = $session->get(self::SESSION_EMAIL);

        if (!\is_string($email) || $email === '') {
            return $this->redirectToRoute('frontend.tinect-login.email-code.page', $redirect);
        }

        return $this->renderStorefront('@TinectStorefrontLoginMethods/storefront/page/account/email-code/verify.html.twig', [
            'email' => $email,
            'expiresInMinutes' => intdiv(EmailCodeService::TTL_SECONDS, 60),
            'redirect' => $redirect,
        ]);
    }

    #[Route(
        path: '/account/login/code/verify',
        name: 'frontend.tinect-login.email-code.verify',
        defaults: [PlatformRequest::ATTRIBUTE_NO_STORE => true],
        methods: [Request::METHOD_POST]
    )]
    public function verify(Request $request, SalesChannelContext $context): Response
    {
        if ($response = $this->guard($context)) {
            return $response;
        }

        $session = $request->getSession();
        $redirect = $this->getRedirectParameters($request->request->all());

        $customerId = $this->emailCodeService->getPendingCustomerId($session, self::PURPOSE);
        if ($customerId === null) {
            return $this->expired($redirect);
        }

        $rateLimitKey = 'tinect-email-login-' . $request->getClientIp();

        try {
            $this->rateLimiter->ensureAccepted(RateLimiter::LOGIN_ROUTE, $rateLimitKey);
        } catch (RateLimitExceededException $exception) {
            $this->addFlash(self::DANGER, $this->trans('tinect-email-code.errorThrottled', ['%seconds%' => $exception->getWaitTime()]));

            return $this->redirectToRoute('frontend.tinect-login.email-code.verify.page', $redirect);
        }

        if (!$this->emailCodeService->verify($session, $customerId, $request->request->getString('code'), self::PURPOSE)) {
            if ($this->emailCodeService->getPendingCustomerId($session, self::PURPOSE) === null) {
                return $this->expired($redirect);
            }

            $this->addFlash(self::DANGER, $this->trans('tinect-email-code.verify.errorCode'));

            return $this->redirectToRoute('frontend.tinect-login.email-code.verify.page', $redirect);
        }

        // The account may have changed since the code was sent, e.g. the password login was turned off.
        $customer = $this->policy->findCustomerById($customerId, $context);

        try {
            if ($customer === null) {
                throw new \RuntimeException('Customer is not allowed to log in with a code by e-mail');
            }

            LoginMethod::EmailCode->mark($request);
            $this->accountService->loginById($customer->getId(), $context);
        } catch (\Throwable $exception) {
            $this->logger->warning('Login with code by e-mail failed', [
                'customerId' => $customerId,
                'reason' => $exception->getMessage(),
                'exceptionClass' => $exception::class,
            ]);

            $this->addFlash(self::DANGER, $this->trans('tinect-email-code.verify.errorLogin'));

            return $this->redirectToRoute('frontend.account.login.page');
        }

        $session->remove(self::SESSION_EMAIL);
        $this->rateLimiter->reset(RateLimiter::LOGIN_ROUTE, $rateLimitKey);
        $this->rateLimiter->reset(RateLimiter::LOGIN_ROUTE, $this->getRequestRateLimitKey($request));

        return $this->redirect($this->getRedirectUrl($redirect));
    }

    /**
     * Sends a code to a customer who may log in with it, otherwise keeps a placeholder. Errors are not shown,
     * as they would reveal that the account exists; EmailCodeService logs failed mails.
     */
    private function issueCode(SessionInterface $session, string $email, SalesChannelContext $context): void
    {
        $session->set(self::SESSION_EMAIL, $email);

        $customer = $this->policy->findCustomerByEmail($email, $context);
        if ($customer === null) {
            $this->emailCodeService->sendPlaceholder($session, self::PURPOSE);

            return;
        }

        try {
            if ($this->emailCodeService->send($session, $customer, $context, self::PURPOSE)) {
                return;
            }
        } catch (RateLimitExceededException) {
            // Too many mails to this customer: a code sent shortly before stays valid.
            if ($this->emailCodeService->getPendingCustomerId($session, self::PURPOSE) === $customer->getId()) {
                return;
            }
        }

        $this->emailCodeService->sendPlaceholder($session, self::PURPOSE);
    }

    private function guard(SalesChannelContext $context): ?Response
    {
        if (!$this->policy->isEnabled($context)) {
            throw $this->createNotFoundException();
        }

        $customer = $context->getCustomer();
        if ($customer !== null && !$customer->getGuest()) {
            return $this->redirectToRoute('frontend.account.home.page');
        }

        return null;
    }

    /**
     * @param array<string, string> $redirect
     */
    private function expired(array $redirect): Response
    {
        $this->addFlash(self::DANGER, $this->trans('tinect-email-code.verify.errorExpired'));

        return $this->redirectToRoute('frontend.tinect-login.email-code.page', $redirect);
    }

    private function getRequestRateLimitKey(Request $request): string
    {
        return 'tinect-email-login-request-' . $request->getClientIp();
    }

    /**
     * Target after the login, passed on from the login page like its own form does.
     *
     * @param array<array-key, mixed> $parameters
     *
     * @return array<string, string>
     */
    private function getRedirectParameters(array $parameters): array
    {
        $redirect = [];
        foreach (['redirectTo', 'redirectParameters'] as $key) {
            $value = $parameters[$key] ?? null;
            if (\is_string($value) && $value !== '') {
                $redirect[$key] = $value;
            }
        }

        return $redirect;
    }

    /**
     * Only storefront routes, like the passkey login, never an external URL.
     *
     * @param array<string, string> $redirect
     */
    private function getRedirectUrl(array $redirect): string
    {
        $redirectTo = $redirect['redirectTo'] ?? '';

        if (str_starts_with($redirectTo, 'frontend.')
            && $redirectTo !== 'frontend.account.login.page'
            && !str_starts_with($redirectTo, 'frontend.tinect-login.email-code.')
        ) {
            $parameters = json_decode($redirect['redirectParameters'] ?? '[]', true);

            try {
                return $this->generateUrl($redirectTo, \is_array($parameters) ? $parameters : []);
            } catch (\Throwable) {
                // fall through to the account overview
            }
        }

        return $this->generateUrl('frontend.account.home.page');
    }
}
