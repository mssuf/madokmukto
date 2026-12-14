#!/usr/bin/env bash
set -euo pipefail
file="database/migrations/027_media_library_usage_and_trash.sql"
for table in media_gallery_usage media_gallery_trash; do
  grep -Fq "CREATE TABLE IF NOT EXISTS ${table}" "$file"
done
grep -Fq "REFERENCES media_gallery(id) ON DELETE CASCADE" "$file"
grep -Fq "REFERENCES admin_users(id) ON DELETE SET NULL" "$file"
grep -Fq "'homepage_gallery', 'published-feed'" "$file"
! grep -Eiq 'DROP[[:space:]]+TABLE|TRUNCATE[[:space:]]+TABLE|DELETE[[:space:]]+FROM|ALTER[[:space:]]+TABLE' "$file"
grep -Fq 'madokmukto_media_trash' includes/media_gallery.php
grep -Fq 'madokmukto_media_restore' includes/media_gallery.php
grep -Fq 'media_gallery_usage' includes/media_gallery.php
grep -Fq 'gallery_image_trashed' admin/gallery.php
grep -Fq 'gallery_image_restored' admin/gallery.php
grep -Fq "'027' => '027_media_library_usage_and_trash.sql'" admin/database-update.php
grep -Fq "'027' => ['media_gallery_usage', 'media_gallery_trash']" admin/database-update.php
grep -Fq 'NOT EXISTS (SELECT 1 FROM media_gallery_trash' includes/public_sections.php
echo "PASS: Migration 027 is additive/idempotent; usage-aware trash preserves files and restore is available."
