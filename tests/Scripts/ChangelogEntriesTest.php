<?php

declare(strict_types=1);

namespace Astrada\Tests\Scripts;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * scripts/changelog-entries.php on throwaway git repositories: an api-spec one and an SDK one whose
 * update commits move .api-spec-version. Skipped where the script did not ship (the public export)
 * or git is missing.
 */
final class ChangelogEntriesTest extends TestCase
{
    private static string $dir = '';
    private static string $spec = '';
    /** @var array<string, string|false> */
    private static array $env = [];
    /** @var array<string, string> api-spec commit by name */
    private static array $pins = [];

    public static function setUpBeforeClass(): void
    {
        if (!is_file(self::script())) {
            return;
        }
        exec('command -v git', $ignored, $code);
        if ($code !== 0) {
            return;
        }
        // No user or system git config (signing, hooks) in these repositories. The previous values
        // come back in tearDownAfterClass, so later test classes see git as before.
        self::$env = ['GIT_CONFIG_GLOBAL' => getenv('GIT_CONFIG_GLOBAL'), 'GIT_CONFIG_NOSYSTEM' => getenv('GIT_CONFIG_NOSYSTEM')];
        putenv('GIT_CONFIG_GLOBAL=/dev/null');
        putenv('GIT_CONFIG_NOSYSTEM=1');
        self::$dir = sys_get_temp_dir() . '/changelog-entries-' . bin2hex(random_bytes(4));
        self::$spec = self::$dir . '/api-spec';
        self::init(self::$spec);
        $commits = [
            'base' => ['api/cards.yaml', 'chore: start'],
            'webhooks' => ['api/webhooks.yaml', 'fix(webhooks): make type optional in the bulk-feed webhook payload (#757)'],
            'docs' => ['docs-site/order.mjs', 'fix(docs): read the reference sidebar order from _order.yaml (#768)'],
            'ci' => ['package.json', 'fix(ci): pin the node version'],
            'release' => ['redocly.yaml', 'feat(release): tag each merge'],
            'build' => ['plugins/bundle/x.js', 'fix(build): bundle faster'],
            'plain' => ['api/cards.yaml', 'docs: reword the card descriptions'],
            'perf' => ['api/cards.yaml', 'perf(cards): smaller card list responses (#9)'],
            'fixbang' => ['api/cards.yaml', 'fix(cards)!: drop the legacy card status (#10)'],
            'refactorbang' => ['api/cards.yaml', 'refactor(cards)!: split the card schema (#11)'],
            'cibang' => ['package.json', 'fix(ci)!: require node 22 for the bundle (#12)'],
            'jira' => ['api/cardholder.yaml', 'feat(cardholder): legal entity per network, id optional (SHIP-7636) (#770)'],
            'onlykey' => ['api/cards.yaml', 'fix: SHIP-7700 (#771)'],
        ];
        foreach ($commits as $name => [$path, $subject]) {
            self::$pins[$name] = self::commit(self::$spec, [$path => $name], $subject);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$dir !== '') {
            exec('rm -rf ' . escapeshellarg(self::$dir));
        }
        foreach (self::$env as $name => $value) {
            putenv($value === false ? $name : "{$name}={$value}");
        }
        self::$env = [];
    }

    protected function setUp(): void
    {
        if (!is_file(self::script())) {
            self::markTestSkipped('scripts/changelog-entries.php is not in this tree');
        }
        if (self::$dir === '') {
            self::markTestSkipped('git is not installed');
        }
    }

    private static function script(): string
    {
        return dirname(__DIR__, 2) . '/scripts/changelog-entries.php';
    }

    private static function git(string $repo, string ...$args): string
    {
        $command = 'git -C ' . escapeshellarg($repo) . ' ' . implode(' ', array_map('escapeshellarg', $args));
        exec($command . ' 2>&1', $out, $code);
        self::assertSame(0, $code, $command . "\n" . implode("\n", $out));
        return trim(implode("\n", $out));
    }

    private static function init(string $repo): void
    {
        mkdir($repo, 0777, true);
        self::git($repo, 'init', '-q', '-b', 'main');
    }

