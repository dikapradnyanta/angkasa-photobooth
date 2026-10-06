#!/bin/bash
# ============================================================
# AngkasaBooth — GitHub Setup Script
# Jalankan script ini SATU KALI untuk push ke GitHub
# Usage: bash setup-github.sh <GITHUB_TOKEN>
# ============================================================

set -e

REPO_URL="https://github.com/dikapradnyanta/angkasa-photobooth.git"
TOKEN="${1:-}"

if [ -z "$TOKEN" ]; then
  echo "❌ Error: GitHub Personal Access Token diperlukan"
  echo ""
  echo "Cara mendapatkan token:"
  echo "  1. Buka https://github.com/settings/tokens/new"
  echo "  2. Pilih scope: 'repo' (full control)"
  echo "  3. Generate token"
  echo ""
  echo "Cara menjalankan:"
  echo "  bash setup-github.sh ghp_xxxxxxxxxxxxx"
  exit 1
fi

echo "🔧 Mengonfigurasi remote dengan HTTPS + token..."
git remote set-url origin "https://${TOKEN}@github.com/dikapradnyanta/angkasa-photobooth.git"

echo "⬆️  Push branch main..."
git push -u origin main

echo "⬆️  Push branch staging..."
git checkout staging
git push -u origin staging

echo "⬆️  Kembali ke main..."
git checkout main

echo ""
echo "✅ Berhasil! Repo sudah di-push ke GitHub"
echo "   https://github.com/dikapradnyanta/angkasa-photobooth"
echo ""
echo "📌 Langkah selanjutnya:"
echo "   1. Buka repo di GitHub"
echo "   2. Settings → Branches → Add branch protection rule:"
echo "      - Branch name: main → Enable: Require PR, Require CI, Restrict push"
echo "      - Branch name: staging → Enable: Require PR, Require CI"
echo "   3. Settings → Secrets → New repository secret:"
echo "      Tambahkan: STAGING_HOST, STAGING_USER, STAGING_SSH_KEY, STAGING_API_URL"
echo "   4. Update status task AB-55 di Notion ke 'Done'"
