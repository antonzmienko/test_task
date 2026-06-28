#syntax=docker/dockerfile:1

ARG MYSQL_VERSION=8.0.32
FROM mysql:${MYSQL_VERSION}

COPY docker-entrypoint-initdb.d/ /docker-entrypoint-initdb.d/
RUN chmod +x /docker-entrypoint-initdb.d/*.sh
