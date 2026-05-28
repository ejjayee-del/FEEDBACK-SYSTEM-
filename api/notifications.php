<?php
require_once '../includes/api_auth.php';
require_once '../includes/helpers.php';
require_once __DIR__ . '/../database/database.php';

header('Content-Type: application/json');
$role        = startApiSession();
$current_uid = getApiUserId();
if (!$role) { echo json_encode(['success'=>false,'message'=>'Not logged in']); exit(); }

$action   = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['success'=>false,'message'=>'Unknown action'];

switch ($action) {
    case 'get_notifications':
        $stmt = $conn->prepare("
            SELECT n.notification_id, n.type, n.is_read, n.created_at,
                   n.post_id, n.comment_id,
                   p.title AS post_title,
                   u.anonymous_name AS actor_name
            FROM notifications n
            JOIN posts p ON p.post_id = n.post_id
            JOIN users u ON u.user_id = n.actor_id
            WHERE n.user_id = ?
            ORDER BY n.created_at DESC
            LIMIT 20
        ");
        $stmt->bind_param('i', $current_uid);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // Mark all as read
        $conn->query("UPDATE notifications SET is_read=1 WHERE user_id=$current_uid AND is_read=0");

        $response = ['success'=>true, 'notifications'=>array_map(function($r){
            return [
                'id'         => $r['notification_id'],
                'type'       => $r['type'],
                'is_read'    => (bool)$r['is_read'],
                'post_title' => $r['post_title'],
                'actor'      => $r['actor_name'],
                'post_id'    => $r['post_id'],
                'created_at' => date('M d, h:i A', strtotime($r['created_at'])),
            ];
        }, $rows)];
        break;

    case 'get_unread_count':
        $response = ['success'=>true, 'count'=>getUnreadNotificationCount($current_uid, $conn)];
        break;
}
echo json_encode($response);
?>
