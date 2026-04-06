#!/bin/bash
# Build script for DWAP AI Content plugin.
# Creates a zip archive ready for WordPress installation.

set -e

PLUGIN_SLUG="dwap-ai-content"
BUILD_DIR="build"
VERSION=$(grep -oP "Version:\s+\K[0-9.]+" plugin/dwap-ai-content.php)

echo "Building ${PLUGIN_SLUG} v${VERSION}..."

# Clean previous build.
rm -rf "${BUILD_DIR}"
mkdir -p "${BUILD_DIR}/${PLUGIN_SLUG}"

# Copy plugin files.
cp -r plugin/* "${BUILD_DIR}/${PLUGIN_SLUG}/"

# Install production dependencies.
cd "${BUILD_DIR}/${PLUGIN_SLUG}"
if [ -f composer.json ]; then
    composer install --no-dev --optimize-autoloader --no-interaction 2>/dev/null || true
fi
cd ../..

# Remove dev files from build.
rm -f "${BUILD_DIR}/${PLUGIN_SLUG}/composer.json"
rm -f "${BUILD_DIR}/${PLUGIN_SLUG}/composer.lock"

# Create zip.
cd "${BUILD_DIR}"
zip -r "../${PLUGIN_SLUG}-${VERSION}.zip" "${PLUGIN_SLUG}/" -x '*.git*' '*.DS_Store'
cd ..

# Cleanup.
rm -rf "${BUILD_DIR}"

echo "Done! Created ${PLUGIN_SLUG}-${VERSION}.zip"
