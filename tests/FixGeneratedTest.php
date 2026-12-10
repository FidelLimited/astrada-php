<?php

declare(strict_types=1);

namespace Astrada\Tests;

use PHPUnit\Framework\TestCase;

/**
 * scripts/fix_generated.py --serializer can run twice on the same file: the second run finds its
 * edits already made and leaves the file as it is. Skipped where the script did not ship (the
 * public export) or python3 is missing.
 */
final class FixGeneratedTest extends TestCase
{
    public function testTheSerializerStepCanRunAgain(): void
    {
        $script = dirname(__DIR__) . '/scripts/fix_generated.py';
        if (!is_file($script)) {
            self::markTestSkipped('scripts/fix_generated.py is not in this tree');
        }
        exec('command -v python3', $out, $code);
        if ($code !== 0) {
            self::markTestSkipped('python3 is not installed');
        }
        $file = (string) tempnam(sys_get_temp_dir(), 'serializer');
        $fixed = (string) file_get_contents(dirname(__DIR__) . '/src/ObjectSerializer.php');
        file_put_contents($file, $fixed);
        $out = [];
        try {
            exec('python3 ' . escapeshellarg($script) . ' --serializer ' . escapeshellarg($file) . ' 2>&1', $out, $code);
            self::assertSame(0, $code, implode("\n", $out));
            self::assertSame($fixed, file_get_contents($file));
        } finally {
            unlink($file);
        }
    }
}
