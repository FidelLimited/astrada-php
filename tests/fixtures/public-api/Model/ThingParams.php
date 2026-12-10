<?php

declare(strict_types=1);

namespace Fixture\PublicApi\Model;

final class ThingParams extends FixtureModel
{
    public static function openAPITypes(): array
    {
        return ['x' => 'string', 'y' => 'string'];
    }

    public static function setters(): array
    {
        return ['x' => 'setX'];
    }

    public function setX(string $x): self
    {
        return $this;
    }
}
