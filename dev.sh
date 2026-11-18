#!/usr/bin/env bash
# ============================================================
# AngkasaBooth — Helper Script
# Perintah umum untuk development sehari-hari
# ============================================================

set -e

COMPOSE_CMD="docker compose"
APP_SERVICE="app"

case "$1" in

  # ─── Start / Stop ───────────────────────────────────────
  up)
    echo "🚀 Starting AngkasaBooth (dev)..."
    $COMPOSE_CMD up -d
    echo "✅ App running at http://localhost:8000"
    echo "   Health: http://localhost:8000/api/health"
    ;;

  down)
    echo "🛑 Stopping containers..."
    $COMPOSE_CMD down
    ;;

  restart)
    $COMPOSE_CMD restart
    ;;

  # ─── Laravel Artisan ────────────────────────────────────
  artisan)
    shift
    $COMPOSE_CMD exec $APP_SERVICE php artisan "$@"
    ;;

  tinker)
    $COMPOSE_CMD exec $APP_SERVICE php artisan tinker
    ;;

  # ─── Testing ────────────────────────────────────────────
  test)
    shift
    $COMPOSE_CMD exec $APP_SERVICE php artisan test "$@"
    ;;

  test-coverage)
    $COMPOSE_CMD exec $APP_SERVICE php artisan test --coverage --min=70
    ;;

  # ─── Linting ────────────────────────────────────────────
  pint)
    $COMPOSE_CMD exec $APP_SERVICE ./vendor/bin/pint
    ;;

  pint-check)
    $COMPOSE_CMD exec $APP_SERVICE ./vendor/bin/pint --test
    ;;

  # ─── Composer ───────────────────────────────────────────
  composer)
    shift
    $COMPOSE_CMD exec $APP_SERVICE composer "$@"
    ;;

  # ─── Logs ───────────────────────────────────────────────
  logs)
    $COMPOSE_CMD logs -f
    ;;

  logs-app)
    $COMPOSE_CMD logs -f $APP_SERVICE
    ;;

  # ─── Shell ──────────────────────────────────────────────
  shell)
    $COMPOSE_CMD exec $APP_SERVICE sh
    ;;

  # ─── Setup Awal ─────────────────────────────────────────
  setup)
    echo "📋 Setup environment awal..."
    if [ ! -f backend/.env ]; then
      cp backend/.env.example backend/.env
      echo "✅ .env dibuat dari .env.example"
      echo "⚠️  Jangan lupa isi MONGODB_URI, CLOUDINARY_*, MIDTRANS_* di backend/.env"
    else
      echo "ℹ️  .env sudah ada, skip."
    fi

    echo "🔨 Building Docker containers..."
    $COMPOSE_CMD build

    echo "🚀 Starting containers..."
    $COMPOSE_CMD up -d

    echo "🔑 Generating app key..."
    $COMPOSE_CMD exec $APP_SERVICE php artisan key:generate
    $COMPOSE_CMD up -d

    echo ""
    echo "✅ Setup selesai!"
    echo "   App: http://localhost:8000"
    echo "   Health: http://localhost:8000/api/health"
    ;;

  *)
    echo "AngkasaBooth Dev Helper"
    echo ""
    echo "Usage: ./dev.sh <command>"
    echo ""
    echo "Commands:"
    echo "  setup          Setup awal (build + up + key:generate)"
    echo "  up             Start containers"
    echo "  down           Stop containers"
    echo "  restart        Restart containers"
    echo "  artisan [...]  Jalankan php artisan"
    echo "  tinker         Laravel Tinker"
    echo "  test [...]     Jalankan PHPUnit"
    echo "  test-coverage  Test dengan coverage report"
    echo "  pint           Fix code style (Laravel Pint)"
    echo "  pint-check     Cek code style tanpa fix"
    echo "  composer [...]  Jalankan composer"
    echo "  logs           Lihat semua logs"
    echo "  logs-app       Lihat logs app saja"
    echo "  shell          Masuk ke container shell"
    ;;
esac
