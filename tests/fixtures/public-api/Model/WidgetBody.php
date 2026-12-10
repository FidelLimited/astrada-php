<?php

declare(strict_types=1);

namespace Fixture\PublicApi\Model;

final class WidgetBody extends FixtureModel
{
    public static function openAPITypes(): array
    {
        return ['name' => 'string', 'note' => 'string', 'part' => '\\Fixture\\PublicApi\\Model\\Part', 'loose' => 'string', 'tags' => 'array<string,\\Fixture\\PublicApi\\Model\\Tag>'];
    }

    public static function setters(): array
    {
        return ['name' => 'setName', 'note' => 'setNote', 'part' => 'setPart', 'loose' => 'setLoose', 'tags' => 'setTags'];
    }

    public function setName(string $name): self
    {
        return $this;
    }

    public function setNote(?string $note): self
    {
        return $this;
    }

    public function setPart(Part $part): self
    {
        return $this;
    }

    public function setLoose(string|null $loose): self
    {
        return $this;
    }

    /** @param array<string, Tag> $tags */
    public function setTags(array $tags): self
    {
        return $this;
    }
}
