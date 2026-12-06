<?php

declare(strict_types=1);

namespace Astrada\Tests\Cookbook;

use Astrada\Tests\Support\Cookbook;
use PHPUnit\Framework\TestCase;

/**
 * Every recipe in examples/ has a test class here, loads without starting its demo, and carries the
 * region markers the docs.astrada.co Cookbook pages copy code from: the same names, in the same
 * order, as the TypeScript, Python and Java example files (api-spec scripts/cookbook-pins.json).
 */
final class CookbookCoverageTest extends TestCase
{
    private const REGIONS = [
        '01-receive-webhooks.php' => ['job-types', 'stores', 'receive', 'transaction-table', 'worker'],
        '02-register-webhook-per-subaccount.php' => ['registrations', 'ensure-webhook'],
        '03-subaccount-per-customer.php' => ['directory', 'subaccount-for-customer'],
        '04-browser-token-for-enrollment.php' => ['inputs', 'token-route', 'scopes-for-environment'],
        '05-list-cards-with-state.php' => ['ranking', 'cards-with-state'],
        '06-transactions-and-messages.php' => ['message-ids', 'transactions-with-messages', 'message-times'],
        '14-bulk-feed-submit-and-webhook.php' => ['submit', 'feed-results', 'results', 'on-event'],
        '15-spend-by-subaccount-and-card.php' => ['report-types', 'totals', 'spend-report'],
    ];

    public function testEveryRecipeHasATestClassAndEveryTestClassARecipe(): void
    {
        $recipes = array_map('basename', glob(Cookbook::EXAMPLES . '/*.php') ?: []);
        sort($recipes);
        self::assertSame(array_keys(self::REGIONS), $recipes, 'a recipe without its regions listed here, or the other way round');
        $tests = array_map(static fn (string $path): string => substr(basename($path), 6, 2),
            glob(__DIR__ . '/Recipe*Test.php') ?: []);
        sort($tests);
        self::assertSame(array_map(static fn (string $file): string => substr($file, 0, 2), $recipes), $tests,
            'a recipe without a test class, or a test class without a recipe');
    }

    public function testEveryRecipeCarriesItsRegionsInOrderOnePerLineAndNotNested(): void
    {
        foreach (self::REGIONS as $file => $expected) {
            $lines = file(Cookbook::EXAMPLES . '/' . $file, FILE_IGNORE_NEW_LINES) ?: [];
            $starts = [];
            $open = [];
            foreach ($lines as $number => $line) {
                if (!str_contains($line, 'cookbook:')) {
                    continue;
                }
                $where = $file . ':' . ($number + 1);
                self::assertSame(1, preg_match('#^\s*// cookbook:(start|end) ([a-z0-9][a-z0-9-]*)$#', $line, $marker), $where . ' is not a marker line');
                [, $kind, $name] = $marker;
                if ($kind === 'start') {
                    self::assertSame([], $open, $where . ' starts "' . $name . '" inside another region');
                    $open[] = $name;
                    $starts[] = $name;
                } else {
                    self::assertSame([$name], $open, $where . ' ends "' . $name . '", which is not the open region');
                    $open = [];
                }
            }
            self::assertSame([], $open, $file . ' leaves a region open');
            self::assertSame($expected, $starts, $file . ': region names or order differ from the other SDKs');
        }
    }

    /** A recipe runs its demo only when run directly: including one prints nothing and reads no variable. */
    public function testEveryRecipeLoadsWithoutStartingItsDemo(): void
    {
        foreach (array_keys(self::REGIONS) as $file) {
            $code = sprintf('require %s; require %s; echo "loaded";',
                var_export(__DIR__ . '/../../vendor/autoload.php', true), var_export(Cookbook::EXAMPLES . '/' . $file, true));
            $process = proc_open([PHP_BINARY, '-d', 'display_errors=stderr', '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, []);
            self::assertIsResource($process);
            $out = stream_get_contents($pipes[1]);
            $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $status = proc_close($process);
            self::assertSame([0, 'loaded', ''], [$status, $out, $err], $file);
        }
    }
}