    /** @param array<string, string|null> $files content by path; null deletes the file */
    private static function commit(string $repo, array $files, string $subject): string
    {
        foreach ($files as $path => $content) {
            if ($content === null) {
                self::git($repo, 'rm', '-q', $path);
                continue;
            }
            @mkdir(dirname("$repo/$path"), 0777, true);
            file_put_contents("$repo/$path", $content . "\n");
            self::git($repo, 'add', $path);
        }
        self::git($repo, '-c', 'user.name=t', '-c', 'user.email=t@example.com', 'commit', '-q', '-m', $subject);
        return self::git($repo, 'rev-parse', 'HEAD');
    }

    /**
     * An SDK repository with a first commit (pinned to $from, or no pin) and then $commits, each a
     * subject and the pin it moves to (null: the pin stays). Returns the entry lines for the range
     * after the first commit.
     *
     * @param list<array{string, string|null}> $commits
     * @return list<string>
     */
    private static function entries(?string $from, array $commits, bool $withSpec = true): array
    {
        $sdk = self::$dir . '/sdk-' . bin2hex(random_bytes(4));
        self::init($sdk);
        $first = self::commit($sdk, ['src/A.php' => 'first'] + ($from === null ? [] : ['.api-spec-version' => $from]), 'chore: first');
        foreach ($commits as $i => [$subject, $pin]) {
            self::commit($sdk, ['src/A.php' => "change $i"] + ($pin === null ? [] : ['.api-spec-version' => $pin]), $subject);
        }
        $command = escapeshellarg(PHP_BINARY) . ' ' . implode(' ', array_map('escapeshellarg', [self::script(), $sdk, "$first..HEAD", 'src']));
        $env = $withSpec ? 'API_SPEC_GIT_DIR=' . escapeshellarg(self::$spec . '/.git') : 'API_SPEC_GIT_DIR=';
        exec("$env $command 2>&1", $out, $code);
        self::assertSame(0, $code, implode("\n", $out));
        return $out;
    }

    private static function update(string $pin, string $type = 'fix'): string
    {
        return "$type: update SDK from api-spec " . substr($pin, 0, 12);
    }

    public function testAnUpdateListsTheFixItCarriedWithoutThePullRequestNumber(): void
    {
        $to = self::$pins['webhooks'];
        self::assertSame(
            ['- fix(webhooks): make type optional in the bulk-feed webhook payload'],
            self::entries(self::$pins['base'], [[self::update($to), $to]]),
        );
    }

    public function testADocsOnlyApiSpecRangeKeepsTheUpdateLine(): void
    {
        $to = self::$pins['docs'];
        self::assertSame(['- ' . self::update($to)], self::entries(self::$pins['webhooks'], [[self::update($to), $to]]));
    }

    public function testUnbundledPathsAndTheCiReleaseAndBuildScopesAreLeftOut(): void
    {
        // webhooks..perf holds the docs-site fix (not bundled), fix(ci), feat(release) and
        // fix(build) on bundled paths, a docs: commit, and the perf commit, the only one kept.
        $to = self::$pins['perf'];
        self::assertSame(['- perf(cards): smaller card list responses'], self::entries(self::$pins['webhooks'], [[self::update($to), $to]]));
    }

    public function testWithoutApiSpecGitDirTheUpdateKeepsItsLine(): void
    {
        $to = self::$pins['webhooks'];
        self::assertSame(['- ' . self::update($to)], self::entries(self::$pins['base'], [[self::update($to), $to]], false));
    }

    public function testAPinApiSpecDoesNotHaveKeepsTheUpdateLine(): void
    {
        $to = self::$pins['webhooks'];
        self::assertSame(['- ' . self::update($to)], self::entries(str_repeat('d', 40), [[self::update($to), $to]]));
    }

    public function testNoPinBeforeTheUpdateKeepsTheUpdateLine(): void
    {
        $to = self::$pins['webhooks'];
        self::assertSame(['- ' . self::update($to)], self::entries(null, [[self::update($to), $to]]));
    }

