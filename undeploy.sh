#!/bin/bash
# Remove POD addon symlinks from CS-Cart
# Usage: ./undeploy.sh [cscart_path]

set -euo pipefail

CSCART_PATH="${1:-/var/www/cscart}"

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

echo "Removing POD addon symlinks from $CSCART_PATH ..."

for addon in "${ADDONS[@]}"; do
    for dst in "$CSCART_PATH/app/addons/$addon" "$CSCART_PATH/design/backend/templates/addons/$addon"; do
        if [ -L "$dst" ]; then
            rm "$dst"
            echo "  REMOVED $dst"
        fi
    done
done

echo "Done. Symlinks removed (addon data in DB remains)."
