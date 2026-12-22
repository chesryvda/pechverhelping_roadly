#!/bin/sh
# Start Roadly in de container op Railway.
set -e

# Railway geeft de poort mee in $PORT (zonder Railway: 80)
PORT="${PORT:-80}"
sed -ri "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Lege databank? Dan schema.sql en seed.sql importeren.
# MySQL kan nog aan het opstarten zijn: max. 10 keer proberen.
for attempt in 1 2 3 4 5 6 7 8 9 10; do
    if php /var/www/html/database/install.php; then
        break
    fi
    echo "Databank nog niet klaar (poging $attempt), opnieuw over 3 seconden..."
    sleep 3
done

# Apache op de voorgrond starten (anders stopt de container meteen)
exec apache2-foreground