    public function testABreakingUpdateKeepsItsLineBeforeTheApiSpecLines(): void
    {
        $to = self::$pins['webhooks'];
        self::assertSame(
            ['- ' . self::update($to, 'fix!'), '- fix(webhooks): make type optional in the bulk-feed webhook payload'],
            self::entries(self::$pins['base'], [[self::update($to, 'fix!'), $to]]),
        );
    }

    public function testAChoreUpdateStaysOutEvenWhenItsRangeHoldsAFix(): void
    {
        $to = self::$pins['webhooks'];
        self::assertSame([], self::entries(self::$pins['base'], [[self::update($to, 'chore'), $to]]));
    }

    public function testANonBreakingUpdateDropsTheBangOfTheApiSpecSubjects(): void
    {
        // fix(cards)!: is listed as fix(cards):, and refactor(cards)!: becomes refactor(cards):,
        // which is left out.
        $to = self::$pins['refactorbang'];
        self::assertSame(['- fix(cards): drop the legacy card status'], self::entries(self::$pins['perf'], [[self::update($to), $to]]));
    }

    public function testABreakingUpdateLeavesOutABreakingCiSubject(): void
    {
        $to = self::$pins['cibang'];
        self::assertSame(['- ' . self::update($to, 'feat!')], self::entries(self::$pins['refactorbang'], [[self::update($to, 'feat!'), $to]]));
    }

    public function testABreakingUpdateKeepsTheBangOfTheApiSpecSubjects(): void
    {
        $to = self::$pins['refactorbang'];
        self::assertSame(
            ['- ' . self::update($to, 'feat!'), '- refactor(cards)!: split the card schema', '- fix(cards)!: drop the legacy card status'],
            self::entries(self::$pins['perf'], [[self::update($to, 'feat!'), $to]]),
        );
    }

    public function testABreakingSdkCommitWithACiReleaseOrBuildScopeIsListed(): void
    {
        self::assertSame(['- feat(build)!: x'], self::entries(self::$pins['base'], [['feat(build)!: x', null]]));
    }

    /** @return iterable<string, array{string, string}> */
    public static function jiraKeys(): iterable
    {
        yield 'a trailing (KEY) before the pull request number' => ['feat(cardholder): legal entity per network, id optional (SHIP-7636) (#770)', 'feat(cardholder): legal entity per network, id optional'];
        yield 'a trailing (KEY) after the pull request number' => ['fix: read the expiry (#770) (SHIP-1)', 'fix: read the expiry'];
        yield 'a trailing (KEY, KEY)' => ['fix: read the expiry (SHIP-1, PCI-2)', 'fix: read the expiry'];
        yield 'a trailing [KEY]' => ['feat: read cards by page [SHIP-77]', 'feat: read cards by page'];
        yield 'two trailing [KEY] without a space' => ['feat: read cards by page [SHIP-1][SHIP-2]', 'feat: read cards by page'];
        yield 'a key after the prefix' => ['fix: SHIP-12 read the expiry', 'fix: read the expiry'];
        yield 'two keys after the prefix' => ['fix: SHIP-1 SHIP-2 read the expiry', 'fix: read the expiry'];
        yield 'keys with a comma and a colon after a breaking prefix' => ['feat(cards)!: SHIP-1, CORE-9: split the card schema', 'feat(cards)!: split the card schema'];
        yield 'a lowercase key' => ['fix: ship-7636 read the expiry (ship-7636)', 'fix: read the expiry'];
        yield 'a key as the scope' => ['feat(SHIP-7636): read cards', 'feat: read cards'];
        yield 'two keys as the scope' => ['feat(SHIP-1, PCI-2): read cards', 'feat: read cards'];
        yield 'a key as the scope of a breaking subject' => ['fix(SHIP-1)!: drop the status', 'fix!: drop the status'];
        yield 'a normal scope' => ['feat(cards): read cards', 'feat(cards): read cards'];
        yield 'a scope with a key and a word' => ['feat(cards SHIP-1): read cards', 'feat(cards SHIP-1): read cards'];
        yield 'a key and a dash after the prefix' => ['fix: SHIP-1 - read the expiry', 'fix: read the expiry'];
        yield 'a key and a colon after the prefix' => ['fix: SHIP-1: read', 'fix: read'];
        yield 'a short key word in the text' => ['fix: read co-2 values', 'fix: read co-2 values'];
        yield 'a trailing [KEY, KEY]' => ['fix: read the expiry [SHIP-1, SHIP-2]', 'fix: read the expiry'];
        yield 'a lowercase key-shaped word after the prefix' => ['fix: test-1 flakes', 'fix: flakes'];
        yield 'a lowercase key-shaped word in a trailing bracket' => ['fix: flakes [test-1]', 'fix: flakes'];
        yield 'a lowercase key-shaped word in the text' => ['fix: the test-1 flakes', 'fix: the test-1 flakes'];
        yield 'a key and a colon with no space' => ['fix: SHIP-1:read the expiry', 'fix: read the expiry'];
        yield 'a key and a dash with no space' => ['fix: SHIP-1-read', 'fix: read'];
        yield 'keys separated by a colon after the prefix' => ['fix: SHIP-1: CORE-2 read', 'fix: read'];
        yield 'no key' => ['fix(webhooks): retry on 503 (in 2 steps)', 'fix(webhooks): retry on 503 (in 2 steps)'];
        yield 'a key inside the text' => ['fix: read SHIP-1 cards', 'fix: read SHIP-1 cards'];
        foreach (['AES-256', 'EIP-712', 'HTTP-2', 'UTF-8', 'W10-2', 'SHA-256', 'RFC-3339'] as $text) {
            yield "$text after the prefix" => ["fix: $text: read it", "fix: $text: read it"];
            yield "a trailing ($text)" => ["fix: read it ($text)", "fix: read it ($text)"];
            yield "a trailing [$text]" => ["fix: read it [$text]", "fix: read it [$text]"];
        }
    }

