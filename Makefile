SHELL := /bin/sh
COMPOSE ?= docker compose
FRONTEND_DIR ?= ../afisha-vdnh-frontend

# Build args can be overridden from the command line or environment.
PHP_IMAGE ?= php:8.3-apache
COMPOSER_IMAGE ?= composer:2
NODE_IMAGE ?= node:22-alpine
NGINX_IMAGE ?= nginx:1.27-alpine
NPM_REGISTRY ?= https://registry.npmjs.org/

export FRONTEND_DIR
export PHP_IMAGE
export COMPOSER_IMAGE
export NODE_IMAGE
export NGINX_IMAGE
export NPM_REGISTRY

.PHONY: help env config build up down restart logs ps migrate seed shell-backend shell-frontend frontend-dev frontend-build clean

help:
	@printf "%s\n" \
		"Афиша ВДНХ — Docker stack" \
		"" \
		"make up              Собрать и запустить backend + frontend" \
		"make config          Показать итоговый Compose-конфиг" \
		"make build           Пересобрать образы" \
		"make down            Остановить контейнеры" \
		"make restart         Перезапустить контейнеры" \
		"make logs            Логи контейнеров" \
		"make ps              Статус контейнеров" \
		"make migrate         Выполнить миграции в backend" \
		"make seed            Запустить сидинг в backend" \
		"make shell-backend   Shell внутри backend" \
		"make shell-frontend  Shell внутри frontend" \
		"make frontend-dev    Vite dev server (без Docker)" \
		"make frontend-build  Production-сборка frontend" \
		"make clean           Остановить и удалить volume с БД"

env:
	@test -f .env.docker || cp .env.docker.example .env.docker

config: env
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) config

build: env
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) build

up: env
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) up -d --build --remove-orphans

down:
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) down --remove-orphans

restart: env
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) restart

logs:
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) logs -f --tail=100

ps:
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) ps

migrate:
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) exec backend php artisan migrate --force

seed:
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) exec backend php artisan db:seed --force

shell-backend:
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) exec backend sh

shell-frontend:
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) exec frontend sh

frontend-dev:
	cd "$(FRONTEND_DIR)" && npm run dev

frontend-build:
	cd "$(FRONTEND_DIR)" && npm run build

clean:
	FRONTEND_DIR="$(FRONTEND_DIR)" $(COMPOSE) down -v --remove-orphans
