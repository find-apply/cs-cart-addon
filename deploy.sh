#!/bin/bash
# Deploy POD addons into CS-Cart via symlinks
# Usage: ./deploy.sh [cscart_path]
#
# This creates symlinks from the pod-addons repo into the CS-Cart installation,
# allowing development in the repo while CS-Cart sees the addons natively.

set -euo pipefail

CSCART_PATH="${1:-/var/www/cscart}"
REPO_DIR="$(cd "$(dirname "$0")" && pwd)"

if [ ! -f "$CSCART_PATH/config.php" ]; then
    echo "Error: CS-Cart not found at $CSCART_PATH"
    echo "Usage: $0 [/path/to/cscart]"
    exit 1
fi

ADDONS=(
    vendor_capability
    platform_core
    distributor_wallet
    order_pipeline
    marketplace_gateway
    exception_risk
    listing_assistant
    pod_designer
    pod_rendering
    pod_production
    factory_sfc
)

echo "Deploying POD addons to $CSCART_PATH ..."

# Symlink addon PHP code
for addon in "${ADDONS[@]}"; do
    src="$REPO_DIR/app/addons/$addon"
    dst="$CSCART_PATH/app/addons/$addon"

    if [ ! -d "$src" ]; then
        echo "  SKIP $addon (source not found)"
        continue
    fi

    if [ -L "$dst" ]; then
        rm "$dst"
    elif [ -d "$dst" ]; then
        echo "  WARN $addon already exists as directory at $dst — skipping (remove manually to link)"
        continue
    fi

    ln -s "$src" "$dst"
    echo "  LINK $addon -> $dst"
done

# Symlink backend templates
for addon in "${ADDONS[@]}"; do
    src="$REPO_DIR/design/backend/templates/addons/$addon"
    dst="$CSCART_PATH/design/backend/templates/addons/$addon"

    if [ ! -d "$src" ]; then
        continue
    fi

    # Only link if the source has actual template files
    if [ -z "$(ls -A "$src" 2>/dev/null)" ]; then
        continue
    fi

    if [ -L "$dst" ]; then
        rm "$dst"
    elif [ -d "$dst" ]; then
        echo "  WARN templates/$addon already exists — skipping"
        continue
    fi

    ln -s "$src" "$dst"
    echo "  LINK templates/$addon"
done

echo "Done. Addons are now available in CS-Cart."
echo "Install them via Admin > Add-ons > Manage add-ons."
