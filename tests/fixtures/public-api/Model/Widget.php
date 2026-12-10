<?php

declare(strict_types=1);

namespace Fixture\PublicApi\Model;

final class Widget extends FixtureModel
{
    public static function openAPITypes(): array
    {
        return ['id' => 'string', 'parts' => '\\Fixture\\PublicApi\\Model\\Gear[]'];
    }

    public static function setters(): array
    {
        return ['id' => 'setId', 'parts' => 'setParts'];
    }

    public function setId(string $id): self
    {
        return $this;
    }

    /** @param list<Gear> $parts */
    public function setParts(array $parts): self
    {
        return $this;
    }
}
