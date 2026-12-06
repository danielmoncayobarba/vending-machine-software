<?php

declare(strict_types=1);

namespace App\Tests\Functional\Vending\Infrastructure\Http;

use App\Tests\Support\Vending\Infrastructure\Http\ApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The boundary only checks the shape and JSON types of a request (malformed_request);
 * whether a well-typed value is valid is the domain's call, with its own error code.
 */
final class InvalidRequestTest extends ApiTestCase
{
    /**
     * @param array<mixed>|string $body
     */
    #[DataProvider('malformedBodies')]
    public function testAMalformedBodyIsABadRequest(string $method, string $path, array|string $body, string $detail): void
    {
        $machineId = $this->givenStockedMachine();

        $this->maintenanceRequest($method, "/v1/machines/{$machineId}{$path}", $body);

        $this->assertProblem(400, 'malformed_request', $detail);
    }

    /**
     * @return iterable<string, array{string, string, array<mixed>|string, string}>
     */
    public static function malformedBodies(): iterable
    {
        yield 'invalid JSON' => ['POST', '/coins', '{"coin": ', 'The request body is not valid JSON.'];
        yield 'not a JSON object' => ['POST', '/coins', '["1"]', 'The request body must be a JSON object.'];
        yield 'missing field' => ['POST', '/purchases', '{}', 'The field "selector" is required.'];
        yield 'coin as a number' => ['POST', '/coins', ['coin' => 0.25], 'The field "coin" must be a string.'];
        yield 'price as a number' => [
            'POST', '/items', ['selector' => 'TEA', 'name' => 'Tea', 'price' => 0.65, 'quantity' => 1],
            'The field "price" must be a string.',
        ];
        yield 'quantity as a string' => [
            'POST', '/items', ['selector' => 'TEA', 'name' => 'Tea', 'price' => '0.65', 'quantity' => '10'],
            'The field "quantity" must be an integer.',
        ];
        yield 'service without its change' => ['PUT', '/stock', ['items' => []], 'The field "change" is required.'];
        yield 'service item quantity as a string' => [
            'PUT', '/stock', ['change' => [], 'items' => [['selector' => 'WATER', 'quantity' => 1], ['selector' => 'SODA', 'quantity' => '1']]],
            'The field "items[1].quantity" must be an integer.',
        ];
    }

    public function testAMachineIdThatIsNotAUuidIsABadRequest(): void
    {
        $this->request('GET', '/v1/machines/not-a-uuid/items');

        $this->assertProblem(400, 'invalid_uuid', '"not-a-uuid" is not a valid UUID.');
    }

    public function testCreatingAMachineWithAnIdThatIsNotAUuidIsABadRequest(): void
    {
        $this->maintenanceRequest('POST', '/v1/machines', ['id' => 'machine-1']);

        $this->assertProblem(400, 'invalid_uuid');
    }

    /**
     * @param array<mixed> $item
     */
    #[DataProvider('invalidItems')]
    public function testAnItemTheDomainRejectsIsABadRequest(array $item, string $code): void
    {
        $machineId = $this->givenMachine();

        $this->maintenanceRequest('POST', "/v1/machines/{$machineId}/items", $item);

        $this->assertProblem(400, $code);
    }

    /**
     * @return iterable<string, array{array<mixed>, string}>
     */
    public static function invalidItems(): iterable
    {
        yield 'zero price' => [['selector' => 'TEA', 'name' => 'Tea', 'price' => '0.00', 'quantity' => 1], 'invalid_item_price'];
        yield 'price that is not an amount' => [['selector' => 'TEA', 'name' => 'Tea', 'price' => 'cheap', 'quantity' => 1], 'invalid_money'];
        yield 'selector with spaces' => [['selector' => 'GREEN TEA', 'name' => 'Tea', 'price' => '0.65', 'quantity' => 1], 'invalid_selector'];
        yield 'negative quantity' => [['selector' => 'TEA', 'name' => 'Tea', 'price' => '0.65', 'quantity' => -1], 'invalid_quantity'];
    }
}
