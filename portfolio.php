<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/content.php';
require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();

// Handle contact form submission
$contactSuccess = '';
$contactError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_message') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $contactError = 'Invalid session token. Please refresh and try again.';
    } elseif (rate_limited($pdo, 'message', MAX_MESSAGES)) {
        $contactError = 'Too many messages. Please try again in ' . RATE_WINDOW_MINUTES . ' minutes.';
    } else {
        $input = array_intersect_key($_POST, array_flip(['sender_name', 'sender_email', 'subject', 'message']));
        try {
            content_save($pdo, 'messages', null, $input, 'create');
            rate_record($pdo, 'message');
            $contactSuccess = 'Message sent! Thanks for reaching out.';
        } catch (ContentError $e) {
            $labels = content_resources()['messages']['fields'];
            foreach ($e->fields as $name => $problem) {
                $contactError .= "{$labels[$name]['label']}: {$problem} ";
            }
        }
    }
}

$profile = $pdo->query('SELECT * FROM profile WHERE id = 1')->fetch() ?: [];
$projects = $pdo->query('SELECT * FROM projects WHERE is_featured = 1 ORDER BY sort_order ASC, id ASC')->fetchAll();

// Fetch skills & highlights per project
$skillsByProject = [];
$psRows = $pdo->query('SELECT ps.project_id, s.name FROM project_skills ps JOIN skills s ON s.id = ps.skill_id ORDER BY s.sort_order ASC')->fetchAll();
foreach ($psRows as $r) {
    $skillsByProject[$r['project_id']][] = $r['name'];
}

$highlightsByProject = [];
$hlRows = $pdo->query('SELECT project_id, label, details FROM project_highlights ORDER BY sort_order ASC')->fetchAll();
foreach ($hlRows as $r) {
    $highlightsByProject[$r['project_id']][] = ['label' => $r['label'], 'details' => $r['details']];
}

// Group skills by category (2x2)
$skillGroups = [];
foreach ($pdo->query('SELECT name, category FROM skills ORDER BY sort_order ASC, id ASC')->fetchAll() as $s) {
    $skillGroups[$s['category']][] = $s['name'];
}

