# Next Task

Deploy and verify this integration commit on the existing cPanel Laravel installation:

1. Back up `/home/guidurkp/public_html/laravel` and its MySQL database.
2. Deploy only the committed integration files to that existing project root.
3. Run `composer install --no-dev --optimize-autoloader` so the locked Spatie permission package is present.
4. Review all pending migrations, then run `php artisan migrate --force`. This includes the preview-limit migration plus the two migrations already pending in the production baseline.
5. Run `php artisan optimize:clear`, then rebuild the production caches after confirming `.env` uses `APP_ENV=production` and `APP_DEBUG=false`.
6. Smoke-test login, forgot/reset password email delivery, Content Center filters, Data Management counts, each preview viewer, existing paid-content access, imports, and the admin sidebar.
7. Do not run “Clear Demo Data” until a fresh database backup has been verified and its detected counts have been reviewed.

Do not add another content-management, import, authentication, or viewer module; these integrations now exist.
