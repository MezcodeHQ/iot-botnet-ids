# IoT Botnet IDS — Render Edition

## Deploy
1. Push this entire folder to a GitHub repository.
2. In Render, choose **New > Blueprint** and select the repository. `render.yaml` creates the Docker web service and PostgreSQL database.
3. After creation, open the database and run `sql/schema.sql` using a PostgreSQL client/admin tool.
4. In the Web Service > Environment, copy the generated `DEVICE_API_KEY`. Put the same value in the ESP32 sketch.
5. Open `/api/health.php`; it must return `"database":"connected"`.
6. Open the root URL for the dashboard.

## ESP32
Change `RENDER_BASE_URL` in `arduino/ESP32_Render_Gateway.ino` to your real `https://....onrender.com` URL and set `API_KEY` to the same Render environment variable.

## Free tier note
Render free web services sleep after 15 minutes idle and wake on the next inbound request. Free PostgreSQL expires after 30 days according to Render's current free-tier documentation. Recreate/migrate the DB if using the free tier beyond that period.
