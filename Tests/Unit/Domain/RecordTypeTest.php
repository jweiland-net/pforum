<?php

declare(strict_types=1);

/*
 * This file is part of the package jweiland/pforum.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

namespace JWeiland\Pforum\Tests\Unit\Domain;

use JWeiland\Pforum\Domain\RecordType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

/**
 * Test case.
 */
class RecordTypeTest extends UnitTestCase
{
    /**
     * @return array<string, array{RecordType, string, string, string, string, string}>
     */
    public static function gettersDataProvider(): array
    {
        return [
            'topic' => [
                RecordType::Topic,
                'tx_pforum_domain_model_topic',
                'topic',
                'Topic',
                'Topic',
                'TopicActivation',
            ],
            'post' => [
                RecordType::Post,
                'tx_pforum_domain_model_post',
                'post',
                'Post',
                'Post',
                'PostActivation',
            ],
        ];
    }

    #[Test]
    #[DataProvider('gettersDataProvider')]
    public function gettersReturnValuesOfRecordType(
        RecordType $recordType,
        string $table,
        string $argumentName,
        string $controllerName,
        string $accessTokenType,
        string $activationTokenType,
    ): void {
        self::assertSame($table, $recordType->getTable());
        self::assertSame($argumentName, $recordType->getArgumentName());
        self::assertSame($controllerName, $recordType->getControllerName());
        self::assertSame($accessTokenType, $recordType->getAccessTokenType());
        self::assertSame($activationTokenType, $recordType->getActivationTokenType());
    }
}
