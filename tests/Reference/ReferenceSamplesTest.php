<?php

declare(strict_types=1);

namespace Astrada\Tests\Reference;

use Astrada\Tests\Support\ReferenceStandIn;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every reference sample (examples/reference/<operationId>.php) runs, whole, against a stand-in API
 * (tests/Support/ReferenceStandIn.php): it sends exactly one call, to its operation's method and
 * path with the query shown and the body fields it sets, and prints the line below from the answer. ReferenceCoverageTest checks
 * that every operation the client exposes has its sample.
 */
final class ReferenceSamplesTest extends TestCase
{
    public const EXAMPLES = __DIR__ . '/../../examples/reference';
    /** The line every sample has outside its region; the test autoloader already ran. */
    public const AUTOLOAD_LINE = "require_once __DIR__ . '/../../vendor/autoload.php';\n";
    public const CLIENT_LINE = "\$client = new \\Astrada\\Client(environment: 'sandbox'); // reads the three ASTRADA_ variables\n";

    private const SUB = '11111111-1111-4111-8111-111111111111';
    private const CARD = '22222222-2222-4222-8222-222222222222';
    private const CSUB = '33333333-3333-4333-8333-333333333333';
    private const TXN = '88888888-8888-4888-8888-888888888888';
    private const TMSG = '99999999-9999-4999-8999-999999999999';
    private const WEBHOOK = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    private const LINK = '55555555-5555-4555-8555-555555555555';
    private const FEED = '66666666-6666-4666-8666-666666666666';
    private const NBE = '77777777-7777-4777-8777-777777777777';
    private const VERIF = '44444444-4444-4444-8444-444444444444';
    private const BANKACCT = 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb';
    private const BANKTXN = 'dddddddd-dddd-4ddd-8ddd-dddddddddddd';
    private const MATCH = 'eeeeeeee-eeee-4eee-8eee-eeeeeeeeeeee';
    private const BANKSUB = 'cccccccc-cccc-4ccc-8ccc-cccccccccccc';
    private const BANKLINK = 'lumen-freight-bank-link-0001';

