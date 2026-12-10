<?php

declare(strict_types=1);

namespace Fixture\PublicApi\Model;

final class Part extends FixtureModel
{
    public static function openAPITypes(): array
    {
        return ['size' => 'int'];
    }

    public static function setters(): array
    {
        return ['size' => 'setSize'];
    }

    public function setSize(int $size): self
    {
        return $this;
    }
}
