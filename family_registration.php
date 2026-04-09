<?php
header('Content-Type: application/json');
require_once __DIR__ . '/db.php';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name     = $_POST['full_name'] ?? '';
    $email         = $_POST['email'] ?? '';
    $password      = $_POST['password'] ?? ''; 
    $resident_search_name = $_POST['resident_name'] ?? ''; 
    $relationship  = $_POST['relationship'] ?? '';
    $photo_name    = 'default.png';

    try {
        $db->beginTransaction();

        // 1. Join residents with users to find ID by the name stored in the users table
        $res_sql = "SELECT r.resident_id 
                    FROM residents r
                    JOIN users u ON r.user_id = u.user_id
                    WHERE u.full_name = ? LIMIT 1";
        
        $res_st = $db->prepare($res_sql);
        $res_st->execute([$resident_search_name]);
        $resident = $res_st->fetch();

        if (!$resident) {
            throw new Exception("No resident found with the name '$resident_search_name'.");
        }
        $resident_id = $resident['resident_id'];

        // 2. Handle Photo Upload
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === 0) {
            $upload_dir = '../uploads/profiles/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
            $photo_name = uniqid('profile_') . '.' . $ext;
            move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_dir . $photo_name);
        }

        // 3. Create User Account for the family member
        $user_sql = "INSERT INTO users (full_name, email, password_hash, role, profile_picture) VALUES (?, ?, ?, 'FAMILY', ?)";
        $user_st = $db->prepare($user_sql);
        $user_st->execute([$full_name, $email, $password, $photo_name]);
        $new_user_id = $db->lastInsertId();

        // 4. Create the Link in family_links
        $link_sql = "INSERT INTO family_links (family_user_id, resident_id, relationship, account_status, requested_at) 
                     VALUES (?, ?, ?, 'PENDING', NOW())";
        $link_st = $db->prepare($link_sql);
        $link_st->execute([$new_user_id, $resident_id, $relationship]);

        $db->commit();
        echo json_encode(["status" => "success", "message" => "Request sent for $resident_search_name!"]);

    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
}