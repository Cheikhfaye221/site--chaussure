#!/usr/bin/env bash
#
# MediCare Sénégal — démarrage des services à chaque boot de l'agent.
#
# Démarre MariaDB en arrière-plan puis rend la main (le serveur web PHP est
# lancé séparément via l'entrée "terminals" de .cursor/environment.json).
# Tolère un service déjà lancé et attend que la base soit prête.
set -euo pipefail

echo "==> Préparation du dossier d'exécution de MariaDB..."
sudo mkdir -p /run/mysqld
sudo chown mysql:mysql /run/mysqld

if sudo mariadb -e "SELECT 1" >/dev/null 2>&1; then
  echo "MariaDB est déjà en cours d'exécution."
else
  echo "==> Démarrage de MariaDB..."
  sudo mariadbd-safe --skip-syslog >/tmp/mariadb.log 2>&1 &
  for _ in $(seq 1 30); do
    sudo mariadb -e "SELECT 1" >/dev/null 2>&1 && break
    sleep 1
  done
fi

if sudo mariadb -e "SELECT 1" >/dev/null 2>&1; then
  echo "MariaDB est prêt."
else
  echo "MariaDB n'a pas pu démarrer." >&2
  cat /tmp/mariadb.log >&2 || true
  exit 1
fi
