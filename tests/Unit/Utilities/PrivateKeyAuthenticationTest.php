<?php

use Okta\ClientBuilder;
use Okta\Exceptions\ResourceException;
use Okta\Utilities\PrivateKeyAuthentication;
use PHPUnit\Framework\TestCase;

class PrivateKeyAuthenticationTest extends TestCase
{
    /**
     * The error a failed request is wrapped in reads the built client.
     */
    protected function setUp(): void
    {
        parent::setUp();
        (new ClientBuilder())
            ->setToken('abc123')
            ->setOrganizationUrl('https://dev-000000.example.test')
            ->build();
    }

    /**
     * The token request names a scheme curl refuses, so it fails before a socket is opened. Whatever PHP reports
     * on the way to that failure is collected.
     *
     * @test
     */
    public function a_failed_token_request_raises_a_resource_exception_and_no_php_diagnostic()
    {
        $authentication = (new ReflectionClass(PrivateKeyAuthentication::class))->newInstanceWithoutConstructor();
        $request = Closure::bind(function () {
            $this->orgUrl = 'unsupported://okta.invalid';
            $this->scopes = 'okta.users.read';
            return $this->tokenRequest('sample-client-assertion');
        }, $authentication, PrivateKeyAuthentication::class);
        $diagnostics = [];
        $raised = null;
        set_error_handler(function (int $level, string $message) use (&$diagnostics): bool {
            $diagnostics[] = $message;
            return true;
        });
        try {
            $request();
        } catch (ResourceException $exception) {
            $raised = $exception;
        } finally {
            restore_error_handler();
        }
        $this->assertInstanceOf(ResourceException::class, $raised);
        $this->assertSame(0, $raised->getHttpStatus());
        $this->assertSame([], $diagnostics);
    }
}
