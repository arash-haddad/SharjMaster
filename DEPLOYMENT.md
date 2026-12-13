# sm-api

Restored on 2026-10-25 from the 2026-10-20 backup.

- PHP image: `mahoor13/nginx-php-fpm:php83-36`, built in `/tmp/docker-nginx-php-fpm` with `PHP_VERSION=8.3`.
- Local HTTP endpoint: `http://127.0.0.1:18102` (SSH tunnel for access).
- Internal proxy target: `sm-api-web-1:8000` on `nginx_net`.
- Database: `sm_api`, host `mysql`, port `3306`, on `db_net`.
- Database credentials are stored in `.env` (root-readable); do not commit it.
- Existing application keys and URLs are preserved; no DNS, proxy, or domain changes were made.
- Scheduler and queue workers are disabled; Laravel uses synchronous queues.
- Start/status/logs: `docker compose up -d`, `docker compose ps`, `docker compose logs --tail=100`.
- Original backups and import logs: `/app/parmano-sm-backup-20261025` (root-only).

Sharjmaster static app and manager, if present, use localhost ports 18104 and 18105. Their original API URLs remain unchanged.