    /**
     * operationId => [method, path, query, answer status, answer body, printed output].
     *
     * @return array<string, array{0: string, 1: string, 2: string, 3: int, 4: mixed, 5: string}>
     */
    public static function cases(): array
    {
        $sub = self::SUB;
        $subaccount = ['id' => $sub, 'accountId' => $sub, 'name' => 'Northwind Travel', '_links' => ['self' => ['href' => '/subaccounts/' . $sub]]];
        $card = ['id' => self::CARD, 'subaccountId' => $sub, 'network' => 'visa', 'last4digits' => '4242', 'expiryMonth' => 12, 'expiryYear' => 2030, 'country' => 'USA'];
        $cardholder = ['firstName' => 'Jordan', 'lastName' => 'Reyes', 'email' => 'jordan.reyes@lumenfreight.example', 'corporate' => new \stdClass()];
        $subscription = ['id' => self::CSUB, 'subaccountId' => $sub, 'cardId' => self::CARD, 'state' => 'active', 'enrollmentType' => 'cardholder-single'];
        $verification = ['id' => self::VERIF, 'subaccountId' => $sub, 'cardId' => self::CARD, 'type' => '3DS', 'state' => 'completed'];
        $link = ['id' => self::LINK, 'kind' => 'cardholder', 'subaccountId' => $sub, 'state' => 'active', 'uses' => 0, 'maxUses' => 1,
            'url' => 'https://enroll.sandbox.astrada.co/l/sample'];
        $feed = ['id' => self::FEED, 'subaccountId' => $sub, 'network' => 'MASTERCARD', 'networkReference' => 'G1234567', 'state' => 'submitted',
            'type' => 'SMARTDATA', 'panFormat' => 'encrypted'];
        $nbe = ['id' => self::NBE, 'subaccountId' => $sub, 'network' => 'MASTERCARD', 'bin' => '55555555', 'state' => 'requested'];
        $transaction = ['id' => self::TXN, 'subaccountId' => $sub, 'cardId' => self::CARD, 'descriptor' => 'LUMEN FREIGHT FUEL', 'status' => 'settled',
            'cardholderBillingSettledAmount' => 45.0, 'cardholderBillingCurrency' => 'USD', 'network' => 'VISA'];
        $webhook = ['id' => self::WEBHOOK, 'url' => 'https://lumenfreight.example/astrada/webhooks', 'subaccountId' => $sub,
            'eventTypes' => ['transaction.created', 'transaction.updated', 'cardsubscription.updated'], 'enabled' => true];
        $bankAccount = ['id' => self::BANKACCT, 'subaccountId' => $sub, 'institutionName' => 'Sample Bank', 'name' => 'Operating account',
            'mask' => '0000', 'state' => 'active', 'cardIds' => [self::CARD]];
        $bankLink = ['id' => self::BANKLINK, 'subaccountId' => $sub, 'state' => 'completed', 'hostedLink' => 'https://link.sandbox.astrada.co/b/sample'];
        $bankSubscription = ['id' => self::BANKSUB, 'subaccountId' => $sub, 'connectionId' => 'conn_sample_0001',
            'institutionName' => 'Sample Bank', 'state' => 'active'];
        $bankTransaction = ['id' => self::BANKTXN, 'subaccountId' => $sub, 'bankAccountId' => self::BANKACCT, 'date' => '2026-10-15',
            'amount' => 45.0, 'currency' => 'USD', 'merchantName' => 'Lumen Freight Fuel'];
        $match = ['id' => self::MATCH, 'subaccountId' => $sub, 'cardTransactionId' => self::TXN, 'bankTransactionId' => self::BANKTXN,
            'confidence' => 'HIGH', 'score' => 0.97];
        $deleted = 'Deleted: 204';
        $accepted = 'Accepted: 202';

        return [
            // Card APIs
            'lookupBin' => ['GET', '/bin-lookup', 'bin=424242', 200, ['bin' => '424242', 'network' => 'VISA', 'fundingType' => 'CREDIT',
                'issuerName' => 'Sample Issuer'], 'VISA Sample Issuer'],
            'getCard' => ['GET', '/cards/' . self::CARD, '', 200, $card, 'visa ending 4242'],
            'getCardholder' => ['GET', '/cards/' . self::CARD . '/cardholder', '', 200, $cardholder, 'Jordan Reyes'],
            'listCards' => ['GET', '/cards', 'subaccountId=' . $sub . '&limit=10', 200, self::page('cards', [$card]),
                self::CARD . ' ending 4242'],
            'updateCardholder' => ['PATCH', '/cards/' . self::CARD . '/cardholder', '', 200, $cardholder, 'jordan.reyes@lumenfreight.example'],
            'getCardSubscription' => ['GET', '/card-subscriptions/' . self::CSUB, '', 200, $subscription, 'active'],
            'listCardSubscriptions' => ['GET', '/card-subscriptions', 'subaccountId=' . $sub . '&state=active&limit=10', 200,
                self::page('cardSubscriptions', [$subscription]), self::CARD . ' active'],
            'updateCardSubscription' => ['PATCH', '/card-subscriptions/' . self::CSUB, '', 200,
                array_replace($subscription, ['state' => 'deactivating']), 'deactivating'],
            'getCardVerification' => ['GET', '/card-verifications/3ds/' . self::VERIF, '', 200, $verification, 'completed'],
            'listCardVerifications' => ['GET', '/card-verifications/3ds', 'cardId=' . self::CARD, 200,
                self::page('cardVerifications', [$verification]), self::VERIF . ' completed'],
            'unlockCardVerificationAttempts' => ['POST', '/card-verifications/unlock', '', 200, ['unlocked' => true, 'cleared' => true],
                'unlocked: true'],
            'createEnrollmentLink' => ['POST', '/enrollment-links', '', 201, $link, 'Send this link: https://enroll.sandbox.astrada.co/l/sample'],
            'createTeamLink' => ['POST', '/subaccounts/' . $sub . '/team-link', '', 201, ['id' => self::LINK,
                'url' => 'https://enroll.sandbox.astrada.co/t/sample', 'maxUses' => 100], 'Share with your team: https://enroll.sandbox.astrada.co/t/sample'],
            'getEnrollmentLink' => ['GET', '/enrollment-links/' . self::LINK, '', 200, $link + ['sessions' => []], 'active, used 0 of 1'],
            'listEnrollmentLinks' => ['GET', '/enrollment-links', 'subaccountId=' . $sub . '&state=active&limit=10', 200,
                self::page('enrollmentLinks', [$link]), self::LINK . ' cardholder active'],
            'revokeEnrollmentLink' => ['POST', '/enrollment-links/' . self::LINK . '/revoke', '', 200,
                array_replace($link, ['state' => 'revoked']), 'revoked'],
            'getEnrollmentMethods' => ['POST', '/enrollment-methods', '', 200, ['availableEnrollmentMethods' => ['single', 'bank']], 'single, bank'],
            'createNetworkBulkConfirmation' => ['POST', '/network-bulk-confirmations', '', 201, ['id' => self::NBE,
                'requestId' => 'ffffffff-ffff-4fff-8fff-ffffffffffff', 'subaccountId' => $sub, 'network' => 'MASTERCARD', 'state' => 'requested'],
                self::NBE . ' requested'],
            'createNetworkBulkEnrollment' => ['POST', '/network-bulk-enrollments', '', 201, $nbe, self::NBE . ' requested'],
            'getNetworkBulkEnrollment' => ['GET', '/network-bulk-enrollments/' . self::NBE, '', 200, $nbe, 'requested'],
            'getOpenNetworkBulkEnrollment' => ['GET', '/network-bulk-enrollments/open', 'subaccountId=' . $sub . '&network=MASTERCARD&bin=55555555',
                200, ['open' => true, 'enrollmentId' => self::NBE, 'state' => 'requested'], 'open: ' . self::NBE],
            'createNetworkBulkFeed' => ['POST', '/network-bulk-feeds', '', 201, $feed, self::FEED . ' submitted'],
            'getNetworkBulkFeed' => ['GET', '/network-bulk-feeds/' . self::FEED, '', 200, $feed, 'G1234567 submitted'],
            'listNetworkBulkFeeds' => ['GET', '/network-bulk-feeds', 'subaccountId=' . $sub . '&limit=10', 200,
                self::page('networkBulkFeeds', [$feed]), 'G1234567 submitted'],
            'updateNetworkBulkFeed' => ['PATCH', '/network-bulk-feeds/' . self::FEED, '', 200, $feed + ['expectedCardCount' => 5000], '5000'],
            'createSubaccount' => ['POST', '/subaccounts', '', 201, $subaccount, $sub],
            'getSubaccount' => ['GET', '/subaccounts/' . $sub, '', 200, $subaccount, 'Northwind Travel'],
            'listSubaccounts' => ['GET', '/subaccounts', 'limit=10', 200, self::page('subaccounts', [$subaccount]), $sub . ' Northwind Travel'],
            'updateSubaccount' => ['PATCH', '/subaccounts/' . $sub, '', 200, array_replace($subaccount, ['name' => 'Northwind Travel EMEA']),
                'Northwind Travel EMEA'],
            'getRawTransactionMessage' => ['GET', '/transaction-messages/' . self::TMSG . '/raw', '', 200, ['raw' => ['messageType' => '0100'],
                '_links' => ['self' => ['href' => '/transaction-messages/' . self::TMSG . '/raw']]], '{"messageType":"0100"}'],
            'getTransactionMessage' => ['GET', '/transaction-messages/' . self::TMSG, '', 200, ['id' => self::TMSG, 'cardId' => self::CARD,
                'cardholderBillingAmount' => 45.0, 'cardholderBillingCurrency' => 'USD'], '45 USD'],
            'getTransaction' => ['GET', '/transactions/' . self::TXN, '', 200, $transaction, 'LUMEN FREIGHT FUEL settled'],
            'listTransactions' => ['GET', '/transactions', 'subaccountId=' . $sub . '&limit=10', 200, self::page('transactions', [$transaction]),
                'LUMEN FREIGHT FUEL 45'],
            'createWebhook' => ['POST', '/webhooks', '', 201, $webhook + ['secret' => 'stand-in'], self::WEBHOOK],
            'deleteWebhook' => ['DELETE', '/webhooks/' . self::WEBHOOK, '', 204, null, $deleted],
            'getWebhook' => ['GET', '/webhooks/' . self::WEBHOOK, '', 200, $webhook, 'https://lumenfreight.example/astrada/webhooks'],
            'listWebhooks' => ['GET', '/webhooks', 'subaccountId=' . $sub . '&limit=10', 200, self::page('items', [$webhook]),
                self::WEBHOOK . ' https://lumenfreight.example/astrada/webhooks'],
            'updateWebhook' => ['PATCH', '/webhooks/' . self::WEBHOOK, '', 200, $webhook,
                'transaction.created, transaction.updated, cardsubscription.updated'],
            // Sandbox
            'deleteCardSubscription' => ['DELETE', '/card-subscriptions/' . self::CSUB, '', 204, null, $deleted],
            'deleteNetworkBulkFeed' => ['DELETE', '/network-bulk-feeds/' . self::FEED, '', 204, null, $deleted],
            'deleteSubaccount' => ['DELETE', '/subaccounts/' . $sub, '', 204, null, $deleted],
            'simulateBulkFeedFileGl' => ['POST', '/simulate/ingestion/amex-gl', '', 202, null, $accepted],
            'simulateBulkFeedFileSmartdata' => ['POST', '/simulate/ingestion/smartdata', '', 202, null, $accepted],
            'simulateBulkFeedFileVbds' => ['POST', '/simulate/ingestion/vbds', '', 202, null, $accepted],
            'simulateBulkFeedFileVcf' => ['POST', '/simulate/ingestion/vcf', '', 202, null, $accepted],
            'simulateTransaction' => ['POST', '/simulate/transactions', '', 202, ['messageId' => self::TMSG], self::TMSG],
            'simulateTransactionMessage' => ['POST', '/simulate/transactions/' . self::TXN, '', 202, ['messageId' => self::TMSG], self::TMSG],
            'simulateTransactionScenario' => ['POST', '/simulate/transaction/scenario', '', 202, ['transactions' => [
                ['transactionId' => self::TXN, 'messageIds' => [self::TMSG]]]], '1 transactions'],
            // Banking API
            'backfillBankAccount' => ['POST', '/bank-accounts/' . self::BANKACCT . '/backfill', '', 201, ['id' => self::BANKACCT,
                'transactionsProcessed' => 30, 'matchesFound' => 12], '12 matches'],
            'deleteBankAccount' => ['DELETE', '/bank-accounts/' . self::BANKACCT, '', 204, null, $deleted],
            'getBankAccount' => ['GET', '/bank-accounts/' . self::BANKACCT, '', 200, $bankAccount, 'Sample Bank Operating account 0000'],
            'linkEnrolledCards' => ['POST', '/bank-accounts/link-enrolled-cards', '', 201, ['linked' => [self::BANKACCT => [self::CARD]]],
                '{"' . self::BANKACCT . '":["' . self::CARD . '"]}'],
            'listBankAccounts' => ['GET', '/bank-accounts', 'subaccountId=' . $sub . '&limit=10', 200, self::bankPage([$bankAccount]),
                self::BANKACCT . ' Operating account active'],
            'refreshBankAccount' => ['POST', '/bank-accounts/' . self::BANKACCT . '/refresh', '', 201, ['id' => self::BANKACCT,
                'hostedLink' => 'https://link.sandbox.astrada.co/b/sample', 'expiresAt' => '2026-12-07T10:00:00+00:00'],
                'Ask the account holder to sign in again: https://link.sandbox.astrada.co/b/sample'],
            'refreshBankAccountTransactions' => ['POST', '/bank-accounts/' . self::BANKACCT . '/transactions/refresh', '', 202,
                ['id' => self::BANKACCT, 'requestedAt' => '2026-12-06T10:00:00+00:00', 'durationMs' => 120], 'Requested at 2026-12-06T10:00:00+00:00'],
            'runBankAccountMaintenance' => ['POST', '/bank-accounts/maintenance', '', 201, ['linked' => [self::BANKACCT => [self::CARD]]],
                '{"' . self::BANKACCT . '":["' . self::CARD . '"]}'],
            'updateBankAccount' => ['PATCH', '/bank-accounts/' . self::BANKACCT, '', 200, ['id' => self::BANKACCT, 'cardIds' => [self::CARD],
                'state' => 'active', 'updatedAt' => '2026-12-06T10:00:00+00:00'], self::CARD],
            'createBankLink' => ['POST', '/bank-links', '', 201, array_replace($bankLink, ['state' => 'pending']),
                'Open this link to connect the bank: https://link.sandbox.astrada.co/b/sample'],
            'deleteBankLink' => ['DELETE', '/bank-links/' . self::BANKLINK, '', 204, null, $deleted],
            'getBankLink' => ['GET', '/bank-links/' . self::BANKLINK, '', 200, $bankLink, 'completed'],
            'listBankLinks' => ['GET', '/bank-links', 'subaccountId=' . $sub . '&limit=10', 200, self::bankPage([$bankLink]),
                self::BANKLINK . ' completed'],
            'syncBankLink' => ['POST', '/bank-links/' . self::BANKLINK . '/sync', '', 200, ['message' => 'Sync started'], 'Sync started'],
            'updateBankLink' => ['PATCH', '/bank-links/' . self::BANKLINK, '', 200, $bankLink, 'completed'],
            'getBankSubscription' => ['GET', '/bank-subscriptions/' . self::BANKSUB, '', 200, $bankSubscription, 'Sample Bank active'],
            'getBankSubscriptionByConnection' => ['GET', '/bank-subscriptions/by-connection/conn_sample_0001', '', 200,
                $bankSubscription, self::BANKSUB . ' active'],
            'listBankSubscriptions' => ['GET', '/bank-subscriptions', 'subaccountId=' . $sub . '&limit=10', 200, self::bankPage([$bankSubscription]),
                'Sample Bank active'],
            'getBankTransaction' => ['GET', '/bank-transactions/' . $sub . '/' . self::BANKTXN, '', 200, $bankTransaction, 'Lumen Freight Fuel 45 USD'],
            'listBankTransactions' => ['GET', '/bank-transactions/' . $sub, 'bankAccountId=' . self::BANKACCT . '&limit=10', 200,
                self::bankPage([$bankTransaction]), '2026-10-15 Lumen Freight Fuel 45'],
            'triggerBankTransactionWebhooks' => ['POST', '/bank-transactions/' . $sub . '/webhooks', '', 200, ['message' => 'done', 'emitted' => 1,
                'resent' => 0, 'matched' => 0, 'skipped' => 0, 'failed' => []], '1 webhooks sent'],
            'getTransactionMatch' => ['GET', '/transaction-matches/' . $sub . '/' . self::MATCH, '', 200, $match, 'HIGH 0.97'],
            'listTransactionMatches' => ['GET', '/transaction-matches/' . $sub, 'minConfidence=HIGH&limit=10', 200, self::bankPage([$match]),
                self::TXN . ' ' . self::BANKTXN . ' HIGH'],
        ];
    }

