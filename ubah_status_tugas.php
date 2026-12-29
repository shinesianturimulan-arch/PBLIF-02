<?php
// ubah_status_tugas.php - centang di Dashboard: ubah status tugas (Selesai <-> Dikerjakan)
require __DIR__ . '/fungsi.php';
require_login();
header('Content-Type: application/json; charset=utf-8');

$in = json_decode(file_get_contents('php://input'), true) ?: [];
$id = (int)($in['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $id <= 0) { http_response_code(422); echo json_encode(['ok' => false]); exit; }

$status = !empty($in['selesai']) ? 'Selesai' : 'Dikerjakan';
try {
    jalankan($koneksi, "UPDATE tugas SET status = ? WHERE id_tugas = ? AND id_user = ?", [$status, $id, user_id()]);
    echo json_encode(['ok' => true, 'status' => $status, 'kelas' => kelas_status($status)]);
} catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode(['ok' => false]);
}
