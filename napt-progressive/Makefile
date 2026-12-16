.PHONY: build up down logs ps wp reset

build:
	docker compose build

up:
	docker compose up -d

down:
	docker compose down

logs:
	docker compose logs -f --tail=200

ps:
	docker compose ps

# Uso: make wp ARGS="theme list"
# WP-CLI corre como www-data: el código es read-only y solo www-data escribe
# en los directorios mutables (uploads).
wp:
	docker compose exec -u www-data php-fpm wp --path=/var/www/html/web/wp $(ARGS)

# Borra contenedores y volúmenes (BD y uploads). ¡Destructivo!
reset:
	docker compose down -v
