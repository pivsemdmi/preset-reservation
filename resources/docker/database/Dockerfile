# syntax=docker/dockerfile:1

FROM mysql:8.4

HEALTHCHECK --interval=5s --timeout=5s --retries=30 \
    CMD mysqladmin ping -h 127.0.0.1 --silent
