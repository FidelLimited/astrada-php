<?php

declare(strict_types=1);

namespace Astrada\Exceptions;

use Psr\Http\Message\ResponseInterface;

/**
 * An error answer from the Astrada API, or no answer at all.
 *
 * getStatus() is the HTTP status (0 when no answer arrived). getTitle(), getDetail(),
 * getErrorCode() and getItems() are read from the error body whatever its shape (the card APIs
 * send `title` and `detail`; the Banking API sends `message` and sometimes `code`), so they are set
 * even when the body has a field or code this SDK does not know. getBody() is the raw text and
 * getHeaders() the response headers.
 *
 * The exception code (getCode()) is the HTTP status as well.
 *
 * Not to be confused with the generated Astrada\ApiException, which the SDK never lets reach your
 * code: a resource method that gets one throws ResponseValidationException instead.
 */
class ApiException extends AstradaException
{
    private ?string $title = null;
    private ?string $detail;
    private ?string $errorCode;
    /** @var list<array<string, mixed>> */
    private array $items = [];
    private mixed $raw = null;

    /**
     * @param array<string, array<string>|string> $headers
     */
    public function __construct(
        private readonly int $status = 0,
        private readonly ?string $reason = null,
        private readonly ?string $body = null,
        private readonly array $headers = [],
        private readonly ?string $correlationId = null,
        ?string $errorCode = null,
        ?string $detail = null,
        ?\Throwable $previous = null,
    ) {
        $this->errorCode = $errorCode;
        $this->detail = $detail;
        if ($body !== null && $body !== '') {
            $parsed = self::decode($body);
            $this->raw = $parsed === self::notJson() ? $body : $parsed;
        }
        $this->readBody();
        parent::__construct($this->summary(), $status, $previous);
    }

