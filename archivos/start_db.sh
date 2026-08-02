#!/bin/bash
# Inicia MariaDB de XAMPP en puerto 3307 (evita conflicto con MySQL 8 nativo)
# Ejecutar: bash start_db.sh

MYSQL_DIR="/Applications/XAMPP/xamppfiles"
DATA_DIR="/tmp/mysql_dev_data"
SOCKET="/tmp/mysql_dev.sock"
PORT=3307

if [ -f "$SOCKET" ]; then
    echo "MariaDB ya está corriendo (socket encontrado en $SOCKET)"
    exit 0
fi

# Inicializar data directory si no existe
if [ ! -d "$DATA_DIR/mysql" ]; then
    echo "Inicializando data directory..."
    rm -rf "$DATA_DIR"
    mkdir -p "$DATA_DIR"
    "$MYSQL_DIR/bin/mysql_install_db" --datadir="$DATA_DIR" --user="$(whoami)" > /dev/null 2>&1
fi

# Iniciar MariaDB con config personalizada
cat > /tmp/my_dev.cnf << CNFEOF
[mysqld]
port=$PORT
socket=$SOCKET
datadir=$DATA_DIR
skip-grant-tables
innodb_data_file_path=ibdata1:10M:autoextend
innodb_buffer_pool_size=16M
innodb_log_file_size=5M
innodb_log_buffer_size=8M
CNFEOF

echo "Iniciando MariaDB en puerto $PORT..."
"$MYSQL_DIR/bin/mysqld_safe" --defaults-file=/tmp/my_dev.cnf > /dev/null 2>&1 &
sleep 3

if [ -f "$SOCKET" ]; then
    echo "✅ MariaDB iniciado correctamente (puerto $PORT)"
    echo "   Para acceder: $MYSQL_DIR/bin/mysql -u root --socket=$SOCKET"
else
    echo "❌ Error al iniciar MariaDB. Revisa: $DATA_DIR/*.err"
fi
