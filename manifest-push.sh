#!/usr/bin/env bash
# manifest-push.sh — Create and push multi-platform Docker manifests.
# Reads DOCKER_ORG and BALENA_PROJECTS from common.env (or environment).
# Call this after all per-arch images have been built and pushed.
#
# Uses `docker buildx imagetools create`: the per-arch tags pushed by
# bake are OCI image indexes (platform manifest plus provenance
# attestation), and the experimental `docker manifest create` refuses
# a manifest list as source ("... is a manifest list", issue #234).
# imagetools accepts manifest lists and single-platform manifests.
#
# Usage:
#   BAKE_TAG=main DOCKER_ORG=betothreeprod ./manifest-push.sh
set -eu

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Load project defaults (DOCKER_ORG, BALENA_PROJECTS, etc.)
# shellcheck source=common.env
if [ -f "${SCRIPT_DIR}/common.env" ]; then
  # shellcheck disable=SC1091
  set -a; . "${SCRIPT_DIR}/common.env"; set +a
fi

DOCKER_ORG="${DOCKER_ORG:-betothreeprod}"
BAKE_TAG="${BAKE_TAG:-latest}"
ARCHES=("x86_64" "aarch64" "armhf")

# The service image names built by docker-bake.hcl
IMAGES=("mysqldb" "php-fpm" "httpd" "balena-storage" "cloudflared")

if ! docker buildx version >/dev/null 2>&1; then
  echo "error: docker buildx is required to create multi-platform manifests" >&2
  exit 1
fi

arch_tag() {
  local arch="$1"
  # Arch-suffixed tag built by the CI matrix
  echo "${BAKE_TAG}-${arch}"
}

for img in "${IMAGES[@]}"; do
  echo "==> Creating manifest for ${DOCKER_ORG}/${img}:${BAKE_TAG}"

  SOURCES=()
  for arch in "${ARCHES[@]}"; do
    SOURCES+=("${DOCKER_ORG}/${img}:$(arch_tag "$arch")")
  done

  # Tag the named manifest and keep :latest in sync in the same call,
  # so :latest is the multi-platform index, never a single-arch image.
  TAGS=(-t "${DOCKER_ORG}/${img}:${BAKE_TAG}")
  if [ "${BAKE_TAG}" != "latest" ]; then
    TAGS+=(-t "${DOCKER_ORG}/${img}:latest")
  fi

  docker buildx imagetools create "${TAGS[@]}" "${SOURCES[@]}"
done

echo "All multi-platform manifests pushed successfully."
