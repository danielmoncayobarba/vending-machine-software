# Build the image with the host user's UID/GID so files written through the
# bind mount stay owned by that user on Linux. compose.yaml falls back to 1000.
UID ?= $(shell id -u 2>/dev/null || echo 1000)
GID ?= $(shell id -g 2>/dev/null || echo 1000)
export UID GID

COMPOSE := docker compose
EXEC    := $(COMPOSE) exec app

.DEFAULT_GOAL := help
.PHONY: help up down build logs sh composer test test-unit test-integration test-functional lint cs-fix

help: ## List the available targets
	@grep -E '^[a-zA-Z_-]+:.*## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*## "} {printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}'

up: ## Build and start the stack, waiting until it is healthy
	$(COMPOSE) up --detach --build --wait

down: ## Stop and remove the stack
	$(COMPOSE) down --remove-orphans

build: ## Build the application image
	$(COMPOSE) build

logs: ## Follow the application logs
	$(COMPOSE) logs --follow app

sh: ## Open a shell in the application container
	$(EXEC) sh

composer: ## Run Composer in the container, e.g. make composer c="require vendor/package"
	$(EXEC) composer $(c)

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
