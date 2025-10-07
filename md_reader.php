<?php
/**
 * Lecteur de fichiers Markdown
 * Liste et affiche les fichiers *.md du répertoire
 */

// Configuration
$md_directory = __DIR__;
$selected_file = isset($_GET['file']) ? $_GET['file'] : null;

// Fonction pour lister les fichiers .md
function listMarkdownFiles($directory) {
    $md_files = [];
    $files = scandir($directory);

    foreach ($files as $file) {
        if (pathinfo($file, PATHINFO_EXTENSION) === 'md') {
            $md_files[] = $file;
        }
    }

    sort($md_files);
    return $md_files;
}

// Fonction pour convertir Markdown en HTML (basique)
function markdownToHtml($markdown) {
    // Headers
    $html = preg_replace('/^######\s+(.+)$/m', '<h6>$1</h6>', $markdown);
    $html = preg_replace('/^#####\s+(.+)$/m', '<h5>$1</h5>', $html);
    $html = preg_replace('/^####\s+(.+)$/m', '<h4>$1</h4>', $html);
    $html = preg_replace('/^###\s+(.+)$/m', '<h3>$1</h3>', $html);
    $html = preg_replace('/^##\s+(.+)$/m', '<h2>$1</h2>', $html);
    $html = preg_replace('/^#\s+(.+)$/m', '<h1>$1</h1>', $html);

    // Bold
    $html = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $html);
    $html = preg_replace('/__(.+?)__/', '<strong>$1</strong>', $html);

    // Italic
    $html = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $html);
    $html = preg_replace('/_(.+?)_/', '<em>$1</em>', $html);

    // Links
    $html = preg_replace('/\[(.+?)\]\((.+?)\)/', '<a href="$2">$1</a>', $html);

    // Code blocks
    $html = preg_replace('/```(.+?)```/s', '<pre><code>$1</code></pre>', $html);
    $html = preg_replace('/`(.+?)`/', '<code>$1</code>', $html);

    // Lists
    $html = preg_replace('/^\*\s+(.+)$/m', '<li>$1</li>', $html);
    $html = preg_replace('/^-\s+(.+)$/m', '<li>$1</li>', $html);
    $html = preg_replace('/^(\d+)\.\s+(.+)$/m', '<li>$2</li>', $html);

    // Wrap consecutive <li> in <ul>
    $html = preg_replace('/(<li>.*<\/li>\n?)+/s', '<ul>$0</ul>', $html);

    // Line breaks
    $html = preg_replace('/\n\n/', '</p><p>', $html);
    $html = '<p>' . $html . '</p>';

    // Clean up empty paragraphs
    $html = preg_replace('/<p>\s*<\/p>/', '', $html);
    $html = preg_replace('/<p>(\s*<(?:h[1-6]|ul|pre)>)/s', '$1', $html);
    $html = preg_replace('/(<\/(?:h[1-6]|ul|pre)>\s*)<\/p>/s', '$1', $html);

    return $html;
}

// Récupérer la liste des fichiers
$md_files = listMarkdownFiles($md_directory);

// Lire le contenu du fichier sélectionné
$content = '';
$filename = '';
if ($selected_file && in_array($selected_file, $md_files)) {
    $filepath = $md_directory . '/' . $selected_file;
    if (file_exists($filepath)) {
        $content = file_get_contents($filepath);
        $filename = $selected_file;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lecteur Markdown</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            display: flex;
            height: 100vh;
            background-color: #f5f5f5;
        }

        .sidebar {
            width: 280px;
            background-color: #2c3e50;
            color: white;
            padding: 20px;
            overflow-y: auto;
        }

        .sidebar h2 {
            margin-bottom: 20px;
            font-size: 18px;
            border-bottom: 2px solid #34495e;
            padding-bottom: 10px;
        }

        .file-list {
            list-style: none;
        }

        .file-list li {
            margin-bottom: 8px;
        }

        .file-list a {
            display: block;
            padding: 10px;
            color: #ecf0f1;
            text-decoration: none;
            border-radius: 4px;
            transition: background-color 0.2s;
            word-wrap: break-word;
        }

        .file-list a:hover {
            background-color: #34495e;
        }

        .file-list a.active {
            background-color: #3498db;
        }

        .content {
            flex: 1;
            padding: 40px;
            overflow-y: auto;
            background-color: white;
        }

        .content-header {
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e0e0e0;
        }

        .content-header h1 {
            color: #2c3e50;
            font-size: 24px;
        }

        .markdown-content {
            max-width: 900px;
            line-height: 1.6;
            color: #333;
        }

        .markdown-content h1 {
            font-size: 2em;
            margin: 20px 0 15px;
            color: #2c3e50;
        }

        .markdown-content h2 {
            font-size: 1.75em;
            margin: 18px 0 12px;
            color: #34495e;
        }

        .markdown-content h3 {
            font-size: 1.5em;
            margin: 16px 0 10px;
            color: #34495e;
        }

        .markdown-content h4,
        .markdown-content h5,
        .markdown-content h6 {
            margin: 14px 0 8px;
            color: #34495e;
        }

        .markdown-content p {
            margin-bottom: 15px;
        }

        .markdown-content ul {
            margin: 15px 0;
            padding-left: 30px;
        }

        .markdown-content li {
            margin: 5px 0;
        }

        .markdown-content code {
            background-color: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
        }

        .markdown-content pre {
            background-color: #f4f4f4;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            margin: 15px 0;
        }

        .markdown-content pre code {
            background-color: transparent;
            padding: 0;
        }

        .markdown-content a {
            color: #3498db;
            text-decoration: none;
        }

        .markdown-content a:hover {
            text-decoration: underline;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .empty-state h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <h2>Fichiers Markdown</h2>
        <ul class="file-list">
            <?php if (empty($md_files)): ?>
                <li style="color: #95a5a6;">Aucun fichier .md trouvé</li>
            <?php else: ?>
                <?php foreach ($md_files as $file): ?>
                    <li>
                        <a href="?file=<?php echo urlencode($file); ?>"
                           class="<?php echo ($file === $selected_file) ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($file); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            <?php endif; ?>
        </ul>
    </aside>

    <main class="content">
        <?php if ($filename): ?>
            <div class="content-header">
                <h1><?php echo htmlspecialchars($filename); ?></h1>
            </div>
            <div class="markdown-content">
                <?php echo markdownToHtml($content); ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <h2>Bienvenue</h2>
                <p>Sélectionnez un fichier Markdown dans la barre latérale pour commencer.</p>
            </div>
        <?php endif; ?>
    </main>
</body>
</html>
