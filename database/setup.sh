#!/bin/bash
# DB 처음 만들기 (한 번만) — root 는 여기서만 쓴다
#   1) bridge DB 생성, dbadmin 계정에 전체 권한 (phpMyAdmin·콘솔용)
#   2) 프로그램용 계정 bridge@localhost 생성 (데이터 읽기·쓰기만), 비밀번호는 storage/.db_password
#   3) dbadmin 계정으로 테이블 생성, 초기 데이터 입력
# 실행: ./database/setup.sh   (bridge-page-cms 폴더에서)

set -euo pipefail
cd "$(dirname "$0")/.."

DATA=~/Desktop/php_test_data
ROOT_PW_FILE="$DATA/.mysql_root_password"
DBADMIN_PW_FILE="$DATA/.mysql_dbadmin_password"

mkdir -p storage
if [ ! -s storage/.db_password ]; then
    openssl rand -hex 16 > storage/.db_password
    chmod 600 storage/.db_password
fi
APP_PW=$(cat storage/.db_password)

echo "1/3 DB·계정 만들기 (root)"
MYSQL_PWD="$(cat "$ROOT_PW_FILE")" mysql -uroot <<SQL
CREATE DATABASE IF NOT EXISTS bridge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON bridge.* TO 'dbadmin'@'localhost';
CREATE USER IF NOT EXISTS 'bridge'@'localhost' IDENTIFIED BY '${APP_PW}';
ALTER USER 'bridge'@'localhost' IDENTIFIED BY '${APP_PW}';
GRANT SELECT, INSERT, UPDATE, DELETE ON bridge.* TO 'bridge'@'localhost';
SQL

echo "2/3 테이블 만들기 (dbadmin)"
MYSQL_PWD="$(cat "$DBADMIN_PW_FILE")" mysql -udbadmin bridge < database/schema.sql

echo "3/3 초기 데이터"
php database/seed.php

echo "완료. ./start.sh 로 실행하세요."
