<?php
session_start();
// One token per session, so several open tabs keep working.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Send Mail</title>
    <link rel="icon" href="https://iqbolshoh.uz/favicon.ico" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
</head>

<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 py-4">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow p-4">
                    <div class="text-center">
                        <a href="https://iqbolshoh.uz" target="_blank">
                            <img src="./src/images/logo.svg" alt="PHP Send Mail logo" style="width: 120px;">
                        </a>
                    </div>
                    <h3 class="text-center">📧 Send Email</h3>
                    <form id="emailForm">
                        <div class="mb-3">
                            <label class="form-label" for="mail_to">Mail to</label>
                            <input type="email" id="mail_to" name="mail_to" class="form-control" required maxlength="100">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="subject">Subject</label>
                            <input type="text" id="subject" name="subject" class="form-control" required maxlength="100">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="message">Message</label>
                            <textarea id="message" name="message" class="form-control" rows="5" required maxlength="1000"></textarea>
                        </div>

                        <div class="mb-3">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Send Email</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById("emailForm").addEventListener("submit", function (event) {
            event.preventDefault();

            Swal.fire({
                title: 'Please wait...',
                text: 'Your message is being sent',
                allowOutsideClick: false,
                backdrop: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('send-mail.php', {
                method: 'POST',
                body: new FormData(this),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(response => response.json().catch(() => { throw new Error('HTTP ' + response.status); }))
                .then(data => {
                    Swal.fire({
                        icon: data.status === 'success' ? 'success' : 'error',
                        title: data.title,
                        text: data.message,
                        backdrop: false
                    });

                    if (data.status === 'success') {
                        document.getElementById("emailForm").reset();
                    }
                })
                .catch(error => {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'There was a problem sending the message. Please try again!',
                        backdrop: false
                    });
                    console.error('Error:', error);
                });
        });
    </script>

</body>

</html>