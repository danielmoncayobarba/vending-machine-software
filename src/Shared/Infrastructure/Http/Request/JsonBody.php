<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http\Request;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * A decoded JSON object with typed reads that reject the wrong JSON type with a 400.
 *
 * It only checks types: whether a value is valid (a positive price, an accepted coin) is the domain's call.
 */
final readonly class JsonBody
{
    /**
     * @param array<mixed> $fields
     */
    private function __construct(
        private array $fields,
        private string $path = '',
    ) {
    }

    /** An empty body is an empty object, so endpoints whose fields are all optional accept no body at all. */
    public static function fromJson(string $json): self
    {
        if ('' === trim($json)) {
            return new self([]);
        }

        try {
            // Objects as stdClass, so that "{}" and "[]" can be told apart.
            $decoded = json_decode($json, false, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestHttpException('The request body is not valid JSON.');
        }

        if (!$decoded instanceof \stdClass) {
            throw new BadRequestHttpException('The request body must be a JSON object.');
        }

        return new self(get_object_vars($decoded));
    }

    public function string(string $field): string
    {
        return $this->optionalString($field) ?? throw $this->missing($field);
    }

    public function optionalString(string $field): ?string
    {
        $value = $this->fields[$field] ?? null;
        if (null !== $value && !\is_string($value)) {
            throw $this->invalid($field, 'a string');
        }

        return $value;
    }

    public function int(string $field): int
    {
        $value = $this->fields[$field] ?? throw $this->missing($field);
        if (!\is_int($value)) {
            throw $this->invalid($field, 'an integer');
        }

        return $value;
    }

    /**
     * @return list<self>
     */
    public function objects(string $field): array
    {
        $value = $this->fields[$field] ?? throw $this->missing($field);
        if (!\is_array($value) || !array_is_list($value)) {
            throw $this->invalid($field, 'a list of objects');
        }

        $objects = [];
        foreach ($value as $index => $item) {
            $itemPath = \sprintf('%s[%d]', $field, $index);
            if (!$item instanceof \stdClass) {
                throw $this->invalid($itemPath, 'an object');
            }
            $objects[] = new self(get_object_vars($item), $this->pathTo($itemPath));
        }

        return $objects;
    }

    private function missing(string $field): BadRequestHttpException
    {
        return new BadRequestHttpException(\sprintf('The field "%s" is required.', $this->pathTo($field)));
    }

    private function invalid(string $field, string $expected): BadRequestHttpException
    {
        return new BadRequestHttpException(\sprintf('The field "%s" must be %s.', $this->pathTo($field), $expected));
    }

    private function pathTo(string $field): string
    {
        return '' === $this->path ? $field : $this->path.'.'.$field;
    }
}
