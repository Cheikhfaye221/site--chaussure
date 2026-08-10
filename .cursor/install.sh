#!/usr/bin/env bash
#
# MediCare Sénégal — script d'installation de l'environnement Cloud Agent.
#
# Idempotent : peut être relancé sans dupliquer de données ni échouer.
# Prépare les dépendances système (PHP + MariaDB), la base de données et
# des comptes de démonstration. Ne lance AUCUN serveur qui doit survivre à
# ce script (le démarrage des services se fait dans .cursor/start.sh).
set -euo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROJECT_DIR="$REPO_ROOT/plateforme-medicale"
DB_NAME="plateforme_medicale"

echo "==> Installation des paquets système (PHP, MariaDB)..."
export DEBIAN_FRONTEND=noninteractive
sudo apt-get update -y
sudo apt-get install -y --no-install-recommends \
  php-cli php-mysql php-gd php-mbstring php-curl php-xml \
  mariadb-server mariadb-client

echo "==> Alignement du socket MySQL de PHP sur celui de MariaDB..."
for confdir in /etc/php/*/cli/conf.d; do
  if [ -d "$confdir" ]; then
    printf '%s\n' \
      '; MediCare Sénégal — aligne le socket MySQL de PHP sur celui de MariaDB.' \
      'pdo_mysql.default_socket = /run/mysqld/mysqld.sock' \
      'mysqli.default_socket = /run/mysqld/mysqld.sock' \
      | sudo tee "$confdir/99-medicare.ini" >/dev/null
  fi
done

echo "==> Préparation du dossier d'exécution de MariaDB..."
sudo mkdir -p /run/mysqld
sudo chown mysql:mysql /run/mysqld

echo "==> Démarrage temporaire de MariaDB (pour l'initialisation)..."
if ! sudo mariadb -e "SELECT 1" >/dev/null 2>&1; then
  sudo mariadbd-safe --skip-syslog >/tmp/mariadb-install.log 2>&1 &
  for _ in $(seq 1 30); do
    sudo mariadb -e "SELECT 1" >/dev/null 2>&1 && break
    sleep 1
  done
fi
if ! sudo mariadb -e "SELECT 1" >/dev/null 2>&1; then
  echo "MariaDB n'a pas pu démarrer." >&2
  cat /tmp/mariadb-install.log >&2 || true
  exit 1
fi

echo "==> Configuration de l'accès root (auth native, mot de passe vide pour le dev local)..."
sudo mariadb -e "ALTER USER 'root'@'localhost' IDENTIFIED VIA mysql_native_password USING PASSWORD(''); FLUSH PRIVILEGES;"

echo "==> Chargement du schéma de la base (idempotent)..."
if ! mariadb -u root -e "USE ${DB_NAME}; SELECT 1 FROM users LIMIT 1;" >/dev/null 2>&1; then
  for f in database.sql update_auth.sql update_profiles.sql \
           update_appointments.sql update_medical_records.sql update_prescriptions.sql; do
    echo "    - $f"
    mariadb -u root < "$PROJECT_DIR/database/$f"
  done
else
  echo "    Schéma déjà présent, chargement ignoré."
fi

echo "==> Comptes de démonstration (idempotent)..."
php "$REPO_ROOT/.cursor/seed_dev_data.php"

echo "==> Création des dossiers de stockage inscriptibles..."
mkdir -p "$PROJECT_DIR/public/assets/uploads/profiles" \
         "$PROJECT_DIR/storage/medical_documents"

echo "==> Arrêt de MariaDB temporaire (les données restent sur le disque)..."
sudo mariadb-admin -u root shutdown 2>/dev/null \
  || sudo mysqladmin -u root shutdown 2>/dev/null \
  || true

echo "==> Installation terminée."
