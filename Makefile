# Build the image with the host user's UID/GID so files written through the
# bind mount stay owned by that user on Linux. compose.yaml falls back to 1000.
UID ?= $(shell id -u 2>/dev/null || echo 1000)
GID ?= $(shell id -g 2>/dev/null || echo 1000)
export UID GID

COMPOSE := docker compose
EXEC    := $(COMPOSE) exec app

.DEFAULT_GOAL := help
.PHONY: help up down build logs worker-logs worker-restart queue-stats queue-failed sh composer db-migrate seed demo db-shell test test-unit test-integration test-functional lint cs-fix

help: ## List the available targets
	@grep -E '^[a-zA-Z_-]+:.*## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*## "} {printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}'

up: ## Build and start the stack, waiting until it is healthy
	$(COMPOSE) up --detach --build --wait

down: ## Stop and remove the stack
	$(COMPOSE) down --remove-orphans

build: ## Build the application image
	$(COMPOSE) build

logs: ## Follow the logs of every service
	$(COMPOSE) logs --follow

worker-logs: ## Follow the logs of the event worker
	$(COMPOSE) logs --follow worker

worker-restart: ## Restart the event worker: it keeps running the old code until then
	$(COMPOSE) restart worker

queue-stats: ## Show how many messages are waiting in each queue
	$(EXEC) bin/console messenger:stats

queue-failed: ## List the messages that failed after every retry
	$(EXEC) bin/console messenger:failed:show

sh: ## Open a shell in the application container
	$(EXEC) sh

composer: ## Run Composer in the container, e.g. make composer c="require vendor/package"
	$(EXEC) composer $(c)

db-migrate: ## Apply pending database migrations
	$(EXEC) bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

seed: ## Create the demo vending machine if it does not exist yet
	$(EXEC) bin/console vending:seed

demo: ## Run the three examples of the statement through the console, each on a new machine
	@for sequence in '1, 0.25, 0.25, GET-SODA' '0.10, 0.10, RETURN-COIN' '1, GET-WATER'; do \
		result=$$($(COMPOSE) exec -T app bin/console vending:run --new-machine "$$sequence") || exit 1; \
		echo "$$sequence -> $$result"; \
	done

db-shell: ## Open a MySQL shell on the development database as the application user
	$(COMPOSE) exec db sh -c 'MYSQL_PWD="$$MYSQL_PASSWORD" mysql --user="$$MYSQL_USER" "$$MYSQL_DATABASE"'

test: ## Run every test suite
	$(EXEC) composer test

test-unit: ## Run the unit test suite
	$(EXEC) composer test:unit

test-integration: ## Run the integration test suite
	$(EXEC) composer test:integration

test-functional: ## Run the functional test suite
	$(EXEC) composer test:functional

lint: ## Run the coding standard check, PHPStan and Deptrac
	$(EXEC) composer lint

cs-fix: ## Fix coding standard violations in place
	$(EXEC) composer cs:fix
