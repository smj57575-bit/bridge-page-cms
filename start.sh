#!/bin/bash
# 로컬 서버 켜기 — 브릿지페이지 + 관리자 (PHP 내장 서버, 포트 8200)
# 실행: ./start.sh   /   끄기: Ctrl + C
cd "$(dirname "$0")"
PORT=${PORT:-8200}

echo ""
echo "  브릿지페이지  http://localhost:$PORT/?product=e-cancer&stage=cancer-1"
echo "  관리자        http://localhost:$PORT/admin/   (admin / admin1234)"
echo "  phpMyAdmin    http://localhost:8090/          (dbadmin 계정 → bridge DB)"
echo ""
exec php -S localhost:$PORT -t public public/router.php