$experiences = $pdo->query('SELECT * FROM experiences ORDER BY sort_order ASC, id ASC')->fetchAll();
$education = $pdo->query('SELECT * FROM education ORDER BY sort_order ASC, id ASC')->fetchAll();
$certifications = $pdo->query('SELECT * FROM certifications ORDER BY sort_order ASC, id ASC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($profile['full_name'] ?? 'Miko R. Zamora') ?> — Portfolio</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body id="top">

<header class="site-header">
  <div class="container nav-inner">
    <a href="#top" class="brand"><?= e($profile['full_name'] ?? 'Miko R. Zamora') ?></a>
    <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">☰</button>
    <ul class="nav-links" id="navLinks">
      <li><a href="#projects">Projects</a></li>
      <li><a href="#skills">Skills</a></li>
      <li><a href="#about">About</a></li>
      <li><a href="#experience">Experience</a></li>
      <li><a href="#contact">Contact</a></li>
    </ul>
  </div>
</header>

<main>
  <!-- 1. HERO -->
  <section class="hero">
    <div class="container hero-grid">
      <div>
        <span class="section-label">BS Computer Science · <?= e($profile['location'] ?? 'Zamboanga City') ?></span>
        <h1><?= e($profile['headline'] ?? 'I build web systems that replace manual work.') ?></h1>
        <p class="hero-bio"><?= e($profile['bio_short'] ?? '') ?></p>
        <div class="hero-actions">
          <a href="#projects" class="btn btn-primary">View Projects</a>
          <a href="#contact" class="btn btn-outline">Get in Touch</a>
        </div>
      </div>
      <?php if (!empty($profile['photo_url'])): ?>
        <div class="hero-photo-wrap">
          <img src="<?= e($profile['photo_url']) ?>" alt="<?= e($profile['full_name']) ?>" class="hero-photo">
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- 2. FEATURED PROJECTS -->
  <section id="projects">
    <div class="container">
      <span class="section-label">01 · Selected Work</span>
      <h2 class="section-title">Featured Projects</h2>
      <div class="projects-grid">
        <?php foreach ($projects as $p):
          $pSkills = $skillsByProject[$p['id']] ?? [];
          $pHighlights = $highlightsByProject[$p['id']] ?? [];
          $modalPayload = json_encode([
              'title' => $p['title'],
              'role' => $p['role'],
              'period_label' => $p['period_label'],
              'description' => $p['description'],
              'summary' => $p['summary'],
              'highlights' => $pHighlights,
          ], JSON_UNESCAPED_UNICODE);
        ?>
          <article class="card">
            <div>
              <div class="card-top">
                <h3><?= e($p['title']) ?></h3>
                <span class="status-badge"><?= e(str_replace('_', ' ', $p['status'])) ?></span>
              </div>
              <div class="project-role"><?= e($p['role']) ?><?= !empty($p['period_label']) ? ' · ' . e($p['period_label']) : '' ?></div>
              <p class="project-summary"><?= e($p['summary']) ?></p>
              <?php if ($pSkills): ?>
                <div class="tag-list">
                  <?php foreach (array_slice($pSkills, 0, 5) as $skillName): ?>
                    <span class="tag"><?= e($skillName) ?></span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
            <div class="card-links">
              <button type="button" class="link-btn" data-project-json="<?= e($modalPayload) ?>">View Details →</button>
              <?php if (!empty($p['repo_url'])): ?>
                <a href="<?= e($p['repo_url']) ?>" target="_blank" rel="noopener">GitHub</a>
              <?php endif; ?>
              <?php if (!empty($p['live_url'])): ?>
                <a href="<?= e($p['live_url']) ?>" target="_blank" rel="noopener">Live Demo</a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 3. SKILLS (2x2) -->
  <section id="skills">
    <div class="container">
      <span class="section-label">02 · Capabilities</span>
      <h2 class="section-title">Skills &amp; Stack</h2>
      <div class="skills-grid">
        <?php foreach ($skillGroups as $category => $items): ?>
          <div class="card skill-group">
            <h3><?= e($category) ?></h3>
            <div class="tag-list" style="margin-bottom:0;">
              <?php foreach ($items as $item): ?>
                <span class="tag"><?= e($item) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 4. ABOUT -->
  <section id="about">
    <div class="container">
      <span class="section-label">03 · Background</span>
      <h2 class="section-title">About Me</h2>
      <div class="about-grid">
        <div>
          <p class="about-text"><?= e($profile['bio_long'] ?? '') ?></p>
          <p class="meta-line"><strong>Languages:</strong> Filipino (Native), Chavacano (Native), English</p>
        </div>
        <div class="card">
          <h3 style="margin-bottom:12px;">Education</h3>
          <?php foreach ($education as $edu): ?>
            <div class="edu-item">
              <strong><?= e($edu['degree_or_track']) ?></strong>
              <div class="meta-line"><?= e($edu['institution']) ?> · <?= e($edu['period_label']) ?></div>
              <?php if (!empty($edu['notes'])): ?>
                <div class="meta-line"><?= e($edu['notes']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>

          <h3 style="margin:22px 0 8px;">Certifications</h3>
          <?php foreach ($certifications as $cert): ?>
            <div class="cert-item">
              <strong><?= e($cert['title']) ?></strong>
              <div class="meta-line"><?= e($cert['issuer']) ?> · <?= e($cert['year_label']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- 5. EXPERIENCE -->
  <section id="experience">
    <div class="container">
      <span class="section-label">04 · Journey</span>
      <h2 class="section-title">Experience</h2>
      <div class="timeline">
        <?php foreach ($experiences as $exp): ?>
          <div class="timeline-item">
            <div class="timeline-period"><?= e($exp['period_label']) ?></div>
            <h3><?= e($exp['title']) ?></h3>
            <div class="timeline-org"><?= e($exp['organization']) ?><?= !empty($exp['location']) ? ' · ' . e($exp['location']) : '' ?></div>
            <p class="about-text" style="margin-bottom:0;"><?= e($exp['description']) ?></p>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- 6. CONTACT -->
  <section id="contact">
    <div class="container">
      <span class="section-label">05 · Get in Touch</span>
      <h2 class="section-title">Contact</h2>
      <div class="contact-grid">
        <div>
          <p class="about-text">Open to internships, junior developer roles, and practical web system projects.</p>
          <p><strong>Email:</strong> <a href="mailto:<?= e($profile['email_primary'] ?? '') ?>"><?= e($profile['email_primary'] ?? '') ?></a></p>
          <?php if (!empty($profile['github_url'])): ?>
            <p><strong>GitHub:</strong> <a href="<?= e($profile['github_url']) ?>" target="_blank" rel="noopener"><?= e($profile['github_url']) ?></a></p>
          <?php endif; ?>
          <?php if (!empty($profile['linkedin_url'])): ?>
            <p><strong>LinkedIn:</strong> <a href="<?= e($profile['linkedin_url']) ?>" target="_blank" rel="noopener">LinkedIn Profile</a></p>
          <?php endif; ?>
        </div>
        <div class="card">
          <?php if ($contactSuccess): ?>
            <div class="alert alert-success"><?= e($contactSuccess) ?></div>
          <?php elseif ($contactError): ?>
            <div class="alert alert-error"><?= e($contactError) ?></div>
          <?php endif; ?>
          <form method="POST" action="#contact">
            <input type="hidden" name="action" value="send_message">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="form-group">
              <label for="sender_name">Name</label>
              <input type="text" id="sender_name" name="sender_name" required>
            </div>
            <div class="form-group">
              <label for="sender_email">Email</label>
              <input type="email" id="sender_email" name="sender_email" required>
            </div>
            <div class="form-group">
              <label for="subject">Subject</label>
              <input type="text" id="subject" name="subject">
            </div>
            <div class="form-group">
              <label for="message">Message</label>
              <textarea id="message" name="message" rows="4" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Send Message</button>
          </form>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="site-footer">
  <div class="container footer-inner">
    <span>© <?= date('Y') ?> <?= e($profile['full_name'] ?? 'Miko R. Zamora') ?></span>
    <a href="admin/login.php">CMS Admin</a>
  </div>
</footer>

<!-- Project Details Modal -->
<div class="modal-backdrop" id="projectModal">
  <div class="modal-box">
    <button type="button" class="modal-close" id="modalClose" aria-label="Close">×</button>
    <h2 id="modalTitle"></h2>
    <p class="project-role" id="modalRole"></p>
    <p class="about-text" id="modalDesc"></p>
    <ul class="highlight-list" id="modalHighlights"></ul>
  </div>
</div>

<script src="assets/js/app.js"></script>
</body>
</html>
