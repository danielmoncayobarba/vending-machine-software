<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Http\Request;

use App\Shared\Infrastructure\Http\Request\JsonBody;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class JsonBodyTest extends TestCase
{
    #[DataProvider('emptyBodies')]
    public function testAnEmptyBodyIsAnEmptyObject(string $json): void
    {
        self::assertNull(JsonBody::fromJson($json)->optionalString('id'));
    }

    /** @return iterable<string, array{string}> */
    public static function emptyBodies(): iterable
    {
        yield 'no content' => [''];
        yield 'whitespace' => ["  \n"];
        yield 'empty object' => ['{}'];
    }

    public function testItRejectsMalformedJson(): void
    {
        $this->expectBadRequest('The request body is not valid JSON.');

        JsonBody::fromJson('{"selector": ');
    }

    #[DataProvider('nonObjectBodies')]
    public function testItRejectsJsonThatIsNotAnObject(string $json): void
    {
        $this->expectBadRequest('The request body must be a JSON object.');

        JsonBody::fromJson($json);
    }

    /** @return iterable<string, array{string}> */
    public static function nonObjectBodies(): iterable
    {
        yield 'empty list' => ['[]'];
        yield 'list' => ['[{"coin": "0.25"}]'];
        yield 'number' => ['42'];
        yield 'string' => ['"0.25"'];
        yield 'null' => ['null'];
    }

    public function testItReadsAString(): void
    {
        self::assertSame('0.65', JsonBody::fromJson('{"price": "0.65"}')->string('price'));
    }

    public function testARequiredStringMustBePresent(): void
    {
        $this->expectBadRequest('The field "selector" is required.');

        JsonBody::fromJson('{}')->string('selector');
    }

    #[DataProvider('nonStrings')]
    public function testAStringMustBeAJsonString(string $value): void
    {
        $this->expectBadRequest('The field "price" must be a string.');

        JsonBody::fromJson(\sprintf('{"price": %s}', $value))->string('price');
    }

    /** @return iterable<string, array{string}> */
    public static function nonStrings(): iterable
    {
        yield 'float' => ['0.65'];
        yield 'integer' => ['1'];
        yield 'boolean' => ['true'];
        yield 'object' => ['{}'];
        yield 'list' => ['["0.65"]'];
    }

    public function testItReadsAnOptionalString(): void
    {
        $body = JsonBody::fromJson('{"id": "8f2c3a3e-2b8e-4f53-9a6e-0f0b4a7a8c11", "other": null}');

        self::assertSame('8f2c3a3e-2b8e-4f53-9a6e-0f0b4a7a8c11', $body->optionalString('id'));
        self::assertNull($body->optionalString('other'));
        self::assertNull($body->optionalString('missing'));
    }

    public function testAnOptionalStringMustBeAJsonStringWhenPresent(): void
    {
        $this->expectBadRequest('The field "id" must be a string.');

        JsonBody::fromJson('{"id": 7}')->optionalString('id');
    }

    public function testItReadsAnInteger(): void
    {
        self::assertSame(10, JsonBody::fromJson('{"quantity": 10}')->int('quantity'));
        self::assertSame(-3, JsonBody::fromJson('{"quantity": -3}')->int('quantity'));
    }

    public function testARequiredIntegerMustBePresent(): void
    {
        $this->expectBadRequest('The field "quantity" is required.');

        JsonBody::fromJson('{"quantity": null}')->int('quantity');
    }

    #[DataProvider('nonIntegers')]
    public function testAnIntegerMustBeAJsonInteger(string $value): void
    {
        $this->expectBadRequest('The field "quantity" must be an integer.');

        JsonBody::fromJson(\sprintf('{"quantity": %s}', $value))->int('quantity');
    }

    /** @return iterable<string, array{string}> */
    public static function nonIntegers(): iterable
    {
        yield 'float' => ['10.5'];
        yield 'integral float' => ['10.0'];
        yield 'numeric string' => ['"10"'];
        yield 'boolean' => ['true'];
    }

    public function testItReadsAListOfObjects(): void
    {
        $body = JsonBody::fromJson('{"change": [{"coin": "0.25", "count": 10}, {"coin": "1", "count": 2}], "items": []}');

        $change = $body->objects('change');

        self::assertCount(2, $change);
        self::assertSame('0.25', $change[0]->string('coin'));
        self::assertSame(10, $change[0]->int('count'));
        self::assertSame('1', $change[1]->string('coin'));
        self::assertSame(2, $change[1]->int('count'));
        self::assertSame([], $body->objects('items'));
    }

    public function testARequiredListMustBePresent(): void
    {
        $this->expectBadRequest('The field "items" is required.');

        JsonBody::fromJson('{"change": []}')->objects('items');
    }

    #[DataProvider('nonLists')]
    public function testAListMustBeAJsonList(string $value): void
    {
        $this->expectBadRequest('The field "items" must be a list of objects.');

        JsonBody::fromJson(\sprintf('{"items": %s}', $value))->objects('items');
    }

    /** @return iterable<string, array{string}> */
    public static function nonLists(): iterable
    {
        yield 'object' => ['{"selector": "WATER"}'];
        yield 'object with numeric keys' => ['{"0": {"selector": "WATER"}}'];
        yield 'string' => ['"WATER"'];
        yield 'integer' => ['1'];
    }

    public function testEveryElementOfTheListMustBeAnObject(): void
    {
        $this->expectBadRequest('The field "items[1]" must be an object.');

        JsonBody::fromJson('{"items": [{"selector": "WATER"}, "SODA"]}')->objects('items');
    }

    public function testErrorsInsideAListElementNameTheFullPath(): void
    {
        $items = JsonBody::fromJson('{"items": [{"selector": "WATER", "quantity": 10}, {"selector": "SODA", "quantity": "5"}]}')
            ->objects('items');

        $this->expectBadRequest('The field "items[1].quantity" must be an integer.');

        $items[1]->int('quantity');
    }

    public function testMissingFieldsInsideNestedListsNameTheFullPath(): void
    {
        $outer = JsonBody::fromJson('{"groups": [{"items": [{"selector": "WATER"}]}]}')->objects('groups');
        $inner = $outer[0]->objects('items');

        $this->expectBadRequest('The field "groups[0].items[0].quantity" is required.');

        $inner[0]->int('quantity');
    }

    private function expectBadRequest(string $message): void
    {
        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage($message);
    }
}
