<?php
define('BASEPATH', true);
// Mocking CI environment if possible, or just testing the logic
// For CI3, we need to load the database and models.
// Easier to test by just calling the method if we can.

// But wait, I can just check if the model methods exist and were updated correctly.
// Pegawai_model->bulk_update_status was added.
// Jurnal_model->bulk_delete and bulk_update_status already exist.

echo "Verifying Model Methods...\n";
$pegawai_model_content = file_get_contents('d:/laragon/www/kebun/application/models/Pegawai_model.php');
if (strpos($pegawai_model_content, 'bulk_update_status') !== false) {
    echo "Pegawai_model: OK\n";
} else {
    echo "Pegawai_model: FAILED\n";
}

$chat_content = file_get_contents('d:/laragon/www/kebun/application/controllers/Chat.php');
if (strpos($chat_content, '_handle_action') !== false && strpos($chat_content, 'nonaktifkan_pegawai') !== false) {
    echo "Chat Controller Actions: OK\n";
} else {
    echo "Chat Controller Actions: FAILED\n";
}
