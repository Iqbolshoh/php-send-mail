# 📧 PHP Send Mail

![PHP](https://img.shields.io/badge/PHP-7.4+-777BB4?style=flat-square&logo=php&logoColor=white)
![PHPMailer](https://img.shields.io/badge/PHPMailer-7.5-777BB4?style=flat-square)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![SweetAlert2](https://img.shields.io/badge/SweetAlert2-11-F27474?style=flat-square)
![License](https://img.shields.io/badge/license-MIT-green?style=flat-square)

**PHP Send Mail** is a small web form that sends an e-mail through your own **SMTP server**. The page is plain **PHP** with a **Bootstrap 5** card; the form is posted with `fetch()` and **SweetAlert2** shows the result. On the server, **PHPMailer** builds and sends the message after CSRF, input and rate-limit checks. A `log` mail driver lets you try everything locally without sending a single real e-mail.

![PHP Send Mail form](./screenshots/form.webp)

## 📑 Table of Contents

- [Features](#-features)
- [Screenshots](#-screenshots)
- [Getting Started](#-getting-started)
- [Configuration](#%EF%B8%8F-configuration)
- [How It Works](#-how-it-works)
- [Project Structure](#-project-structure)
- [Tech Stack](#-tech-stack)
- [Contributing](#-contributing)
- [License](#-license)
- [Connect with Me](#-connect-with-me)

## ✨ Features

- 📨 **SMTP sending with PHPMailer** — port 465 uses implicit TLS (SMTPS), any other port (for example 587) uses STARTTLS.
- ⚡ **No page reload** — the form is sent with `fetch()`; a SweetAlert2 spinner shows while it works and a success or error dialog follows. The form is cleared after a successful send.
- 🔐 **CSRF protection** — one random token per session, checked with `hash_equals()`.
- ✅ **Server-side validation** — all three fields required, valid recipient address, length limits (e-mail 100, subject 100, message 1000 characters) enforced on the server and in the HTML.
- 🚦 **Per-IP rate limit** — 5 e-mails per hour by default (`MAIL_RATE_LIMIT` / `MAIL_RATE_WINDOW`), so the form can't be used as a spam relay.
- 🛡️ **Safe message body** — the HTML part is escaped (`<script>` arrives as text), the plain-text part carries the original message, the subject is kept on one line.
- 🙈 **No error leaks** — SMTP failures are written to the PHP error log; the visitor only sees "The e-mail could not be sent".
- 🔑 **Secrets outside the code** — SMTP settings come from environment variables or a git-ignored `config.local.php`.
- 🧪 **Log driver for testing** — `MAIL_DRIVER=log` writes the complete MIME message to `storage/mail.log` instead of sending it.
- 📱 **Responsive** — one centred card that fits phones and desktops; on short screens the page scrolls instead of cutting off the top.

## 📸 Screenshots

### 🖥️ Desktop

| Empty form | Filled in |
| :---: | :---: |
| ![Empty form](./screenshots/form.webp) | ![Filled form](./screenshots/filled.webp) |
| **E-mail sent** | **Rate limit reached** |
| ![Success dialog](./screenshots/sent.webp) | ![Too many requests dialog](./screenshots/rate-limited.webp) |

### 📱 Mobile

| Empty form | Filled in | E-mail sent |
| :---: | :---: | :---: |
| <img src="./screenshots/mobile-form.webp" alt="Mobile empty form" width="240"> | <img src="./screenshots/mobile-filled.webp" alt="Mobile filled form" width="240"> | <img src="./screenshots/mobile-sent.webp" alt="Mobile success dialog" width="240"> |

The screenshots were taken with `MAIL_DRIVER=log`, so no real e-mail was sent.

## 🚀 Getting Started

You need **PHP 7.4+** and **Composer**. Bootstrap and SweetAlert2 load from a CDN, so the browser needs internet access.

```bash
git clone https://github.com/Iqbolshoh/php-send-mail.git
cd php-send-mail
composer install
```

Try it without sending anything:

```bash
MAIL_DRIVER=log php -S 127.0.0.1:8000
```

Open <http://127.0.0.1:8000>, send the form and look at `storage/mail.log`.

To send real e-mails, configure your SMTP server (see below) and start the server without `MAIL_DRIVER=log`. On Apache or Nginx, put the folder in the web root and make sure the PHP user can write to `storage/`.

## ⚙️ Configuration

Every setting is read from an environment variable. If you prefer a file, copy `config.local.example.php` to `config.local.php` (git-ignored) and fill it in; environment variables win over the file.

| Variable | Default | Meaning |
| --- | --- | --- |
| `MAIL_DRIVER` | `smtp` | `smtp` sends the e-mail, `log` writes it to `storage/mail.log` |
| `SMTP_HOST` | `mail.example.com` | SMTP server address |
| `SMTP_USER` | *(empty)* | SMTP username; empty turns SMTP authentication off |
| `SMTP_PASS` | *(empty)* | SMTP password |
| `SMTP_PORT` | `465` | `465` = SMTPS, any other port = STARTTLS |
| `MAIL_FROM` | `no-reply@example.com` | Sender address (also used as Reply-To) |
| `MAIL_NAME` | `PHP Send Mail` | Sender name |
| `MAIL_RATE_LIMIT` | `5` | E-mails allowed per IP address per window; `0` turns the limit off |
| `MAIL_RATE_WINDOW` | `3600` | Window length in seconds |

Example `config.local.php`:

```php
<?php

return [
    'SMTP_HOST' => 'mail.yourdomain.com',
    'SMTP_USER' => 'info@yourdomain.com',
    'SMTP_PASS' => 'your-password',
    'SMTP_PORT' => 465,
    'MAIL_FROM' => 'info@yourdomain.com',
    'MAIL_NAME' => 'Your Name',
];
```

## 🔄 How It Works

1. `index.php` starts a session, creates a CSRF token once per session and renders the form.
2. On submit, JavaScript posts the form with `fetch('send-mail.php')` and shows a loading dialog.
3. `send-mail.php` answers only `POST`, then checks the CSRF token, the fields, their lengths, the e-mail format and the per-IP rate limit.
4. PHPMailer builds a UTF-8 message with an HTML part and a plain-text part and sends it over SMTP (or writes it to `storage/mail.log`).
5. The script answers JSON `{status, title, message}` with a matching HTTP status, and SweetAlert2 shows it.

| Case | HTTP status | Dialog |
| --- | --- | --- |
| Sent | 200 | Email Sent! |
| Not a POST request | 405 | Method Not Allowed |
| Missing or wrong CSRF token | 419 | Session Expired |
| Empty field, too long, invalid e-mail | 422 | Missing Data / Too Long / Email |
| Rate limit reached | 429 | Too Many Requests |
| SMTP failure | 502 | Failed to Send |

## 🗂 Project Structure

```text
php-send-mail/
├── index.php                  # The form page (Bootstrap card + fetch/SweetAlert2 script)
├── send-mail.php              # JSON endpoint: checks, rate limit, PHPMailer
├── config.php                 # Reads settings from env / config.local.php
├── config.local.example.php   # Template for your own config.local.php
├── composer.json / composer.lock
├── storage/                   # rate-limit.json and mail.log (git-ignored)
├── src/images/                # Logo and the old banner image
├── screenshots/               # Images used in this README
└── LICENSE
```

## 🛠 Tech Stack

- 🐘 **PHP** — form page and JSON endpoint, no framework, no database
- 📨 **PHPMailer 7.5** — MIME building and SMTP delivery
- 🅱️ **Bootstrap 5.3** — layout and form styles
- 🔔 **SweetAlert2 11** — loading, success and error dialogs
- 📦 **Composer** — dependency management

## 🤝 Contributing

Ideas that would fit well:

- 📎 file attachments with size and type checks;
- 🤖 a CAPTCHA or honeypot field;
- 👥 CC / BCC fields;
- 🌐 translated labels and messages.

1. Fork the repository.
2. Create a branch: `git checkout -b feature/my-idea`.
3. Commit your changes: `git commit -m "Add my idea"`.
4. Push the branch and open a pull request.

## 📄 License

This project is available under the [MIT License](./LICENSE).

## 📬 Connect with Me

💬 I love meeting new people and talking about tech, business and creative ideas. You can reach me on any of these platforms:

<div align="center">

[![Website](https://img.shields.io/badge/Website-4285F4?style=for-the-badge&logo=googlechrome&logoColor=white)](https://iqbolshoh.uz)
[![Gmail](https://img.shields.io/badge/Gmail-EA4335?style=for-the-badge&logo=gmail&logoColor=white)](mailto:iilhomjonov777@gmail.com)
[![GitHub](https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/iqbolshoh)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white)](https://linkedin.com/in/iqbolshoh)
[![Telegram](https://img.shields.io/badge/Telegram-26A5E4?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/+998997799333)
[![WhatsApp](https://img.shields.io/badge/WhatsApp-25D366?style=for-the-badge&logo=whatsapp&logoColor=white)](https://wa.me/998997799333)
[![Instagram](https://img.shields.io/badge/Instagram-E4405F?style=for-the-badge&logo=instagram&logoColor=white)](https://instagram.com/iqbolshoh.dev)
[![X](https://img.shields.io/badge/X-000000?style=for-the-badge&logo=x&logoColor=white)](https://x.com/iqbolshoh_dev)
[![YouTube](https://img.shields.io/badge/YouTube-FF0000?style=for-the-badge&logo=youtube&logoColor=white)](https://www.youtube.com/@iqbolshoh_dev)

</div>
