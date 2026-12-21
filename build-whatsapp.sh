#!/bin/sh
# Builds the WhatsApp module zip: a Vtiger module package (Settings > Module Management > Import Module).
set -e
cd "$(dirname "$0")"
VERSION=$(sed -n 's#.*<version>\([0-9.]*\)</version>.*#\1#p' whatsapp-module/manifest.xml | head -1)
mkdir -p dist && rm -f "dist/springedge-whatsapp-vtiger-$VERSION.zip"
(cd whatsapp-module && zip -qrX "../dist/springedge-whatsapp-vtiger-$VERSION.zip" manifest.xml WHATSAPP-GUIDE.txt modules settings layouts languages)
unzip -l "dist/springedge-whatsapp-vtiger-$VERSION.zip" | tail -1
