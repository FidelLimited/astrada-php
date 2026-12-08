<?php

declare(strict_types=1);

namespace Astrada\Tests\Reference;

use Astrada\Client;
use PHPUnit\Framework\TestCase;

/**
 * examples/reference holds one sample program per API operation the client exposes, named
 * <operationId>.php, for the "PHP SDK" sample on docs.astrada.co's API reference pages (api-spec
 * reads the `# region sample` part from the public tag). The operations are the generated API
 * classes' (src/Api, src/Banking/Api, src/Sandbox/Api: the public, banking and sandbox-only
 * definitions); the client exposes an operation when a method of one of its namespaces calls it.
 */
final class ReferenceCoverageTest extends TestCase
{
    /**
     * Operations of the generated API classes the client does not expose, so they have no sample:
     * operationId => reason. Every operation is exposed today.
     *
     * @var array<string, string>
     */
    private const NOT_EXPOSED = [];

    private const REGION_START = '# region sample';
    private const REGION_END = '# endregion sample';

    /** @return list<string> every operationId of the generated API classes */
    private static function operations(): array
    {
        $operations = [];
        foreach (['Api' => 'Astrada\\Api\\', 'Banking/Api' => 'Astrada\\Banking\\Api\\', 'Sandbox/Api' => 'Astrada\\Sandbox\\Api\\'] as $folder => $namespace) {
            foreach (glob(__DIR__ . '/../../src/' . $folder . '/*Api.php') ?: [] as $file) {
                $class = $namespace . basename($file, '.php');
                $constant = (new \ReflectionClass($class))->getConstant('contentTypes');
                self::assertIsArray($constant, $class);
                foreach (array_keys($constant) as $operation) {
                    $operations[] = (string) $operation;
                }
            }
        }
        sort($operations);
        return $operations;
    }

    /**
     * The exposed operations: operationId => the call a sample makes ('$client->subaccounts->create(').
     * A namespace method exposes the operations it calls as `$this-><api>-><operation>(`.
     *
     * @return array<string, string>
     */
    private static function exposed(): array
    {
        $known = array_flip(self::operations());
        $calls = [];
        foreach ((new \ReflectionClass(Client::class))->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $type = $property->getType();
            if (!$type instanceof \ReflectionNamedType || !str_starts_with($type->getName(), 'Astrada\\Resources\\')) {
                continue;
            }
            $source = (string) file_get_contents((string) (new \ReflectionClass($type->getName()))->getFileName());
            $tokens = array_values(array_filter(token_get_all($source),
                static fn ($token): bool => !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));
            $method = null;
            foreach ($tokens as $i => $token) {
                if (is_array($token) && $token[0] === T_FUNCTION && is_array($tokens[$i + 1] ?? null)) {
                    $method = $tokens[$i + 1][1];
                }
                $isCall = is_array($token) && $token[0] === T_VARIABLE && $token[1] === '$this'
                    && self::is($tokens[$i + 1] ?? null, T_OBJECT_OPERATOR) && self::is($tokens[$i + 2] ?? null, T_STRING)
                    && self::is($tokens[$i + 3] ?? null, T_OBJECT_OPERATOR) && self::is($tokens[$i + 4] ?? null, T_STRING)
                    && ($tokens[$i + 5] ?? null) === '(';
                if (!$isCall) {
                    continue;
                }
                $operation = $tokens[$i + 4][1];
                if (isset($known[$operation]) && !isset($calls[$operation])) {
                    $calls[$operation] = sprintf('$client->%s->%s(', $property->getName(), $method);
                }
            }
        }
        ksort($calls);
        return $calls;
    }

    private static function is(mixed $token, int $kind): bool
    {
        return is_array($token) && $token[0] === $kind;
    }

    /** $code (PHP without its opening tag) with its comments of every kind taken out, read by PHP's tokenizer. */
    private static function withoutComments(string $code): string
    {
        $text = '';
        foreach (array_slice(token_get_all("<?php\n" . $code), 1) as $token) {
            if (!is_array($token)) {
                $text .= $token;
            } elseif ($token[0] !== T_COMMENT && $token[0] !== T_DOC_COMMENT) {
                $text .= $token[1];
            }
        }
        return $text;
    }

    /** @return list<string> the file names in examples/reference */
    private static function files(): array
    {
        $files = array_values(array_diff(scandir(ReferenceSamplesTest::EXAMPLES) ?: [], ['.', '..']));
        sort($files);
        return $files;
    }

    public function testEveryOperationIsExposedOrAllowlistedWithAReason(): void
    {
        $operations = self::operations();
        $exposed = self::exposed();
        self::assertGreaterThan(60, count($operations));
        foreach (self::NOT_EXPOSED as $operation => $reason) {
            self::assertContains($operation, $operations, $operation . ' in NOT_EXPOSED is not an operation');
            self::assertArrayNotHasKey($operation, $exposed, $operation . ' is exposed: take it out of NOT_EXPOSED and add its sample');
            self::assertNotSame('', trim($reason), $operation . ' needs a reason');
        }
        self::assertSame([], array_values(array_diff($operations, array_keys($exposed), array_keys(self::NOT_EXPOSED))),
            'operations neither exposed nor in NOT_EXPOSED');
    }

