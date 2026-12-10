<?php

declare(strict_types=1);

namespace Fixture\PublicApi\Model;

/** Used only as the value type of a map on an input model (WidgetBody::tags). */
final class Tag extends FixtureModel
{
    public static function openAPITypes(): array
    {
        return ['label' => 'string'];
    }

    public static function setters(): array
    {
        return ['label' => 'setLabel'];
    }

    public function setLabel(string $label): self
    {
        return $this;
    }
}
