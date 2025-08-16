<?php
require_once '../db.php';
header('Content-Type: application/json');

$tender_id = isset($_GET['tender_id']) ? (int)$_GET['tender_id'] : 0;
if ($tender_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid tender ID.']);
    exit;
}

$stmt = $pdo->prepare("SELECT t.*, u.name as created_by_name FROM tenders t JOIN users u ON t.created_by = u.id WHERE t.id = ? AND t.deadline >= CURDATE()");
$stmt->execute([$tender_id]);
$tender = $stmt->fetch();

if (!$tender) {
    echo json_encode(['success' => false, 'error' => 'Tender not found or deadline has passed.']);
    exit;
}

// Format deadline for display
$tender['deadline'] = date('M d, Y H:i', strtotime($tender['deadline']));

// Only return necessary fields
$response = [
    'id' => $tender['id'],
    'title' => $tender['title'],
    'description' => $tender['description'],
    'budget' => $tender['budget'],
    'deadline' => $tender['deadline'],
    'category' => $tender['category'],
    'created_by_name' => $tender['created_by_name']
];

echo json_encode(['success' => true, 'tender' => $response]);

