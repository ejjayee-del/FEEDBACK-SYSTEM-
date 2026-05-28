<?php
/**
 * helpers.php – shared utility functions
 * Included by every page via session files.
 */

if (!function_exists('sanitize')) {
    function sanitize($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
}

// ── Base URL ──────────────────────────────────────────────────────────────────
function getBaseUrl() { return '/feedback_system'; }

// ── Profanity filter ──────────────────────────────────────────────────────────
function containsProfanity(string $text, mysqli $conn): bool {
    $result = $conn->query("SELECT word FROM profanity_list");
    if (!$result) {
        return false;
    }
    while ($row = $result->fetch_assoc()) {
        if (stripos($text, $row['word']) !== false) return true;
    }
    return false;
}

// ── Badge helper ──────────────────────────────────────────────────────────────
/**
 * Returns badge metadata array for a given overall rank (1-based).
 * Returns null if rank > 100 or null.
 */
function getBadgeForRank(?int $rank): ?array {
    if ($rank === null || $rank < 1) return null;
    if ($rank === 1)              return ['name' => '🥇 Gold',    'bg' => '#FFD700', 'color' => '#000000'];
    if ($rank === 2)              return ['name' => '🥈 Silver',  'bg' => '#C0C0C0', 'color' => '#000000'];
    if ($rank === 3)              return ['name' => '🥉 Bronze',  'bg' => '#CD7F32', 'color' => '#FFFFFF'];
    if ($rank <= 10)              return ['name' => '💎 Platinum','bg' => '#E5E4E2', 'color' => '#000000'];
    if ($rank <= 20)              return ['name' => '🔵 Tier Blue','bg'=> '#E7F3FF', 'color' => '#1877F2'];
    if ($rank <= 100)             return ['name' => '🟢 Rising',  'bg' => '#E6F4EA', 'color' => '#137333'];
    return null;
}

/**
 * HTML pill for a badge. Returns empty string if no badge.
 */
function renderBadgePill(?array $badge, string $extraStyle = ''): string {
    if (!$badge) return '';
    $bg    = htmlspecialchars($badge['bg']);
    $color = htmlspecialchars($badge['color']);
    $name  = htmlspecialchars($badge['name']);
    return "<span class=\"rank-badge\" style=\"background:{$bg};color:{$color};{$extraStyle}\">{$name}</span>";
}

// ── Get user rank ─────────────────────────────────────────────────────────────
function getUserRank(int $userId, mysqli $conn): ?int {
    $stmt = $conn->prepare("
        SELECT overall_rank FROM (
            SELECT user_id,
                   RANK() OVER (ORDER BY total_comments DESC) AS overall_rank
            FROM users
            WHERE role='user' AND status='active'
        ) ranked
        WHERE user_id = ?
    ");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ? (int)$row['overall_rank'] : null;
}

// ── Personal analytics ────────────────────────────────────────────────────────
/**
 * Returns up to $limit categories a user has commented on most.
 * Each row: category_id, name, icon, comment_count
 */
function getUserCategoryBreakdown(int $userId, mysqli $conn, int $limit = 5): array {
    $stmt = $conn->prepare("
        SELECT c.category_id, c.name, c.icon, ucs.comment_count
        FROM user_category_stats ucs
        JOIN categories c ON c.category_id = ucs.category_id
        WHERE ucs.user_id = ? AND ucs.comment_count > 0
        ORDER BY ucs.comment_count DESC
        LIMIT ?
    ");
    $stmt->bind_param('ii', $userId, $limit);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

// ── Increment category stats after a comment ─────────────────────────────────
function incrementCategoryStats(int $userId, int $postId, mysqli $conn): void {
    // Get categories of this post
    $stmt = $conn->prepare("SELECT category_id FROM post_categories WHERE post_id = ?");
    $stmt->bind_param('i', $postId);
    $stmt->execute();
    $cats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($cats as $cat) {
        $cid = (int)$cat['category_id'];
        $ins = $conn->prepare("
            INSERT INTO user_category_stats (user_id, category_id, comment_count)
            VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE comment_count = comment_count + 1
        ");
        $ins->bind_param('ii', $userId, $cid);
        $ins->execute();
        $ins->close();
    }
}

// ── Notifications helper ──────────────────────────────────────────────────────
function createNotification(int $recipientId, int $actorId, string $type, int $postId, ?int $commentId, mysqli $conn): void {
    if ($recipientId === $actorId) return; // don't notify yourself
    $stmt = $conn->prepare("
        INSERT INTO notifications (user_id, actor_id, type, post_id, comment_id)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->bind_param('iisii', $recipientId, $actorId, $type, $postId, $commentId);
    $stmt->execute();
    $stmt->close();
}

function getUnreadNotificationCount(int $userId, mysqli $conn): int {
    $stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return (int)($row['cnt'] ?? 0);
}
?>
