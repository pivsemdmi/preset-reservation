# syntax=docker/dockerfile:1

FROM nginx:1.30.8-trixie

COPY conf.d/ /etc/nginx/conf.d/

HEALTHCHECK --start-period=10s --start-interval=1s \
    CMD curl -fsS http://127.0.0.1/healthz >/dev/null
