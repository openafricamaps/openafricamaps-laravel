<?php

declare(strict_types=1);

namespace OpenAfricaMaps\Laravel\Testing;

use Closure;
use Illuminate\Http\Client\Factory as Http;
use InvalidArgumentException;
use OpenAfricaMaps\Laravel\Exceptions\OamException;
use OpenAfricaMaps\Laravel\OamClient;
use PHPUnit\Framework\Assert;
use RuntimeException;

/**
 * Client that never leaves the test: every method answers with a real answer of
 * the API, recorded in Bamako, and yours are written over it.
 *
 * @phpstan-type Answer array<array-key, mixed>|FakeResponse|OamException
 */
final class OamFake extends OamClient
{
    /** @var list<RecordedCall> */
    private array $calls = [];

    /** @var array<string, array{data: array<array-key, mixed>, meta?: array<string, mixed>}>|null */
    private static ?array $samples = null;

    /**
     * @param  array<string, Answer|(Closure(RecordedCall): Answer)>  $answers  By method name.
     */
    public function __construct(
        private array $answers = [],
        string $baseUrl = 'https://maps.example.org',
        ?string $publicKey = null,
        ?string $publicBaseUrl = null,
    ) {
        parent::__construct(new Http, $baseUrl, publicKey: $publicKey, publicBaseUrl: $publicBaseUrl);
        $unknown = array_diff(array_keys($answers), array_keys(self::samples()));
        if ($unknown !== []) {
            throw new InvalidArgumentException('OamClient makes no call named '.implode(', ', $unknown).'.');
        }
    }

    /**
     * Calls received, all of them or those of one method.
     *
     * @return list<RecordedCall>
     */
    public function calls(?string $name = null): array
    {
        return array_values(array_filter(
            $this->calls,
            static fn (RecordedCall $call): bool => $name === null || $call->name === $name,
        ));
    }

    /** @param  (Closure(RecordedCall): bool)|null  $where */
    public function assertCalled(string $name, ?Closure $where = null): void
    {
        Assert::assertNotEmpty(
            array_filter($this->calls($name), $where ?? static fn (): bool => true),
            "OpenAfricaMaps: no call to {$name}()".($where === null ? '.' : ' matches.'),
        );
    }

    public function assertCalledTimes(string $name, int $times): void
    {
        Assert::assertCount($times, $this->calls($name), "OpenAfricaMaps: calls to {$name}().");
    }

    public function assertNotCalled(string $name): void
    {
        $this->assertCalledTimes($name, 0);
    }

    public function assertNothingCalled(): void
    {
        Assert::assertSame([], array_column($this->calls, 'name'), 'OpenAfricaMaps: calls were made.');
    }

    protected function send(string $call, string $method, string $path, array $parameters): array
    {
        $this->calls[] = $recorded = new RecordedCall($call, $path, $parameters);
        $sample = self::samples()[$call];
        $answer = $this->answers[$call] ?? null;
        if ($answer instanceof Closure) {
            $answer = $answer($recorded);
        }
        if ($answer instanceof OamException) {
            throw $answer;
        }
        $given = $answer instanceof FakeResponse ? $answer : new FakeResponse($answer ?? $sample['data']);
        $data = self::over($sample['data'], $given->data);

        return [
            'data' => $data,
            'meta' => [
                ...$sample['meta'] ?? [],
                ...array_is_list($data) ? ['count' => count($data)] : [],
                ...$given->meta,
            ],
            'attribution' => [[
                'source' => 'OpenStreetMap',
                'license' => 'ODbL-1.0',
                'url' => 'https://www.openstreetmap.org/copyright',
            ]],
            'requestId' => 'req_fake',
        ];
    }

    /**
     * Fields given replace those of the sample; each item of a list is completed
     * with its first one.
     *
     * @param  array<array-key, mixed>  $sample
     * @param  array<array-key, mixed>  $given
     * @return array<array-key, mixed>
     */
    private static function over(array $sample, array $given): array
    {
        if (array_is_list($sample)) {
            $model = $sample[0] ?? null;

            return ! is_array($model) || array_is_list($model) || ! array_is_list($given) ? $given : array_map(
                static fn (mixed $item): mixed => is_array($item) ? self::over($model, $item) : $item,
                $given,
            );
        }
        foreach ($given as $key => $value) {
            $known = $sample[$key] ?? null;
            $sample[$key] = is_array($known) && is_array($value) ? self::over($known, $value) : $value;
        }

        return $sample;
    }

    /** @return array<string, array{data: array<array-key, mixed>, meta?: array<string, mixed>}> */
    private static function samples(): array
    {
        if (self::$samples === null) {
            $json = file_get_contents(__DIR__.'/samples.json') ?: throw new RuntimeException('samples.json is missing.');
            /** @var array<string, array{data: array<array-key, mixed>, meta?: array<string, mixed>}> $samples */
            $samples = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            self::$samples = $samples;
        }

        return self::$samples;
    }
}
