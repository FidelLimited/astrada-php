<?php

declare(strict_types=1);

namespace Astrada\Tests\Scripts;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * scripts/update-type.mjs on small listings, with the PHP forms of "may be absent" (?X and X|null).
 * Skipped where the script did not ship (the public export) or node is missing.
 */
final class UpdateTypeTest extends TestCase
{
    /**
     * @param list<string> $old
     * @param list<string> $new
     * @param list<string> $staged
     * @return array{0: string, 1: string}
     */
    private static function updateType(string $type, array $old, array $new, array $staged = ['src/Model/A.php']): array
    {
        $script = dirname(__DIR__, 2) . '/scripts/update-type.mjs';
        if (!is_file($script)) {
            self::markTestSkipped('scripts/update-type.mjs is not in this tree');
        }
        exec('command -v node', $ignored, $code);
        if ($code !== 0) {
            self::markTestSkipped('node is not installed');
        }
        $dir = sys_get_temp_dir() . '/update-type-' . bin2hex(random_bytes(4));
        mkdir($dir);
        try {
            file_put_contents("$dir/old.json", json_encode($old));
            file_put_contents("$dir/new.json", json_encode($new));
            file_put_contents("$dir/staged.txt", implode("\n", $staged) . "\n");
            $args = array_map('escapeshellarg', [$script, $type, "$dir/old.json", "$dir/new.json", "$dir/staged.txt", "$dir/report.md"]);
            exec('node ' . implode(' ', $args) . ' 2>/dev/null', $out, $code);
            self::assertSame(0, $code);
            return [trim(implode("\n", $out)), (string) file_get_contents("$dir/report.md")];
        } finally {
            array_map('unlink', (array) glob("$dir/*"));
            rmdir($dir);
        }
    }

    /** @return iterable<string, array{list<string>, list<string>}> */
    public static function compatible(): iterable
    {
        yield 'a field made optional with ?' => [['A', 'A::f: string [required]'], ['A', 'A::f?: string']];
        yield 'a parameter made optional with ?X' => [['C', 'C::m#0 a: string [required]'], ['C', 'C::m#0 a?: ?string']];
        yield 'a parameter made optional with X|null' => [['C', 'C::m#0 a: string [required]'], ['C', 'C::m#0 a?: string|null']];
        yield 'a new optional field' => [['A', 'A::f: string'], ['A', 'A::f: string', 'A::g?: string']];
        yield 'a new required field on a response model' => [['A', 'A::f: string'], ['A', 'A::f: string', 'A::g: string']];
        yield 'a new model with required fields' => [['A'], ['A', 'B', 'B::x: string [required]']];
    }

    /**
     * @param list<string> $old
     * @param list<string> $new
     */
    #[DataProvider('compatible')]
    public function testCompatibleChangesKeepTheType(array $old, array $new): void
    {
        self::assertSame(['fix', ''], self::updateType('fix', $old, $new));
    }

    /** @return iterable<string, array{list<string>, list<string>, string}> */
    public static function breaking(): iterable
    {
        yield 'a removed field' => [['A', 'A::f: string'], ['A'], 'removed or renamed'];
        yield 'a changed type' => [['A', 'A::f: string'], ['A', 'A::f: int'], 'changed type or position'];
        yield 'a type made nullable but still required' => [['A', 'A::f: string'], ['A', 'A::f: ?string'], 'changed type or position'];
        yield 'an optional parameter made required' => [['C', 'C::m#0 a?: ?string'], ['C', 'C::m#0 a: string [required]'], 'changed type or position'];
        yield 'an optional field made required' => [['A', 'A::f?: string'], ['A', 'A::f: string [required]'], 'now required'];
        yield 'a new required input field' => [['A', 'A::f?: string'], ['A', 'A::f?: string', 'A::g: string [required]'], 'newly required'];
        yield 'a moved parameter' => [['C', 'C::m#0 a: string [required]'], ['C', 'C::m#1 a: string [required]'], 'changed type or position'];
    }

    /**
     * @param list<string> $old
     * @param list<string> $new
     */
    #[DataProvider('breaking')]
    public function testBreakingChangesAddTheBang(array $old, array $new, string $kind): void
    {
        [$type, $report] = self::updateType('fix', $old, $new);
        self::assertSame('fix!', $type);
        self::assertStringContainsString("- {$kind}: ", $report);
    }

    public function testOnlyThePinMovingIsAChore(): void
    {
        self::assertSame('chore', self::updateType('feat', ['A'], ['A'], ['.api-spec-version'])[0]);
    }

    public function testABreakingTypeStaysBreaking(): void
    {
        self::assertSame('feat!', self::updateType('feat!', ['A'], ['A'])[0]);
    }
}
