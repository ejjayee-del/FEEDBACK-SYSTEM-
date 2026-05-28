<?php
/**
 * html_head.php — Shared <head> snippet for all user-facing pages
 * Include this INSIDE your <head> tag (or use as reference for copy-paste)
 *
 * Usage:
 *   <?php include '../includes/html_head.php'; ?>
 *
 * OR copy-paste the meta/link/script lines into each page's <head>.
 */

/**
 * Returns the standard <head> contents as a string.
 * $title  – page title
 * $depth  – path depth from root, e.g. 1 for /user/, 2 for /user/subdir/
 */
function getHtmlHead(string $title, int $depth = 1): string {
    $prefix = str_repeat('../', $depth);
    return <<<HTML
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$title} – FeedbackHub</title>

  <!-- Nunito: warm, rounded, friendly sans-serif -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Stylesheet -->
  <link rel="stylesheet" href="{$prefix}assets/css/style.css">

  <!-- Anti-flash: apply saved theme before first paint -->
  <script>
    (function(){
      var t = localStorage.getItem('feedbackhub_theme') || 'light';
      document.documentElement.setAttribute('data-theme', t);
    })();
  </script>
HTML;
}
?>
