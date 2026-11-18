#!/bin/bash

# ---------------- Configuration ----------------
REPO_URL="git@github.com:Admin-dynasoft/RHIE-medisoft.git"
NEW_FOLDER="hie"
CLONE_NAME="medisoft"
OLD_DB="kabuganew"
FOSA_ID="33_win"
NEW_DB="kabuga_${FOSA_ID}"
DB_USER="root"
DB_PASS="raymond1"
DB_HOST="localhost"
STRUCTURE_FILE="db/remera.sql"
MYSQL_BIN="/c/xampp/mysql/bin"  # Adjust if different

TABLES_TO_MIGRATE=(
  "address"
  "consommables"
  "diagnostic"
  "pcm"
  "pcm_old"
  "products"
  "req_code"
  "req"
  "req_consum"
  "req_code_consum"
  "signatures"
  "stock"
  "stock_consum"
  "users"
)

echo "🚀 Starting Medisoft v2 deployment (Windows)..."

# Check SSH access to GitHub
echo "🔐 Checking SSH GitHub connection..."
ssh -T git@github.com 2>&1 | grep -q "successfully authenticated" || {
  echo "❌ GitHub SSH auth failed. Ensure your SSH key is added."
  exit 1
}

# Step 1: Create new folder and clone
mkdir -p "$NEW_FOLDER"
cd "$NEW_FOLDER" || exit 1

echo "📥 Cloning repo..."
git clone "$REPO_URL" "$CLONE_NAME" || exit 1
cd "$CLONE_NAME" || exit 1

# Step 2: Backup and restore old DB
echo "📦 Backing up $OLD_DB..."
"$MYSQL_BIN/mysqldump.exe" -u"$DB_USER" -p"$DB_PASS" -h"$DB_HOST" "$OLD_DB" \
   --skip-add-locks --no-tablespaces --skip-lock-tables > "${OLD_DB}_before_tarif.sql"

echo "📂 Creating ${OLD_DB}_before_tarif DB..."
"$MYSQL_BIN/mysql.exe" -u"$DB_USER" -p"$DB_PASS" -h"$DB_HOST" -e "CREATE DATABASE IF NOT EXISTS ${OLD_DB}_before_tarif;"
"$MYSQL_BIN/mysql.exe" -u"$DB_USER" -p"$DB_PASS" -h"$DB_HOST" "${OLD_DB}_before_tarif" < "${OLD_DB}_before_tarif.sql"

# Step 3: Create new DB
echo "🛠 Creating $NEW_DB..."
"$MYSQL_BIN/mysql.exe" -u"$DB_USER" -p"$DB_PASS" -h"$DB_HOST" -e "DROP DATABASE IF EXISTS $NEW_DB; CREATE DATABASE $NEW_DB;"

# Step 4: Import DB structure
if [[ -f "$STRUCTURE_FILE" ]]; then
  echo "📐 Importing structure from $STRUCTURE_FILE"
  "$MYSQL_BIN/mysql.exe" -u"$DB_USER" -p"$DB_PASS" -h"$DB_HOST" "$NEW_DB" < "$STRUCTURE_FILE"
else
  echo "⚠️ Structure file not found at $STRUCTURE_FILE"
fi

# Step 5: Migrate selected tables
for table in "${TABLES_TO_MIGRATE[@]}"; do
  EXISTS=$("$MYSQL_BIN/mysql.exe" -u"$DB_USER" -p"$DB_PASS" -h"$DB_HOST" -N -s -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='${OLD_DB}_before_tarif' AND table_name='$table';")
  if [[ "$EXISTS" -eq 1 ]]; then
    echo "📤 Migrating $table..."
    "$MYSQL_BIN/mysqldump.exe" -u"$DB_USER" -p"$DB_PASS" -h"$DB_HOST" "${OLD_DB}_before_tarif" "$table" \
       --skip-add-locks --no-tablespaces --skip-lock-tables > "${table}.sql"
    "$MYSQL_BIN/mysql.exe" -u"$DB_USER" -p"$DB_PASS" -h"$DB_HOST" "$NEW_DB" < "${table}.sql"
  else
    echo "⚠️ Table $table not found, skipping..."
  fi
done

# Step 6: Create PHP config files
echo "📝 Generating PHP config files..."

cat > link.php <<EOF
<?php 
define ("DB_HOST", "$DB_HOST");
define ("DB_USER", "$DB_USER");
define ("DB_PASS","$DB_PASS");
define ("DB_NAME","$NEW_DB");

\$dbh = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME, DB_USER, DB_PASS, array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"));
\$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS) or die("Couldn't make connection.");
\$db = mysqli_select_db(\$link, DB_NAME) or die("Couldn't select database");
date_default_timezone_set('Africa/Kigali'); 
?>
EOF

cat > link1.php <<EOF
<?php
\$con = mysqli_connect('$DB_HOST', '$DB_USER', '$DB_PASS')
  or die('Unable to connect to the Database');
mysqli_select_db(\$con, '$NEW_DB') 
  or die('Unable to select database');
date_default_timezone_set('Africa/Kigali');   
?>
EOF

cat > link2.php <<EOF
<?php
error_reporting(0|1);
require_once 'vendor/autoload.php';
define("DB_HOST", "$DB_HOST"); 
define("DB_USER", "$DB_USER"); 
define("DB_PASS", "$DB_PASS"); 
define("DB_NAME", "$NEW_DB"); 

\$link = mysqli_connect(DB_HOST, DB_USER, DB_PASS) or die("Couldn't make connection.");
\$db = mysqli_select_db(\$link, DB_NAME) or die("Couldn't select database");
date_default_timezone_set('Africa/Kigali');
?>
EOF

echo "✅ Medisoft Windows deployment complete."
echo "🗄️ Database: $NEW_DB"
echo "🔗 PHP Configs: link.php, link1.php, link2.php"
