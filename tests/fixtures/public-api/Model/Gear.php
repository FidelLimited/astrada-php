<?php

declare(strict_types=1);

namespace Fixture\PublicApi\Model;

final class Gear extends FixtureModel
{
    public static function openAPITypes(): array
    {
        return ['teeth' => 'int'];
    }

    public static function setters(): array
    {
        return ['teeth' => 'setTeeth'];
    }

    public function setTeeth(int $teeth): self
    {
        return $this;
    }
}
