<?php
// Simple newsletter subscription endpoint
// This is a stub that just returns success - no actual email sending

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $email = $data['email'] ?? '';
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode([
            'success' => true,
            'message' => 'Thank you for subscribing to our newsletter!'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Please provide a valid email address.'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
}