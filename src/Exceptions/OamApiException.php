<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

/** The API refused a request, or answered something unreadable. */
final class OamApiException extends RuntimeException implements OamException
{
    /**
     * Stable code such as `INVALID_API_KEY`; `HTTP_<status>` when the answer has none.
     *
     * @var string
     */
    public $code;

    public function __construct(
        string $code,
        string $message,
        public readonly int $status,
        /** Parameter at fault, when there is one. */
        public readonly ?string $field = null,
        /** Quote it when reporting a problem to the operator of the API. */
        public readonly ?string $requestId = null,
        /** Page describing this error code. */
        public readonly ?string $docs = null,
    ) {
        parent::__construct($message);
        $this->code = $code;
    }

    public static function fromResponse(Response $response): self
    {
        $status = $response->status();
        $payload = $response->json();
        $error = is_array($payload) && is_array($payload['error'] ?? null) ? $payload['error'] : [];
        $text = static fn (string $key): ?string => is_string($error[$key] ?? null) ? $error[$key] : null;

        return new self(
            $text('code') ?? "HTTP_{$status}",
            $text('message') ?? "Request failed with HTTP {$status}",
            $status,
            $text('field'),
            $text('requestId'),
            $text('docs'),
        );
    }

    /**
     * Added by Laravel to the log entry.
     *
     * @return array<string, mixed>
     */
    public function context(): array
    {
        return array_filter([
            'oam_code' => $this->code,
            'oam_status' => $this->status,
            'oam_field' => $this->field,
            'oam_request_id' => $this->requestId,
        ], static fn (string|int|null $value): bool => $value !== null);
    }
}
