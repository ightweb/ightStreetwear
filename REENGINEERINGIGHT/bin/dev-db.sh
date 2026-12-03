#!/usr/bin/env bash
# Startet/stoppt eine eigene, lokale MySQL-Instanz NUR für dieses Projekt (Port 3307, Daten in .devdb/).
# Eine vorhandene MySQL/MariaDB-Installation (XAMPP, MAMP, Homebrew-Dienst) bleibt unberührt.
#   bin/dev-db.sh start | stop | status
# Alternativ: eigene MySQL/MariaDB nutzen und Zugang in config/config.php eintragen.
set -euo pipefail
cd "$(dirname "$0")/.."
DIR="$(pwd)/.devdb"
SOCK="$DIR/mysql.sock"
PORT=3307

MYSQLD="$(command -v mysqld || command -v mariadbd || true)"
if [[ -z "$MYSQLD" && -x /opt/homebrew/opt/mysql/bin/mysqld ]]; then MYSQLD=/opt/homebrew/opt/mysql/bin/mysqld; fi
if [[ -z "$MYSQLD" ]]; then
  echo "mysqld/mariadbd nicht gefunden. Installation z. B.: brew install mysql  (oder XAMPP/MariaDB nutzen)"; exit 1
fi

case "${1:-start}" in
  start)
    if [[ -f "$DIR/mysqld.pid" ]] && kill -0 "$(cat "$DIR/mysqld.pid")" 2>/dev/null; then
      echo "Läuft bereits auf Port $PORT."; exit 0
    fi
    if [[ ! -d "$DIR/data" ]]; then
      echo "Initialisiere Datenverzeichnis (nur lokal, root ohne Passwort, nur 127.0.0.1) ..."
      mkdir -p "$DIR"
      "$MYSQLD" --no-defaults --initialize-insecure --datadir="$DIR/data" >/dev/null 2>&1
    fi
    "$MYSQLD" --no-defaults --datadir="$DIR/data" --port=$PORT --bind-address=127.0.0.1 \
      --socket="$SOCK" --pid-file="$DIR/mysqld.pid" --mysqlx=OFF \
      --character-set-server=utf8mb4 --collation-server=utf8mb4_unicode_ci \
      --log-error="$DIR/error.log" >/dev/null 2>&1 &
    for i in {1..30}; do
      if [[ -S "$SOCK" ]]; then echo "MySQL läuft auf 127.0.0.1:$PORT"; exit 0; fi
      sleep 1
    done
    echo "Start fehlgeschlagen – siehe $DIR/error.log"; exit 1
    ;;
  stop)
    if [[ -f "$DIR/mysqld.pid" ]]; then kill "$(cat "$DIR/mysqld.pid")" && echo "Gestoppt."; else echo "Läuft nicht."; fi
    ;;
  status)
    if [[ -f "$DIR/mysqld.pid" ]] && kill -0 "$(cat "$DIR/mysqld.pid")" 2>/dev/null; then echo "Läuft (Port $PORT)."; else echo "Gestoppt."; fi
    ;;
  *) echo "Verwendung: bin/dev-db.sh start|stop|status"; exit 1 ;;
esac
