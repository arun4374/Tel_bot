<?php
require_once 'db.php';

function isAdmin($userId) {
    return in_array($userId, ADMIN_IDS);
}

function getSecurityQuestion() {
    $db = getDbConnection();
    $stmt = $db->query("SELECT question FROM security_question LIMIT 1");
    return $stmt->fetchColumn();
}

function checkSecurityAnswer($answer) {
    $db = getDbConnection();
    $stmt = $db->prepare("SELECT answer FROM security_question LIMIT 1");
    $stmt->execute();
    $correct = $stmt->fetchColumn();
    return strtolower(trim($correct)) === strtolower(trim($answer));
}

function findStudentData($query, $isAdmin) {
    $db = getDbConnection();
    $stmt = $db->prepare("SELECT * FROM student WHERE name = :q OR reg_number = :q");
    $stmt->execute(['q' => $query]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$result) return "❌ No data found.";

    if (!$isAdmin) {
        return "✅ Match Found:\nName: {$result['name']}\nRegisterNO: {$result['registerNumber']}\nDate of Birth: {$result['dob']}\nPhone: {$result['mobileNumber']}\nGmail: {$result['emailId']}";
    } else {
        return "✅ Full Data:\n" . print_r($result, true);
    }
}