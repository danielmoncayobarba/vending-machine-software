# Vending Machine

A vending machine backend in PHP 8.4 and Symfony 7.4, with a REST API and a console command built on the same use cases.
It accepts coins of 0.05, 0.10, 0.25 and 1, sells Water (0.65), Juice (1.00) and Soda (1.50), and returns change.

## Quick start

Requires Docker with Compose v2 and nothing else: PHP and Composer run inside the containers.
`make` is optional: every target wraps a `docker compose` command (`make help` lists them).

```bash
make up        # or: docker compose up -d --build --wait
```

This builds the image, starts three services and waits until they are ready:

| Service | Role |
|---|---|
| `app` | FrankenPHP serving the API on `http://localhost:8080` |
| `db` | MySQL 8.4 |
| `worker` | Consumes the domain events queued by the API |

On start, `app` installs the dependencies, applies the migrations and creates a demo machine, so there is nothing to configure by hand. The first run takes a little longer for that reason.

### Configuration

The defaults work as they are. To change them, set these variables before `make up`:

| Variable | Default | Purpose |
|---|---|---|
| `APP_PORT` | `8080` | Host port of the API |
| `DB_PORT` | a free port | Host port of MySQL, bound to `127.0.0.1` (`docker compose port db 3306` shows it) |

Application settings, such as the maintenance API key, are in `.env`; override them in a `.env.local` file.

### Useful commands

```bash
make logs              # follow every service (make worker-logs: only the worker)
make worker-restart    # the worker loads the code once: restart it after changing PHP code
make sh                # shell in the app container (make db-shell: MySQL client)
make down              # stop the stack; the database is kept
docker compose down --volumes    # stop and delete the database, to start from scratch
```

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

One bounded context, `Vending`, with one aggregate, `VendingMachine`, built as a hexagonal architecture in three layers:

- **Domain**: the aggregate and its rules (stock, balance, change), value objects and domain events. No framework code.
- **Application**: one handler per use case, split into commands (change state) and queries (read it), and the ports they need.
- **Infrastructure**: the adapters. HTTP controllers and console commands dispatch the same commands and queries; DBAL repositories and Symfony Messenger implement the ports.

Dependencies only point inwards: Infrastructure knows Application and Domain, never the other way round.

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

### A purchase, step by step

1. `POST /v1/machines/{id}/purchases` reaches a controller, which dispatches a `PurchaseItemCommand`.
2. The command bus opens a database transaction and calls the handler.
3. The handler loads the machine; the aggregate checks stock, balance and change, and records an `ItemWasPurchased` event.
4. The machine is saved and the event is queued in the same database, so both are committed together.
5. The worker picks up the event and adds the purchase to the history served by `GET /v1/machines/{id}/purchases`.

Queries do not load the aggregate: they read straight from the tables.

### Key decisions

- Money is integer cents in the domain and travels as decimal strings (`"0.65"`), never as a float.
- The aggregate is stored with optimistic locking (`version` column): if two requests change the same machine at once, the one that loses is run again on the new state.
- State and events share one transaction, so an event is never lost and never published for a change that was rolled back.
- The purchase history is built idempotently: handling the same event twice leaves a single entry.
- The API is stateless: every request carries the machine id, so any instance can serve it.
- Deptrac checks the layer boundaries in the CI and rejects any dependency that no rule covers.

### Adding a use case

1. Put the rule in the domain: a method on the aggregate and, if something happened, a domain event.
2. Add a folder under `Application/Command` (or `Query`) with the message and its handler. Implementing `CommandHandler` or `QueryHandler` registers it on its bus, with no configuration.
3. Expose it with a controller in `Infrastructure/Http` (routes are `#[Route]` attributes) and describe it in `docs/openapi.yaml`: a test fails if the two differ.
4. Map any new domain error to its HTTP status in `VendingErrorStatusMap`; unmapped errors answer 400.

To react to something that already happens, add a class implementing `EventSubscriber`: the worker runs it and the use case stays untouched.
A new bounded context is a folder next to `Vending`, with its own layers declared in `deptrac.yaml`.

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

The tests use their own database, `vending_test`, so they never touch the demo machine.

| Level | Checks |
|---|---|
| Unit | Domain rules, handlers with in-memory repositories, sequence parsing |
| Integration | DBAL repositories on MySQL, transactions, conflict retries, event queue and history projection |
| Functional | HTTP endpoints and console commands end to end, including the statement examples |

The CI (GitHub Actions) runs the static analysis, the tests against MySQL, and a real start of the containers that checks the API, the worker and the statement examples.
