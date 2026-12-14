<?php

namespace Jamm;

use Jamm\Customer;
use Jamm\Healthcheck;
use Jamm\Payment;
use Jamm\Webhook;

/**
 * Main Jamm SDK Client
 *
 * Usage:
 * $jamm = new \Jamm\Client(
 *     clientId: 'your-client-id',
 *     clientSecret: 'your-client-secret',
 *     environment: 'prod', // or 'staging' or 'local'
 * );
 *
 * $buyer = new \Jamm\Request\Buyer([
 *     'name' => 'Jenny Rosen',
 *     'email' => 'jennyrosen@example.com',
 * ]);
 * $customer = $jamm->customer->create($buyer);
 */
class Client
{
    public Customer $customer;
    public Healthcheck $healthcheck;
    public Payment $payment;
    public Webhook $webhook;

    /**
     * Initialize Jamm SDK
     *
     * @param string $clientId Client ID for OAuth2 authentication
     * @param string $clientSecret Client secret for OAuth2 authentication
     * @param string $environment Environment (prod, staging, local)
     * @param bool $platform Set to true for platform mode (call API on behalf of merchants)
     * @param string|null $apiVersion Pin an API version (YYYY-MM-DD) no newer than ApiVersion::VALUE; null uses it
     * @param array<string, string> $headers Extra headers sent on every API request; the SDK's own headers cannot be overridden
     */
    public function __construct(
        string $clientId,
        string $clientSecret,
        string $environment = Config::ENV_PROD,
        bool $platform = false,
        ?string $apiVersion = null,
        array $headers = [],
    ) {
        // Initialize the global config
        Config::init($clientId, $clientSecret, $environment, $platform, $apiVersion, $headers);

        // Initialize services
        $this->customer = new Customer();
        $this->healthcheck = new Healthcheck();
        $this->payment = new Payment();
        $this->webhook = new Webhook();
    }
}
