#!/bin/sh
# Builds the release zip: the provider file in its Vtiger folder, plus the guide and licence.
set -e
cd "$(dirname "$0")"
VERSION=$(sed -n 's/.*version \([0-9][0-9.]*\)\..*/\1/p' modules/SMSNotifier/providers/SpringEdge.php | head -1)
rm -rf dist && mkdir -p dist/pack
cp -r modules dist/pack/
cp docs/GUIDE.md dist/pack/GUIDE.md
cp LICENSE dist/pack/LICENSE
(cd dist/pack && zip -qrX "../springedge-sms-vtiger-$VERSION.zip" modules GUIDE.md LICENSE)
rm -r dist/pack
unzip -l "dist/springedge-sms-vtiger-$VERSION.zip"
