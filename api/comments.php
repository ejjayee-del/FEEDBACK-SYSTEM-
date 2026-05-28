<?php
/**
 * api/comments.php
 * Handles: get_comments, add_comment, reply_comment
 */
require_once '../includes/api_auth.php';
require_once '../includes/helpers.php';
require_once __DIR__ . '/../database/database.php';

header('Content-Type: application/json');

$role = startApiSession();
$current_uid = getApiUserId();
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['success' => false, 'message' => 'Unknown action'];

if (!$role) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

switch ($action) {

    // ── GET COMMENTS ─────────────────────────────────────────────────────────
    case 'get_comments':
        $post_id = intval($_GET['post_id'] ?? 0);
        if ($post_id <= 0) {
            $response['message'] = 'Invalid post ID';
            break;
        }

        $stmt = $conn->prepare("
            SELECT c.comment_id, c.parent_comment_id, c.comment_text, c.is_anonymous,
                c.created_at, c.user_id, 
                u.username, u.anonymous_name, u.role, u.avatar
            FROM comments c
            JOIN users u ON c.user_id = u.user_id
            WHERE c.post_id = ?
            ORDER BY c.created_at ASC
        ");
        $stmt->bind_param('i', $post_id);
        $stmt->execute();
        $result = $stmt->get_result();

        $comments = [];
        while ($row = $result->fetch_assoc()) {
            $uid = (int)$row['user_id'];
            $isAdmin = ($row['role'] === 'admin');
            
            // Get display name
            if ($isAdmin) {
                $displayName = $row['username'];
            } else {
                $displayName = $row['is_anonymous'] ? $row['anonymous_name'] : $row['username'];
            }
            
            // Get badge for users (not for admin)
            $badge = null;
            if (!$isAdmin) {
                // Simple rank calculation
                $rankStmt = $conn->prepare("
                    SELECT COUNT(*) + 1 as rank 
                    FROM users 
                    WHERE total_comments > (SELECT total_comments FROM users WHERE user_id = ?)
                    AND role = 'user' AND status = 'active'
                ");
                $rankStmt->bind_param('i', $uid);
                $rankStmt->execute();
                $rankResult = $rankStmt->get_result();
                $rankRow = $rankResult->fetch_assoc();
                $rank = $rankRow['rank'] ?? 0;
                $rankStmt->close();
                
                if ($rank == 1) $badge = '🥇 Gold Contributor';
                elseif ($rank == 2) $badge = '🥈 Silver Contributor';
                elseif ($rank == 3) $badge = '🥉 Bronze Contributor';
                elseif ($rank <= 10) $badge = '⭐ Top 10 Commenter';
                elseif ($rank <= 50) $badge = '📝 Active Commenter';
                else $badge = null;
            }

            $avatarUrl = !empty($row['avatar']) ? getBaseUrl() . '/assets/uploads/avatars/' . $row['avatar'] : null;
            
            $comments[] = [
                'comment_id' => (int)$row['comment_id'],
                'parent_comment_id' => $row['parent_comment_id'] ? (int)$row['parent_comment_id'] : null,
                'text' => $row['comment_text'],
                'author' => $displayName,
                'username' => $row['username'],
                'is_anonymous' => (bool)$row['is_anonymous'],
                'is_admin' => $isAdmin,
                'is_owner' => ($uid === $current_uid),
                'created_at' => date('M d, Y h:i A', strtotime($row['created_at'])),
                'badge' => $badge,
                'avatar' => $avatarUrl,
            ];
        }
        $stmt->close();
        $response = ['success' => true, 'comments' => $comments];
        break;

    // ── ADD COMMENT ──────────────────────────────────────────────────────────
    case 'add_comment':
        if ($role !== 'user') {
            $response['message'] = 'Only students can post comments';
            break;
        }

        $post_id = intval($_POST['post_id'] ?? 0);
        $comment_text = sanitize($_POST['comment_text'] ?? '');
        $is_anon = ($_POST['is_anonymous'] ?? '1') == '1' ? 1 : 0;

        if ($post_id <= 0 || empty($comment_text)) {
            $response['message'] = 'Invalid input';
            break;
        }

        $ins = $conn->prepare("INSERT INTO comments (post_id, user_id, comment_text, is_anonymous) VALUES (?, ?, ?, ?)");
        $ins->bind_param('iisi', $post_id, $current_uid, $comment_text, $is_anon);
        
        if ($ins->execute()) {
            $new_id = (int)$conn->insert_id;
            $ins->close();
            
            // Update user's comment count
            $conn->query("UPDATE users SET total_comments = total_comments + 1 WHERE user_id = $current_uid");
            
            $response = ['success' => true, 'message' => 'Comment posted', 'comment_id' => $new_id];
        } else {
            $response['message'] = 'Failed to add comment: ' . $conn->error;
        }
        break;

    // ── REPLY TO COMMENT ─────────────────────────────────────────────────────
    case 'reply_comment':
        $post_id = intval($_POST['post_id'] ?? 0);
        $parent_id = intval($_POST['parent_comment_id'] ?? 0);
        $comment_text = sanitize($_POST['comment_text'] ?? '');
        $is_anon = ($role === 'admin') ? 0 : (($_POST['is_anonymous'] ?? '1') == '1' ? 1 : 0);

        if ($post_id <= 0 || $parent_id <= 0 || empty($comment_text)) {
            $response['message'] = 'Invalid input';
            break;
        }

        $ins = $conn->prepare("INSERT INTO comments (post_id, user_id, parent_comment_id, comment_text, is_anonymous) VALUES (?, ?, ?, ?, ?)");
        $ins->bind_param('iiisi', $post_id, $current_uid, $parent_id, $comment_text, $is_anon);
        
        if ($ins->execute()) {
            $new_id = (int)$conn->insert_id;
            $ins->close();
            
            if ($role === 'user') {
                $conn->query("UPDATE users SET total_comments = total_comments + 1 WHERE user_id = $current_uid");
            }
            
            $response = ['success' => true, 'message' => 'Reply posted', 'comment_id' => $new_id];
        } else {
            $response['message'] = 'Failed to post reply';
        }
        break;
}

echo json_encode($response);
?>