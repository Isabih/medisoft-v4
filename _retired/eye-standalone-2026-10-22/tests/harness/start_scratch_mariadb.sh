#!/bin/bash
# Cloud-only helper (not shipped): start a scratch MariaDB and build the minimal host tables.
mkdir -p /tmp/mdb && chown -R mysql:mysql /tmp/mdb
[ -d /tmp/mdb/mysql ] || mysql_install_db --user=mysql --datadir=/tmp/mdb >/dev/null 2>&1
(mariadbd --user=mysql --datadir=/tmp/mdb --socket=/tmp/mdb.sock --port=3307 --bind-address=127.0.0.1 --pid-file=/tmp/mdb/mdb.pid >/tmp/mdb.log 2>&1 &)
for i in $(seq 1 30); do mysqladmin --socket=/tmp/mdb.sock ping >/dev/null 2>&1 && break; sleep 1; done
echo started