    public function testEveryExposedOperationHasExactlyOneSampleAndEverySampleNamesOne(): void
    {
        $exposed = self::exposed();
        $operations = self::operations();
        $names = [];
        foreach (self::files() as $file) {
            self::assertStringEndsWith('.php', $file, $file . ' is not a .php sample');
            $operation = substr($file, 0, -4);
            self::assertContains($operation, $operations, $file . ' names no operation');
            self::assertArrayNotHasKey($operation, self::NOT_EXPOSED, $file . ' is for an operation in NOT_EXPOSED');
            $names[] = $operation;
        }
        // One file per operation, also on a file system that ignores case.
        $lower = array_map('strtolower', $names);
        self::assertSame(array_values(array_unique($lower)), $lower, 'two samples differ only in case');
        self::assertSame(array_keys($exposed), $names, 'exposed operations without a sample, or samples without one');
        // And each runs in ReferenceSamplesTest.
        $cases = array_keys(ReferenceSamplesTest::cases());
        sort($cases);
        self::assertSame($names, $cases, 'a sample without its case in ReferenceSamplesTest, or the other way round');
    }

    public function testEverySampleHasOneRegionWithTheClientAndItsOperationsCall(): void
    {
        $exposed = self::exposed();
        foreach (self::files() as $file) {
            $operation = substr($file, 0, -4);
            $lines = file(ReferenceSamplesTest::EXAMPLES . '/' . $file, FILE_IGNORE_NEW_LINES) ?: [];
            $starts = array_keys($lines, self::REGION_START, true);
            $ends = array_keys($lines, self::REGION_END, true);
            self::assertCount(1, $starts, $file . ': one "' . self::REGION_START . '" line');
            self::assertCount(1, $ends, $file . ': one "' . self::REGION_END . '" line');
            self::assertLessThan($ends[0], $starts[0], $file . ': the region ends after it starts');
            foreach ($lines as $number => $line) {
                if (str_contains($line, 'region sample') && $number !== $starts[0] && $number !== $ends[0]) {
                    self::fail($file . ':' . ($number + 1) . ' is not a marker line');
                }
            }
            $region = array_slice($lines, $starts[0] + 1, $ends[0] - $starts[0] - 1);
            $code = implode("\n", $region);
            self::assertSame(rtrim(ReferenceSamplesTest::CLIENT_LINE, "\n"), $region[0] ?? '', $file . ': the region starts with the client set-up');
            self::assertSame(1, substr_count(self::withoutComments($code), $exposed[$operation]),
                $file . ': the region calls ' . $exposed[$operation] . ' once, outside comments');
            self::assertStringContainsString('echo ', $code, $file . ': the region prints a field');
            self::assertSame(self::REGION_END, $lines[array_key_last($lines)], $file . ': the file ends with the region');
        }
    }

    /** The content rules of the samples: whole programs, no helpers, plain characters, no secrets. */
    public function testEverySampleKeepsTheContentRules(): void
    {
        foreach (self::files() as $file) {
            $text = (string) file_get_contents(ReferenceSamplesTest::EXAMPLES . '/' . $file);
            foreach (token_get_all($text) as $token) {
                if (is_array($token)) {
                    self::assertNotContains($token[0], [T_FUNCTION, T_FN, T_CLASS, T_INTERFACE, T_TRAIT, T_NAMESPACE],
                        $file . ': no helper functions or classes, the region is the program');
                }
            }
            foreach (["\u{2014}" => 'an em dash', "\u{2013}" => 'an en dash', 'preg_' => 'a regular expression',
                'ereg' => 'a regular expression', 'whsec_' => 'a webhook secret', 'clientSecret:' => 'a client secret',
                'production' => 'the production environment'] as $needle => $what) {
                self::assertStringNotContainsString($needle, $text, $file . ' contains ' . $what);
            }
        }
    }

    /** scripts/public-export.sh ships examples/ (with examples/reference) to the public repository. */
    public function testThePublicExportShipsTheSamples(): void
    {
        $path = __DIR__ . '/../../scripts/public-export.sh';
        if (!is_file($path)) {
            // The public repository itself: it has no scripts/, and its examples/reference is checked above.
            self::markTestSkipped('scripts/public-export.sh is not in the public repository');
        }
        $script = (string) file_get_contents($path);
        $start = strpos($script, "\nALLOWLIST=(\n");
        self::assertNotFalse($start, 'no ALLOWLIST in scripts/public-export.sh');
        $end = strpos($script, "\n)\n", $start);
        self::assertNotFalse($end);
        $paths = array_map('trim', explode("\n", substr($script, $start + strlen("\nALLOWLIST=(\n"), $end - $start - strlen("\nALLOWLIST=(\n"))));
        self::assertContains('examples', $paths, 'scripts/public-export.sh does not export examples/');
        self::assertContains('tests', $paths, 'the export runs these tests, so it needs tests/');
    }
}