    /**
     * operationId => the request body fields the sample sets, for each operation that sends a body.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function bodies(): array
    {
        $sub = self::SUB;
        $company = ['legalName' => 'Lumen Freight, Inc.'];
        $cardAdmin = ['name' => 'Jordan Reyes', 'email' => 'jordan.reyes@lumenfreight.example'];
        $feedFile = static fn (string $reference): array => ['networkReference' => $reference, 'cardCount' => 5];

        return [
            // Card APIs
            'updateCardholder' => ['subaccountId' => $sub, 'firstName' => 'Jordan', 'lastName' => 'Reyes',
                'email' => 'jordan.reyes@lumenfreight.example'],
            'updateCardSubscription' => ['state' => 'deactivated', 'deactivationReason' => 'cardholder_offboarded'],
            'unlockCardVerificationAttempts' => ['cardId' => self::CARD],
            'createEnrollmentLink' => ['subaccountId' => $sub, 'kind' => 'cardholder', 'customerReferenceId' => '12121212-1212-4212-8212-121212121212',
                'organizationName' => 'Lumen Freight', 'platformName' => 'Northwind Travel'],
            'getEnrollmentMethods' => ['bin' => '42424242', 'subaccountId' => $sub],
            'createNetworkBulkConfirmation' => ['requestId' => 'ffffffff-ffff-4fff-8fff-ffffffffffff', 'subaccountId' => $sub,
                'network' => 'MASTERCARD', 'bin' => '55555555', 'grade' => 'high', 'company' => $company, 'cardAdmin' => $cardAdmin],
            'createNetworkBulkEnrollment' => ['subaccountId' => $sub, 'network' => 'MASTERCARD', 'bin' => '55555555',
                'company' => $company, 'cardAdmin' => $cardAdmin, 'outreach' => 'astrada',
                'consent' => ['accepted' => true, 'version' => 'kickoff-consent-v2']],
            'createNetworkBulkFeed' => ['network' => 'MASTERCARD', 'networkReference' => 'G1234567', 'subaccountId' => $sub],
            'updateNetworkBulkFeed' => ['expectedCardCount' => 5000],
            'createSubaccount' => ['name' => 'Northwind Travel',
                'configurations' => ['VISA' => ['countries' => ['USA', 'CAN']], 'MASTERCARD' => ['countries' => ['USA']]]],
            'updateSubaccount' => ['name' => 'Northwind Travel EMEA'],
            'createWebhook' => ['url' => 'https://lumenfreight.example/astrada/webhooks', 'description' => 'Card transactions for Lumen Freight',
                'eventTypes' => ['transaction.created', 'transaction.updated'], 'subaccountId' => $sub],
            'updateWebhook' => ['eventTypes' => ['transaction.created', 'transaction.updated', 'cardsubscription.updated']],
            // Sandbox
            'simulateBulkFeedFileGl' => $feedFile('R123456'),
            'simulateBulkFeedFileSmartdata' => $feedFile('G1234567'),
            'simulateBulkFeedFileVbds' => $feedFile('1_12345_67890_54321'),
            'simulateBulkFeedFileVcf' => $feedFile('1_123_45_6789'),
            'simulateTransaction' => ['cardId' => self::CARD, 'type' => 'authorization', 'amount' => 4500, 'currency' => 'USD',
                'merchant' => ['name' => 'LUMEN FREIGHT FUEL', 'mcc' => '5542']],
            'simulateTransactionMessage' => ['type' => 'settlement'],
            'simulateTransactionScenario' => ['scenario' => 'simple_purchase', 'cardId' => self::CARD, 'subaccountId' => $sub,
                'amount' => 1500, 'currency' => 'USD'],
            // Banking API
            'backfillBankAccount' => ['startDate' => '2026-09-01', 'endDate' => '2026-11-30'],
            'linkEnrolledCards' => ['subaccountId' => $sub],
            'runBankAccountMaintenance' => ['subaccountId' => $sub],
            'updateBankAccount' => ['cardIds' => [self::CARD]],
            'createBankLink' => ['id' => self::BANKLINK, 'subaccountId' => $sub],
            'syncBankLink' => ['webhooks' => ['banktransaction.created']],
            'updateBankLink' => ['state' => 'completed'],
            'triggerBankTransactionWebhooks' => ['ids' => [self::BANKTXN], 'webhooks' => ['banktransaction.created']],
        ];
    }

    /** @return iterable<string, array{0: string}> */
    public static function files(): iterable
    {
        foreach (array_keys(self::cases()) as $operation) {
            yield $operation => [$operation];
        }
    }

