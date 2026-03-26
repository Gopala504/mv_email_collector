# MillionVerifier Bad & Junk Collector

This PHP + MySQL project uploads files to MillionVerifier Bulk API, checks processing status, downloads filtered results, and stores only bad/junk emails in MySQL.

## What this project does

- Uploads your CSV/TXT/XLS/XLSX file to MillionVerifier
- Saves MillionVerifier `file_id` in database
- Syncs file status from MillionVerifier
- Downloads only these statuses from the report:
  - `invalid`
  - `disposable`
  - `catch_all`
  - `unknown`
- Stores them into MySQL automatically
- Shows dashboard, files list, and stored results

## Category mapping

- **Bad**: `invalid`, `disposable`
- **Junk**: `catch_all`, `unknown`

## Official API basis

This project is built around MillionVerifier official Bulk API endpoints for file upload, file info, and download report. MillionVerifier documents the Bulk API at `https://developer.millionverifier.com/`, including the `upload`, `fileinfo`, and `download` endpoints and supported statuses `ok`, `catch_all`, `unknown`, `invalid`, and `disposable`. citeturn623000search0

## Setup steps

1. Copy `config/config.sample.php` to `config/config.php`
2. Put your:
   - database credentials
   - MillionVerifier API key
3. Import `sql/database.sql` into MySQL
4. Place folder inside `htdocs` or your server root
5. Open the project in browser

## Suggested local URL

```txt
http://localhost/mv_email_collector/
```

## Pages

- `index.php` - dashboard
- `upload.php` - upload file to MillionVerifier
- `files.php` - sync file statuses
- `file_details.php` - view one file and stored emails
- `results.php` - search/filter stored results
- `sync_all.php` - optional simple sync endpoint for all pending files

## Important notes

- MillionVerifier processing may take time depending on file size
- Click **Sync** on the files page after processing completes
- `sync_all.php` can be called manually or by cron job
- This project does **not** scrape the MillionVerifier website UI; it uses the official API, which is the stable integration path according to their docs. citeturn623000search0

## Minimum PHP extensions

- PDO
- PDO MySQL
- cURL

## Security suggestions before production

- Add login/authentication
- Restrict file uploads by size
- Validate server MIME types
- Move API key to environment variables
- Add CSRF protection
- Add pagination/export for large result sets
