# Local development image only. Production deployment does not use
# Docker — see docs/TECHNICAL_PLAN.md §15 (shared-hosting constraints)
# and the release workflow in .github/workflows/release.yml.
#
# Pinned to PHP 8.1 (the minimum version the app targets and the version
# CI lints against) so compatibility problems surface locally instead of
# only in CI.
FROM php:8.1-cli

RUN docker-php-ext-install pdo_mysql opcache pcntl

WORKDIR /var/www/html
