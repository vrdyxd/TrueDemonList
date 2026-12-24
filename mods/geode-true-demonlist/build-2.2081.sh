#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
cp mod.2.2081.json mod.json
echo "Building True DemonList Geode mod v2.1.0 for GD 2.2081 (Geode v5.11.2)..."
geode build --platform win
