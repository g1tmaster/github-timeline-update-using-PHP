#!/bin/bash

# Set path to PHP and target script
PHP_BIN=$(which php)
PROJECT_DIR=$(cd "$(dirname "$0")" && pwd)
TARGET_FILE="$PROJECT_DIR/cron.php"
CRON_ENTRY="*/5 * * * * $PHP_BIN $TARGET_FILE"


(crontab -l 2>/dev/null | grep -F "$TARGET_FILE") >/dev/null

if [ $? -eq 0 ]; then
  echo "CRON job already exists. No changes made."
else
  (crontab -l 2>/dev/null; echo "$CRON_ENTRY") | crontab -
  echo " CRON job added to run every 5 minutes."
fi
