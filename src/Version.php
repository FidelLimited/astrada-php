<?php

declare(strict_types=1);

namespace Astrada;

/**
 * The SDK version, sent in the User-Agent header (astrada-php/<version>). This is the only place the
 * version is written: scripts/public-export.sh sets it for each release.
 */
final class Version
{
    public const VERSION = '0.1.2';
}