    /**
     * The exception for an error answer: the subclass that matches its status (and, for 409 and 422,
     * its idempotency code).
     */
    public static function fromResponse(ResponseInterface $response, ?string $correlationId = null): self
    {
        $status = $response->getStatusCode();
        $body = (string) $response->getBody();
        $headers = $response->getHeaders();
        $reason = $response->getReasonPhrase();
        $code = self::bodyCode($body);
        $class = match (true) {
            $status === 400 => BadRequestException::class,
            $status === 401 => UnauthorizedException::class,
            $status === 403 => ForbiddenException::class,
            $status === 404 => NotFoundException::class,
            $status === 409 && $code === IdempotencyKeyInFlightException::CODE => IdempotencyKeyInFlightException::class,
            $status === 409 => ConflictException::class,
            $status === 422 && $code === IdempotencyKeyReusedException::CODE => IdempotencyKeyReusedException::class,
            $status === 422 => UnprocessableEntityException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 && $status <= 599 => ServerException::class,
            default => self::class,
        };
        return new $class($status, $reason, $body, $headers, $correlationId);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    /** The HTTP reason phrase, or the SDK's own description when no answer arrived. */
    public function getReason(): ?string
    {
        return $this->reason;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getDetail(): ?string
    {
        return $this->detail;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getRaw(): mixed
    {
        return $this->raw;
    }

    /** The raw response text, or null without one. */
    public function getBody(): ?string
    {
        return $this->body;
    }

    /** @return array<string, array<string>|string> */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getCorrelationId(): ?string
    {
        return $this->correlationId;
    }

    public function getRequestId(): ?string
    {
        return self::header($this->headers, 'x-amzn-requestid') ?? self::header($this->headers, 'x-request-id');
    }

    /**
     * The seconds the API asked to wait before trying again (Retry-After on a 429 or 503), or null
     * when it did not say. Retry-After can be seconds or an HTTP date.
     */
    public function getRetryAfterSeconds(): ?float
    {
        $value = self::header($this->headers, 'retry-after');
        if ($value === null) {
            return null;
        }
        $seconds = \Astrada\Internal\Numbers::parseFloat($value);
        if ($seconds !== null) {
            return max(0.0, $seconds);
        }
        $when = \Astrada\Internal\Numbers::parseHttpDate($value);
        if ($when === null) {
            return null;
        }
        return max(0.0, $when - microtime(true));
    }

    /** @param array<string, array<string>|string> $headers */
    public static function header(array $headers, string $name): ?string
    {
        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === $name) {
                if (is_array($value)) {
                    return $value === [] ? null : (string) reset($value);
                }
                return $value;
            }
        }
        return null;
    }

    protected function readBody(): void
    {
        if ($this->body === null || $this->body === '') {
            return;
        }
        $parsed = self::decode($this->body);
        if (!is_array($parsed) || array_is_list($parsed) && $parsed !== []) {
            return;
        }
        if (isset($parsed['title']) && is_string($parsed['title'])) {
            $this->title = $parsed['title'];
        } elseif (isset($parsed['error']) && is_string($parsed['error']) && array_key_exists('statusCode', $parsed)) {
            // The Banking API's NestJS answers ({statusCode, message, error}) name the HTTP status in
            // "error" ("Bad Request"): a title, never a code to branch on.
            $this->title = $parsed['error'];
        }
        foreach (['detail', 'message', 'error_description'] as $key) {
            if ($this->detail === null && isset($parsed[$key]) && is_string($parsed[$key])) {
                $this->detail = $parsed[$key];
            }
        }
        // An OAuth error body ({error, error_description}) sends its code in "error"; only the
        // Banking API's NestJS body (with statusCode) uses "error" for the status name.
        $keys = array_key_exists('statusCode', $parsed) ? ['code', 'errorCode'] : ['code', 'errorCode', 'error'];
        foreach ($keys as $key) {
            if ($this->errorCode === null && isset($parsed[$key]) && is_string($parsed[$key])) {
                $this->errorCode = $parsed[$key];
            }
        }
        if (isset($parsed['errors']) && is_array($parsed['errors']) && array_is_list($parsed['errors'])) {
            $this->items = array_values(array_filter(
                $parsed['errors'],
                static fn ($e): bool => is_array($e) && ($e === [] || !array_is_list($e)),
            ));
        }
    }

    /** One line a developer can act on, then the details. */
    protected function summary(): string
    {
        $summary = '(' . $this->status . ')';
        $title = $this->title ?? $this->reason;
        if ($title !== null && $title !== '') {
            $summary .= ' ' . $title;
        }
        if ($this->detail !== null && $this->detail !== '') {
            $summary .= ': ' . $this->detail;
        }
        if ($this->errorCode !== null && $this->errorCode !== '') {
            $summary .= ' [' . $this->errorCode . ']';
        }
        foreach ($this->items as $item) {
            $parts = [];
            foreach (['title', 'detail'] as $key) {
                if (array_key_exists($key, $item)) {
                    $parts[] = is_scalar($item[$key]) ? (string) $item[$key] : json_encode($item[$key]);
                }
            }
            $summary .= "\n  - " . implode('; ', $parts);
        }
        return $summary . $this->idsLine();
    }

    /** "\nRequest id: <request_id> (correlation id <correlation_id>)", or "" with neither. */
    protected function idsLine(): string
    {
        $requestId = $this->getRequestId();
        if ($requestId === null && $this->correlationId === null) {
            return '';
        }
        $line = "\nRequest id: " . ($requestId ?? 'none');
        if ($this->correlationId !== null) {
            $line .= ' (correlation id ' . $this->correlationId . ')';
        }
        return $line;
    }

    private static function bodyCode(string $body): ?string
    {
        $parsed = self::decode($body);
        if (!is_array($parsed)) {
            return null;
        }
        foreach (['code', 'errorCode'] as $key) {
            if (isset($parsed[$key]) && is_string($parsed[$key])) {
                return $parsed[$key];
            }
        }
        return null;
    }

    private static function notJson(): object
    {
        static $marker = null;
        return $marker ??= new \stdClass();
    }

    private static function decode(string $body): mixed
    {
        try {
            return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return self::notJson();
        }
    }
}
