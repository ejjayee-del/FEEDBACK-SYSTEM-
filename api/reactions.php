<?php
require_once '../includes/api_auth.php';
require_once __DIR__ . '/../database/database.php';

header('Content-Type: application/json');

$role        = startApiSession();
$current_uid = getApiUserId();

if (!$role) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit(); }

$action   = $_POST['action'] ?? '';
$response = ['success'=>false,'message'=>'Unknown action'];

switch ($action) {
    case 'react':
        if ($role !== 'user') { $response['message']='Only users can react'; break; }
        $post_id       = intval($_POST['post_id'] ?? 0);
        $reaction_type = in_array($_POST['reaction_type'] ?? '', ['like','dislike']) ? $_POST['reaction_type'] : '';
        if ($post_id <= 0 || empty($reaction_type)) { $response['message']='Invalid input'; break; }

        // Check existing
        $chk = $conn->prepare("SELECT reaction_id, reaction_type FROM reactions WHERE post_id=? AND user_id=?");
        $chk->bind_param('ii', $post_id, $current_uid);
        $chk->execute();
        $existing = $chk->get_result()->fetch_assoc();
        $chk->close();

        if ($existing) {
            if ($existing['reaction_type'] === $reaction_type) {
                // Toggle off
                $del = $conn->prepare("DELETE FROM reactions WHERE reaction_id=?");
                $del->bind_param('i', $existing['reaction_id']); $del->execute(); $del->close();
                $response = ['success'=>true,'toggled'=>'off'];
            } else {
                // Switch
                $upd = $conn->prepare("UPDATE reactions SET reaction_type=? WHERE reaction_id=?");
                $upd->bind_param('si', $reaction_type, $existing['reaction_id']); $upd->execute(); $upd->close();
                $response = ['success'=>true,'toggled'=>'switched'];
            }
        } else {
            $ins = $conn->prepare("INSERT INTO reactions (post_id, user_id, reaction_type) VALUES (?,?,?)");
            $ins->bind_param('iis', $post_id, $current_uid, $reaction_type); $ins->execute(); $ins->close();
            $response = ['success'=>true,'toggled'=>'on'];
        }

        // Return fresh counts
        $cnt = $conn->prepare("SELECT
            SUM(reaction_type='like') AS likes,
            SUM(reaction_type='dislike') AS dislikes
            FROM reactions WHERE post_id=?");
        $cnt->bind_param('i', $post_id); $cnt->execute();
        $counts = $cnt->get_result()->fetch_assoc(); $cnt->close();
        $response['likes']    = (int)$counts['likes'];
        $response['dislikes'] = (int)$counts['dislikes'];
        break;
}
echo json_encode($response);
?>