    #[DataProvider('jiraKeys')]
    public function testJiraKeysAreRemovedFromTheSdkSubjects(string $subject, string $line): void
    {
        self::assertSame(["- {$line}"], self::entries(self::$pins['base'], [[$subject, null]]));
    }

    /** @return iterable<string, array{string}> */
    public static function onlyKeys(): iterable
    {
        yield 'one key' => ['fix: SHIP-1'];
        yield 'a key and a pull request number' => ['fix: SHIP-1 (#5)'];
        yield 'a key as the scope and as the description' => ['fix(SHIP-1): SHIP-2'];
        yield 'a key in brackets' => ['feat: [SHIP-1]'];
    }

    #[DataProvider('onlyKeys')]
    public function testASubjectThatIsOnlyKeysIsLeftOut(string $subject): void
    {
        self::assertSame(['- feat: read cards'], self::entries(self::$pins['base'], [['feat: read cards', null], [$subject, null]]));
    }

    public function testACarriedSubjectThatIsOnlyKeysIsLeftOut(): void
    {
        $to = self::$pins['onlykey'];
        self::assertSame(['- feat(cardholder): legal entity per network, id optional'], self::entries(self::$pins['cibang'], [[self::update($to), $to]]));
    }

    #[DataProvider('jiraKeys')]
    public function testCleaningTwiceEqualsCleaningOnce(string $subject, string $line): void
    {
        $once = self::entries(self::$pins['base'], [[$subject, null]]);
        self::assertCount(1, $once);
        self::assertSame($once, self::entries(self::$pins['base'], [[substr($once[0], 2), null]]));
    }

    public function testJiraKeysAreRemovedFromTheCarriedSubjects(): void
    {
        $to = self::$pins['jira'];
        self::assertSame(['- feat(cardholder): legal entity per network, id optional'], self::entries(self::$pins['cibang'], [[self::update($to), $to]]));
    }

    public function testOtherCommitsAreFilteredAsBeforeAndNothingRepeats(): void
    {
        $base = self::$pins['base'];
        $webhooks = self::$pins['webhooks'];
        $lines = self::entries($base, [
            ['feat: read cards by page (#3)', null],
            ['chore: tidy', null],
            ['fix(ci): retry the build', null],
            [self::update($webhooks) . ' (#13)', $webhooks],
            ['fix(webhooks): make type optional in the bulk-feed webhook payload', null],
        ]);
        self::assertSame(['- fix(webhooks): make type optional in the bulk-feed webhook payload', '- feat: read cards by page'], $lines);
    }
}
