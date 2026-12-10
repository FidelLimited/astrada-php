<?php

declare(strict_types=1);

namespace Fixture\PublicApi\Model;

/** An optional request body (WidgetsApi::updateWidget takes ?WidgetPatch), not named *Params. */
final class WidgetPatch extends FixtureModel
{
    public static function openAPITypes(): array
    {
        return ['colour' => 'string'];
    }

    public static function setters(): array
    {
        return ['colour' => 'setColour'];
    }

    public function setColour(string $colour): self
    {
        return $this;
    }
}
