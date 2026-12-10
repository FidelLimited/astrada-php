<?php

declare(strict_types=1);

namespace Fixture\PublicApi\Model;

/** What scripts/public-api.php needs of a generated model: static openAPITypes() and setters(). */
abstract class FixtureModel
{
    /** @return array<string, string> */
    abstract public static function openAPITypes(): array;

    /** @return array<string, string> */
    abstract public static function setters(): array;
}
