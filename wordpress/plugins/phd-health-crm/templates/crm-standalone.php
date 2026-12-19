<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHD Teknoloji — Sağlık Turizmi CRM Sistemi | Right Choice Turkiye</title>
    <link rel="icon" type="image/png" href="<?php echo esc_url( home_url( '/wp-content/uploads/phd/phd-favicon.png' ) ); ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;color:#0f172a;">
<?php include PHD_CRM_DIR . 'templates/crm-app.php'; ?>
</body>
</html>
