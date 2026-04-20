<?php
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function generateToken() {
    return bin2hex(random_bytes(32));
}

function getSustainabilityBadge($score) {
    if ($score >= 80) return '<span class="badge bg-success">Excellent 🌟</span>';
    if ($score >= 60) return '<span class="badge bg-info">Good 👍</span>';
    if ($score >= 40) return '<span class="badge bg-warning">Average ⚠️</span>';
    return '<span class="badge bg-danger">Poor ❌</span>';
}

function getScoreColor($score) {
    if ($score >= 80) return 'success';
    if ($score >= 60) return 'info';
    if ($score >= 40) return 'warning';
    return 'danger';
}
?>