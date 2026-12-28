FROM mcr.microsoft.com/devcontainers/php:1-8.3-bookworm

# The base image includes a Yarn APT source whose signing key can be stale.
# Yarn is not required by this PHP/Moodle development environment.
# Remove the source before Dev Container Features run apt-get update.
RUN rm -f /etc/apt/sources.list.d/yarn.list