    #[DataProvider('files')]
    public function testTheSampleRunsAgainstTheStandIn(string $operation): void
    {
        [$method, $path, $query, $status, $body, $expected] = self::cases()[$operation];
        $file = self::EXAMPLES . '/' . $operation . '.php';
        self::assertFileExists($file);
        $code = (string) file_get_contents($file);
        self::assertSame(1, substr_count($code, self::AUTOLOAD_LINE), $operation . ': the autoload line');
        self::assertSame(1, substr_count($code, self::CLIENT_LINE), $operation . ': the client set-up');
        $code = str_replace(self::AUTOLOAD_LINE, '', $code);
        $code = str_replace('new \\Astrada\\Client(', '\\' . ReferenceStandIn::class . '::client(', $code);

        $variables = ['ASTRADA_ACCOUNT_ID' => '11111111-2222-4333-8444-555555555555', 'ASTRADA_CLIENT_ID' => 'reference-client',
            'ASTRADA_CLIENT_SECRET' => 'reference-secret'];
        foreach ($variables as $name => $value) {
            putenv("$name=$value");
        }
        // A folder of its own holds the one file, and both go after the run.
        $folder = sys_get_temp_dir() . '/reference-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($folder, 0700), $operation . ': the temporary folder');
        $run = $folder . '/' . $operation . '.php';
        file_put_contents($run, $code);
        ReferenceStandIn::reset($status, $body);
        ob_start();
        try {
            (static function (string $run): void {
                require $run;
            })($run);
        } finally {
            $output = (string) ob_get_clean();
            unlink($run);
            rmdir($folder);
            foreach (array_keys($variables) as $name) {
                putenv($name);
            }
        }

        // The three variables signed in, and the one call went where the reference says.
        self::assertSame(['reference-client'], ReferenceStandIn::$logins, $operation);
        self::assertCount(1, ReferenceStandIn::$requests, $operation . ': one API call');
        $request = ReferenceStandIn::$requests[0];
        self::assertSame([$method, $path, $query],
            [$request->getMethod(), $request->getUri()->getPath(), rawurldecode($request->getUri()->getQuery())], $operation);

        // The body: every field the sample sets arrives, under its own name, with the value the sample
        // gives it (the SDK may add a model's defaults). An operation without a body sends none.
        $sent = (string) $request->getBody();
        $fields = self::bodies()[$operation] ?? null;
        if ($fields === null) {
            self::assertSame('', $sent, $operation . ': no request body');
        } else {
            self::assertSame('application/json', $request->getHeaderLine('Content-Type'), $operation . ': a JSON body');
            $decoded = json_decode($sent, true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($decoded, $operation . ': the body is a JSON object');
            self::assertSame(self::sorted($fields), self::sorted(array_intersect_key($decoded, $fields)), $operation . ': the request body');
        }
        self::assertSame($expected . "\n", $output, $operation . ': the printed line');
    }

    /** $value with the keys of every JSON object in it sorted, so field order does not count. */
    private static function sorted(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }
        $value = array_map([self::class, 'sorted'], $value);
        if (!array_is_list($value)) {
            ksort($value);
        }
        return $value;
    }

    /**
     * A list page as the card APIs send it.
     *
     * @param list<mixed> $items
     * @return array<string, mixed>
     */
    private static function page(string $key, array $items): array
    {
        return ['_embedded' => [$key => $items], '_links' => ['self' => ['href' => '/' . $key]], 'totalItems' => count($items)];
    }

    /**
     * A list page as the Banking API sends it.
     *
     * @param list<mixed> $items
     * @return array<string, mixed>
     */
    private static function bankPage(array $items): array
    {
        return ['items' => $items, 'pagination' => ['hasMore' => false]];
    }
}
