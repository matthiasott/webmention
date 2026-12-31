<?php

/**
 * test_pin_transport.php
 *
 * CURLOPT_RESOLVE only has an effect if cURL sends the request. Guzzle routes
 * `stream => true` requests to its PHP stream handler, which ignores every cURL
 * option. This test puts Guzzle's own routing in front of two stub transports
 * and asserts that guarded requests, including redirect hops, reach the cURL
 * side with the pin in place.
 */

require __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Handler\Proxy;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use matthiasott\webmention\services\Webmentions;
use Psr\Http\Message\RequestInterface;

$failures = 0;

function assert_true(bool $result, string $label): void
{
    global $failures;
    if (!$result) {
        echo "FAIL: {$label}\n";
        $failures++;
    } else {
        echo "PASS: {$label}\n";
    }
}

class RoutedWebmentions extends Webmentions
{
    /** @var array{transport: string, uri: string, pin: array|null}[] */
    public array $sent = [];

    /** @param Response[] $responses */
    public function __construct(private array $responses)
    {
        parent::__construct();
    }

    protected function createHttpClient(array $config = []): Client
    {
        $transport = fn(string $name) => function(RequestInterface $request, array $options) use ($name): PromiseInterface {
            $this->sent[] = [
                'transport' => $name,
                'uri' => (string) $request->getUri(),
                'pin' => $options['curl'][CURLOPT_RESOLVE] ?? null,
            ];
            return Create::promiseFor(array_shift($this->responses));
        };

        $config['handler'] = HandlerStack::create(Proxy::wrapStreaming($transport('curl'), $transport('stream')));
        return new Client($config);
    }

    // No DNS in this test: every host resolves to one fixed public address.
    protected function resolvePublicIps(string $url): ?array
    {
        return ['93.184.216.34'];
    }
}

function assert_pinned(RoutedWebmentions $service, array $expected, string $label): void
{
    assert_true(count($service->sent) === count($expected), "{$label}: sends " . count($expected) . ' request(s)');
    foreach ($expected as $i => $pin) {
        $sent = $service->sent[$i] ?? null;
        assert_true(($sent['transport'] ?? null) === 'curl', "{$label}: request " . ($i + 1) . ' goes through cURL');
        assert_true(($sent['pin'] ?? null) === [$pin], "{$label}: request " . ($i + 1) . " is pinned to {$pin}");
    }
}

$service = new RoutedWebmentions([new Response(200, [], 'ok')]);
$service->safeOutboundRequest('GET', 'https://one.example/', 1024);
assert_pinned($service, ['one.example:443:93.184.216.34'], 'capped GET');

$service = new RoutedWebmentions([new Response(200)]);
$service->safeOutboundRequest('HEAD', 'https://one.example/');
assert_pinned($service, ['one.example:443:93.184.216.34'], 'HEAD');

$service = new RoutedWebmentions([
    new Response(302, ['Location' => 'http://two.example/next']),
    new Response(200, [], 'ok'),
]);
$service->safeOutboundRequest('GET', 'https://one.example/', 1024);
assert_pinned($service, ['one.example:443:93.184.216.34', 'two.example:80:93.184.216.34'], 'redirected GET');

$service = new RoutedWebmentions([
    new Response(307, ['Location' => 'https://two.example/inbox']),
    new Response(202),
]);
$service->safePostForm('https://one.example/inbox', ['source' => 'https://a.example/', 'target' => 'https://b.example/']);
assert_pinned($service, ['one.example:443:93.184.216.34', 'two.example:443:93.184.216.34'], 'redirected POST');

if ($failures > 0) {
    echo "{$failures} test(s) failed.\n";
    exit(1);
}

echo "All tests passed.\n";
exit(0);
