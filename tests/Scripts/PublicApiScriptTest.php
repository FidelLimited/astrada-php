<?php

declare(strict_types=1);

namespace Astrada\Tests\Scripts;

use PHPUnit\Framework\TestCase;

/**
 * scripts/public-api.php on the small tree in tests/fixtures/public-api. The listing must equal
 * expected.json; the assertions below name what each part of it shows. Skipped where the script
 * did not ship (the public export).
 */
final class PublicApiScriptTest extends TestCase
{
    /** @return list<string> */
    private static function listing(): array
    {
        $root = dirname(__DIR__, 2);
        $script = $root . '/scripts/public-api.php';
        if (!is_file($script)) {
            self::markTestSkipped('scripts/public-api.php is not in this tree');
        }
        $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script)
            . ' --src ' . escapeshellarg($root . '/tests/fixtures/public-api') . ' --namespace ' . escapeshellarg('Fixture\\PublicApi');
        exec($command . ' 2>&1', $out, $code);
        self::assertSame(0, $code, implode("\n", $out));
        $list = json_decode(implode("\n", $out), true);
        self::assertIsArray($list);
        /** @var list<string> $list */
        return $list;
    }

    public function testTheListingOfTheFixtureTree(): void
    {
        $expected = json_decode((string) file_get_contents(dirname(__DIR__) . '/fixtures/public-api/expected.json'), true);
        self::assertSame($expected, self::listing());
    }

    public function testInputModelsComeFromTheApiMethodsAndTheParamsNames(): void
    {
        $list = self::listing();
        // A request body named otherwise than *Params counts, because an API method takes it.
        self::assertContains('Fixture\\PublicApi\\Model\\WidgetBody::name: string [required]', $list);
        // So does a model it uses, and a *Params model no API method takes.
        self::assertContains('Fixture\\PublicApi\\Model\\Part::size: int [required]', $list);
        self::assertContains('Fixture\\PublicApi\\Model\\ThingParams::x: string [required]', $list);
        // An optional request body (?WidgetPatch $widget_patch = null) counts too.
        self::assertContains('Fixture\\PublicApi\\Model\\WidgetPatch::colour: string [required]', $list);
        // And a model an input model holds as the values of a map (array<string,Tag>).
        self::assertContains('Fixture\\PublicApi\\Model\\Tag::label: string [required]', $list);
        // A response model, and a model only a response uses, are not inputs.
        self::assertContains('Fixture\\PublicApi\\Model\\Widget::id: string', $list);
        self::assertContains('Fixture\\PublicApi\\Model\\Gear::teeth: int', $list);
    }

    public function testNullableAndMissingSetters(): void
    {
        $list = self::listing();
        // ?X and X|null setters both read as optional, never required.
        self::assertContains('Fixture\\PublicApi\\Model\\WidgetBody::note?: string', $list);
        self::assertContains('Fixture\\PublicApi\\Model\\WidgetBody::loose?: string', $list);
        // A field with no setter reads as optional (see the comment in the script).
        self::assertContains('Fixture\\PublicApi\\Model\\ThingParams::y?: string', $list);
    }

    public function testWhatIsLeftOut(): void
    {
        $text = implode("\n", self::listing());
        self::assertStringNotContainsString('Internal', $text);
        self::assertStringNotContainsString('contentType', $text);
    }
}
