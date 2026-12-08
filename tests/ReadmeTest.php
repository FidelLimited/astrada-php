<?php

declare(strict_types=1);

namespace Astrada\Tests;

use Astrada\Tests\Support\ReadmeHarness;
use Astrada\Webhook\Webhooks;
use PHPUnit\Framework\TestCase;

/**
 * Every PHP sample in README.md: each passes `php -l`, and all but the ones marked
 * `<!-- lint-only -->` run, in order, against a stand-in API (tests/Support/ReadmeHarness.php).
 */
final class ReadmeTest extends TestCase
{
    /** @return list<array{code: string, lintOnly: bool}> */
    private static function samples(): array
    {
        $readme = (string) file_get_contents(__DIR__ . '/../README.md');
        preg_match_all('/(<!-- lint-only -->\n)?```php\n(.*?)```/s', $readme, $matches, PREG_SET_ORDER);
        return array_map(static fn (array $m): array => ['code' => $m[2], 'lintOnly' => $m[1] !== ''], $matches);
    }

    public function testEverySampleIsValidPhp(): void
    {
        $samples = self::samples();
        self::assertGreaterThan(15, count($samples));
        foreach ($samples as $i => $sample) {
            $code = $sample['code'];
            if ($sample['lintOnly']) {
                $code = "class ReadmeSample\n{\n" . $code . "}\n";
            }
            $file = tempnam(sys_get_temp_dir(), 'readme') . '.php';
            file_put_contents($file, "<?php\n" . $code);
            exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $status);
            unlink($file);
            self::assertSame(0, $status, "README sample $i:\n" . $sample['code'] . "\n" . implode("\n", $output));
        }
    }

    public function testTheSamplesRun(): void
    {
        $secret = 'whsec_' . base64_encode(str_repeat('k', 32));
        foreach ([
            'ASTRADA_ACCOUNT_ID' => '11111111-2222-4333-8444-555555555555', 'ASTRADA_CLIENT_ID' => 'readme-client',
            'ASTRADA_CLIENT_SECRET' => 'readme-secret', 'ASTRADA_SDK_CLIENT_ID' => 'readme-sdk-client',
            'ASTRADA_SDK_CLIENT_SECRET' => 'readme-sdk-secret', 'ASTRADA_WEBHOOK_SECRET' => $secret,
        ] as $name => $value) {
            putenv("$name=$value");
        }
        $uses = [];
        $body = [];
        foreach (self::samples() as $sample) {
            if ($sample['lintOnly']) {
                continue;
            }
            foreach (explode("\n", $sample['code']) as $line) {
                if (preg_match('/^use [^;]+;$/', $line)) {
                    $uses[$line] = true;
                } else {
                    $body[] = $line;
                }
            }
        }
        $code = "<?php\n" . implode("\n", array_keys($uses)) . "\n" . implode("\n", $body);
        $code = str_replace('new Astrada\Client(', '\Astrada\Tests\Support\ReadmeHarness::client(', $code);
        // After the samples: a signed delivery through the sample's own answerDelivery().
        $delivery = '{"_links":{"self":{"href":"/transactions/9e4c1a52-7d3b-4f8e-a1c6-5b2d8e7f0a13"}},"id":"9e4c1a52-7d3b-4f8e-a1c6-5b2d8e7f0a13"}';
        $code .= "\nreturn [answerDelivery(\$webhooks, " . var_export($delivery, true) . ', '
            . var_export(Webhooks::signTestWebhook($secret, $delivery, 'transaction.created'), true) . "),"
            . " answerDelivery(\$webhooks, '{}', ['webhook-id' => 'x', 'webhook-timestamp' => '1', 'webhook-signature' => 'v1,x'])];\n";
        $file = tempnam(sys_get_temp_dir(), 'readme-run') . '.php';
        file_put_contents($file, $code);
        ReadmeHarness::$requests = [];
        ob_start();
        try {
            $answers = (static fn () => require $file)();
        } finally {
            $output = (string) ob_get_clean();
            unlink($file);
            foreach (['ASTRADA_ACCOUNT_ID', 'ASTRADA_CLIENT_ID', 'ASTRADA_CLIENT_SECRET', 'ASTRADA_SDK_CLIENT_ID',
                'ASTRADA_SDK_CLIENT_SECRET', 'ASTRADA_WEBHOOK_SECRET'] as $name) {
                putenv($name);
            }
        }
        self::assertSame([200, 400], $answers);
        self::assertStringContainsString('Send this link: https://enroll.astrada.co/l/abc', $output);
        self::assertStringContainsString('issuer_declined The bank declined the check. retryable: true', $output);
        self::assertStringContainsString('enrolled', $output);
        self::assertStringContainsString('an earlier call with this key made this webhook', $output);
        self::assertStringContainsString('Not found: No such subaccount', $output);
        self::assertStringContainsString('transaction 9e4c1a52-7d3b-4f8e-a1c6-5b2d8e7f0a13', $output);
        self::assertStringContainsString('bl_northwind active', $output);
        self::assertStringContainsString('card ending 4242', $output);
        // The messages come back oldest first, whatever the link order.
        self::assertStringContainsString("2 messages\nAUTH_REQU APPROVED\nFINL_ADVC APPROVED\n", $output);
        $keys = array_filter(array_map(static fn ($r) => $r->getHeaderLine('Idempotency-Key'), ReadmeHarness::$requests));
        self::assertContains('northwind-webhook-setup-1', $keys);
        self::assertContains('northwind-subaccount-42', $keys);
    }
}
