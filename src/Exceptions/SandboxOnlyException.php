<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

/**
 * A sandbox-only call ($client->sandbox) on a client that is not set up for the sandbox. Thrown
 * before any request is sent, the sign-in included.
 */
class SandboxOnlyException extends AstradaException
{
}
