# Miko R. Zamora — Portfolio

- `index.html`: the static page hosted on Vercel
- `portfolio.php`: the same page, filled from the database
- `admin/`: the CMS
- `api/`: the REST API
- `postman/`: a Postman collection for the API

The CMS and API need PHP 8.2 and MySQL/MariaDB, so they run on XAMPP or a PHP host, not on Vercel. Editing content in the CMS changes `portfolio.php` and the API. It does not change `index.html`.

## Setup (XAMPP)

1. Copy this folder to `C:\xampp\htdocs\PortfolioM`.
2. Start Apache and MySQL in the XAMPP control panel.
3. In phpMyAdmin, import `database/schema.sql`, then `database/seed.sql`. Import the seed only once, because running it again duplicates some entries.
4. Open <http://localhost/PortfolioM/admin/login.php> and log in with `admin` / `password`.
5. Change the password under **Account**.

The database connection defaults to XAMPP's (`root`, no password). To use another one, set the `DB_HOST`, `DB_NAME`, `DB_USER` and `DB_PASS` environment variables.

## Using the API in Postman

1. In Postman, choose **Import** and select `postman/Portfolio-API.postman_collection.json`.
2. Open the collection's **Variables** tab. Check `base_url` (`http://localhost/PortfolioM/api`) and set `admin_password` to your password.
3. Send **Auth > Log in**. It saves the token, and the other requests use it.

To test everything, run the whole collection. It deletes the sample entries it creates.

## API reference

| Path | Public | With a token |
| --- | --- | --- |
| `/auth/login` | `POST` | |
| `/auth/logout` | | `POST` |
| `/profile` | `GET` | `PUT`, `PATCH` |
| `/projects`, `/skills`, `/experiences`, `/education`, `/certifications` | `GET` | `POST` |
| `/projects/{id}` and the same for the others | `GET` | `PUT`, `PATCH`, `DELETE` |
| `/messages` | `POST` | `GET` |
| `/messages/{id}` | | `GET`, `PATCH` (`is_read` only), `DELETE` |

- Send bodies as JSON. Send the token as `Authorization: Bearer <token>`. It lasts 8 hours.
- `PUT` replaces the whole entry. `PATCH` changes only the fields you send.
- Projects also accept `skill_ids` (`[1, 9]`) and `highlights` (`[{"label": "...", "details": "..."}]`).
- Success returns `{"data": ...}`. `DELETE` and logout return an empty 204.
- Errors return `{"error": {"message": "...", "fields": {...}}}`. `fields` appears when specific fields are invalid.
- Without a token, the API leaves out your phone, your second email and any project not shown on the portfolio.
- After 10 failed logins or 5 messages from one IP address, the API answers 429 for up to 15 minutes.
