# Vending Machine

A vending machine backend in PHP 8.4 and Symfony 7.4, with a REST API and a console command built on the same use cases.
It accepts coins of 0.05, 0.10, 0.25 and 1, sells Water (0.65), Juice (1.00) and Soda (1.50), and returns change.

## Quick start

Requires Docker with Compose v2. `make` is optional: every target wraps a `docker compose` command (`make help` lists them).

```bash
make up        # or: docker compose up -d --build --wait
```

On start the container installs the dependencies, applies the migrations and creates a demo machine.
The API listens on `http://localhost:8080`. Stop everything with `make down`.

## Try it

### Console

`make demo` runs the three examples of the statement, each on a new machine:

```text
1, 0.25, 0.25, GET-SODA -> SODA
0.10, 0.10, RETURN-COIN -> 0.10, 0.10
1, GET-WATER -> WATER, 0.25, 0.10
```

Or run a sequence directly:

```bash
docker compose exec app bin/console vending:run "1, 0.25, 0.25, GET-SODA"
```

By default it uses the demo machine, the same one the API serves. `--new-machine` runs the sequence on a new machine with the seeded stock, so the result does not depend on earlier runs.

### HTTP

Insert 1 and buy a Water on the demo machine:

```bash
M=http://localhost:8080/v1/machines/00000000-0000-7000-8000-000000000001
curl -H 'Content-Type: application/json' -d '{"coin":"1"}' $M/coins
# {"balance":"1.00"}
curl -H 'Content-Type: application/json' -d '{"selector":"WATER"}' $M/purchases
# {"selector":"WATER","name":"Water","change":["0.25","0.10"]}
```

| Method | Path | Does | API key |
|---|---|---|---|
| POST | `/v1/machines` | Create a machine | yes |
| POST | `/v1/machines/{id}/items` | Add an item | yes |
| GET | `/v1/machines/{id}/items` | List items, prices and stock | no |
| POST | `/v1/machines/{id}/coins` | Insert a coin | no |
| GET | `/v1/machines/{id}/coins` | Show the inserted coins and balance | no |
| DELETE | `/v1/machines/{id}/coins` | Return the inserted coins (RETURN-COIN) | no |
| POST | `/v1/machines/{id}/purchases` | Buy an item and get the change | no |
| GET | `/v1/machines/{id}/purchases` | Purchase history | yes |
| PUT | `/v1/machines/{id}/stock` | Service: set the change and item stock | yes |

The full contract is in [`docs/openapi.yaml`](docs/openapi.yaml).

Maintenance operations need the `X-API-Key` header. The development value, `dev-maintenance-key`, is in `.env` for local use only and is replaced through the `MAINTENANCE_API_KEY` variable. Errors are returned as Problem Details (`application/problem+json`).

## Architecture

One bounded context, `Vending`, with one aggregate, `VendingMachine`, split into Domain, Application and Infrastructure layers. The HTTP controllers and the console command are two input adapters that dispatch the same commands and queries.

```text
src/
  Shared/                  # kernel reused by any context: buses, Money, aggregate root, HTTP plumbing
  Vending/
    Domain/                # VendingMachine aggregate, value objects, events, change calculator
    Application/           # command and query handlers, event subscribers, read model ports
    Infrastructure/
      Http/                # REST controllers
      Console/             # vending:run, vending:seed
      Persistence/         # DBAL repositories and read models, in-memory doubles
```

### Key decisions

- Money is integer cents in the domain and travels as decimal strings (`"0.65"`), never as a float.
- The aggregate is stored with optimistic locking (`version` column), and the command bus retries a command that loses the race.
- Each command runs in one transaction that saves the machine and queues its domain events in the same database.
- A worker consumes those events and builds the purchase history idempotently.
- The API is stateless: every request carries the machine id, so any instance can serve it.
- Deptrac checks the layer boundaries in the CI.

## Assumptions

- Change is the exact amount from the machine's coins, inserted ones included, preferring the highest denominations.
- If exact change cannot be given, the purchase is rejected and the inserted coins stay in the machine for the customer.
- Any balance above the price is returned as change in the same purchase.
- RETURN-COIN gives back exactly the coins that were inserted.
- SERVICE sets absolute amounts: the change box and each listed item's quantity are replaced, not topped up.
- Selectors are case-insensitive (`get-soda` and `GET-SODA` are the same).

## Tests and quality

```bash
make test              # every suite
make test-unit         # also test-integration, test-functional
make lint              # coding standard, PHPStan (level max) and Deptrac
```

| Level | Checks |
|---|---|
| Unit | Domain rules, handlers with in-memory repositories, sequence parsing |
| Integration | DBAL repositories on MySQL, transactions, conflict retries, event queue and history projection |
| Functional | HTTP endpoints and console commands end to end, including the statement examples |

The CI (GitHub Actions) runs the static analysis, the tests against MySQL, and a real start of the containers that checks the API, the worker and the statement examples.
