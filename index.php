<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

record_pageview();

$db = db();

$projects = $db->query(
    'SELECT * FROM projects WHERE is_active = 1 ORDER BY sort_order, id'
)->fetchAll();

$skills = $db->query(
    'SELECT * FROM skills ORDER BY sort_order, id'
)->fetchAll();

$skillTags = [];
foreach ($skills as $skill) {
    $stmt = $db->prepare('SELECT name FROM skill_tags WHERE skill_id = ? ORDER BY id');
    $stmt->execute([$skill['id']]);
    $skillTags[$skill['id']] = $stmt->fetchAll();
}

$contacts = $db->query(
    'SELECT * FROM contacts ORDER BY sort_order, id'
)->fetchAll();

$avatar = get_setting('site_avatar') ?: 'images/profile.png';
$avatarUrl = BASE_URL . '/' . $avatar;

$cvPath = get_setting('site_cv');
$cvUrl = null;
if ($cvPath) {
    $cvFile = __DIR__ . '/' . ltrim(str_replace('\\', '/', $cvPath), '/');
    $mtime = is_file($cvFile) ? @filemtime($cvFile) : 0;
    $cvUrl = BASE_URL . '/' . ltrim($cvPath, '/') . ($mtime ? '?v=' . $mtime : '');
}

$projectCount = count($projects);
$githubSvg = '<span aria-hidden="true"><svg class="github-icon" viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"></path></svg></span>';

function project_stack_groups(array $project): array
{
    $techs = array_map('trim', explode(',', $project['tech_stack'] ?? ''));
    $types = ($project['stack_types'] ?? '')
        ? array_map('trim', explode(',', $project['stack_types']))
        : [];
    $hw = [];
    $sw = [];
    foreach ($techs as $ti => $tech) {
        if (($types[$ti] ?? 'sw') === 'hw') {
            $hw[] = $tech;
        } else {
            $sw[] = $tech;
        }
    }
    return ['sw' => $sw, 'hw' => $hw];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portfolio of Emin D. Imura — Computer Engineering graduate specializing in embedded systems, robotics, computer vision, and full-stack development.">
    <meta name="theme-color" content="#F4F5F7">
    <title>Emin D. Imura — Computer Engineering Graduate</title>
    <script>
        (function () {
            var stored = null;
            try { stored = localStorage.getItem("portfolio-theme"); } catch (e) {}
            var theme = stored === "light" || stored === "dark"
                ? stored
                : (window.matchMedia && window.matchMedia("(prefers-color-scheme: light)").matches ? "light" : "dark");
            document.documentElement.setAttribute("data-theme", theme);
        })();
    </script>
    <link rel="stylesheet" href="assets/css/style.css?v=20260813v">
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>

    <nav id="topnav">
        <div class="nav-inner">
            <a class="nav-brand" href="#home" aria-label="Back to top">
                <span class="nav-dot" aria-hidden="true"></span>
                <span class="nav-name">emin.imura</span>
            </a>
            <ul class="nav-links">
                <li><a href="#about" data-section="about">About</a></li>
                <li><a href="#work" data-section="work">Work</a></li>
                <li><a href="#stack" data-section="stack">Stack</a></li>
                <li><a href="#contact" data-section="contact">Contact</a></li>
            </ul>
            <div class="nav-cta">
                <button id="themeToggle" class="theme-toggle" type="button" aria-label="Toggle light or dark mode" title="Toggle theme">
                    <svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"></path></svg>
                    <svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                </button>
                <a class="btn btn-solid btn-sm" href="#contact">Contact</a>
                <a href="#" id="openLogin" class="nav-login" aria-label="Admin login" title="Admin login">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                </a>
            </div>
        </div>
    </nav>

    <main id="main">
        <section id="home">
            <div class="hero-grid">
                <div class="hero-copy">
                    <p class="hero-status" data-reveal>
                        <span class="status-dot" aria-hidden="true"></span>
                        Manila, PH — Open for opportunities
                    </p>
                    <h1 class="hero-name" data-reveal>
                        <span class="hero-line">Emin</span>
                        <span class="hero-line hero-line-accent">Imura</span>
                    </h1>
                    <p class="hero-sub" data-reveal>Computer Engineering Graduate — Embedded · Robotics · Computer Vision</p>
                    <div class="hero-actions" data-reveal>
                        <a class="btn btn-solid" href="#work">View Work</a>
                        <?php if ($cvUrl): ?>
                            <a class="btn btn-outline" href="<?= e($cvUrl) ?>" download>Download CV</a>
                        <?php endif; ?>
                        <a class="link-arrow" href="https://github.com/eminimura" target="_blank" rel="noopener">GitHub <span aria-hidden="true">&#8599;</span></a>
                    </div>
                </div>
                <div class="hero-visual" data-reveal>
                    <figure class="plate">
                        <img src="<?= e($avatarUrl) ?>" alt="Portrait of Emin D. Imura" class="plate-img">
                        <figcaption class="plate-cap">
                            <span class="plate-tag">fig. 01</span>
                            <span class="plate-note">systems engineer</span>
                        </figcaption>
                    </figure>
                    <div class="plate-spec" aria-hidden="true">
                        <span class="plate-spec-key">focus</span>
                        <span class="plate-spec-value">Embedded · Robotics · Computer Vision</span>
                    </div>
                </div>
            </div>
        </section>

        <section id="about" class="section">
            <header class="section-head" data-reveal>
                <span class="section-index">01</span>
                <h2 class="section-title">About</h2>
            </header>

            <div class="about-grid">
                <div class="about-statement" data-reveal>
                    <p class="about-lead">I build intelligent systems where hardware meets software — vision-guided robots, embedded devices, and full-stack platforms. Practical, reliable, and made to ship.</p>
                    <p class="about-body">I'm Emin de Velleres Imura, a Computer Engineering graduate from Adamson University. My work sits at the intersection of embedded systems, robotics, and computer vision, with a strong interest in turning ideas into systems that actually function in the real world.</p>
                </div>
                <div class="edu-card" data-reveal>
                    <span class="card-kicker">Education</span>
                    <dl class="edu-list">
                        <div class="edu-row">
                            <dt>Adamson University</dt>
                            <dd>B.S. in Computer Engineering · Cum Laude</dd>
                        </div>
                        <div class="edu-row">
                            <dt>Academic Focus</dt>
                            <dd>Embedded Systems, Robotics, Computer Vision, IoT</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="metric-strip" data-reveal>
                <div class="metric">
                    <span class="metric-value">4+</span>
                    <span class="metric-label">Years of engineering study</span>
                </div>
                <div class="metric">
                    <span class="metric-value">3</span>
                    <span class="metric-label">Core disciplines</span>
                </div>
                <div class="metric">
                    <span class="metric-value">Cum Laude</span>
                    <span class="metric-label">BS Computer Engineering</span>
                </div>
                <div class="metric">
                    <span class="metric-value"><?= sprintf('%02d', $projectCount) ?></span>
                    <span class="metric-label">Shipped projects</span>
                </div>
            </div>
        </section>

        <section id="work" class="section">
            <header class="section-head" data-reveal>
                <span class="section-index">02</span>
                <h2 class="section-title">Selected Work</h2>
            </header>

            <div class="work-layout">
                <div class="work-rail" data-reveal>
                    <div class="work-index" role="tablist" aria-label="Projects">
                        <?php foreach ($projects as $i => $project): ?>
                            <button class="work-index-item<?= $i === 0 ? ' is-active' : '' ?>" type="button" role="tab" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>" data-index="<?= $i ?>">
                                <span class="work-index-num"><?= sprintf('%02d', $i + 1) ?></span>
                                <span class="work-index-name"><?= e($project['title']) ?></span>
                                <span class="work-index-arrow" aria-hidden="true">&#8599;</span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div class="work-nav">
                        <button id="prevProject" type="button" aria-label="Previous project">&#8592;</button>
                        <button id="nextProject" type="button" aria-label="Next project">&#8594;</button>
                    </div>
                </div>

                <div class="work-detail" data-reveal>
                    <div class="work-stage">
                        <?php foreach ($projects as $i => $project): ?>
                            <div class="work-slide" data-index="<?= $i ?>" <?= $i === 0 ? '' : 'hidden' ?>>
                                <?php if ($project['image']): ?>
                                    <img src="<?= e(UPLOAD_URL . '/' . basename($project['image'])) ?>" alt="<?= e($project['title']) ?>" class="work-slide-img">
                                <?php else: ?>
                                    <div class="work-slide-placeholder" aria-hidden="true"></div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <span class="work-counter" id="workCounter" aria-hidden="true">01 / <?= sprintf('%02d', $projectCount) ?></span>
                    </div>

                    <div class="work-info">
                        <?php foreach ($projects as $i => $project): ?>
                            <?php $groups = project_stack_groups($project); ?>
                            <article class="work-panel" data-index="<?= $i ?>" <?= $i === 0 ? '' : 'hidden' ?>>
                                <h3 class="work-title"><?= e($project['title']) ?></h3>
                                <div class="work-progress">
                                    <span class="work-status"><?= (int) $project['progress'] >= 100 ? 'Complete' : 'In progress · ' . (int) $project['progress'] . '%' ?></span>
                                    <span class="progress-track"><span class="progress-fill" style="width: <?= (int) $project['progress'] ?>%"></span></span>
                                </div>
                                <p class="work-desc"><?= e($project['description']) ?></p>
                                <?php if ($groups['sw'] || $groups['hw']): ?>
                                    <div class="work-stack">
                                        <?php if ($groups['sw']): ?>
                                            <div class="chip-group">
                                                <span class="chip-label">Software</span>
                                                <div class="chip-list">
                                                    <?php foreach ($groups['sw'] as $tech): ?>
                                                        <span class="chip"><?= e($tech) ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($groups['hw']): ?>
                                            <div class="chip-group">
                                                <span class="chip-label">Hardware</span>
                                                <div class="chip-list">
                                                    <?php foreach ($groups['hw'] as $tech): ?>
                                                        <span class="chip chip-hw"><?= e($tech) ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <div class="work-footer">
                                    <?php if ($project['link']): ?>
                                        <a class="link-arrow" href="<?= e($project['link']) ?>" target="_blank" rel="noopener" aria-label="View <?= e($project['title']) ?> on GitHub"><?= $githubSvg ?> View on GitHub <span aria-hidden="true">&#8599;</span></a>
                                    <?php else: ?>
                                        <span class="work-private"><?= $githubSvg ?> Private — contact for access</span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </section>

        <section id="stack" class="section">
            <header class="section-head" data-reveal>
                <span class="section-index">03</span>
                <h2 class="section-title">Technical Stack</h2>
            </header>
            <p class="section-sub" data-reveal>Core technologies I work with daily.</p>
            <div class="stack-grid" data-reveal>
                <?php foreach ($skills as $si => $skill): ?>
                    <div class="stack-card">
                        <div class="stack-card-head">
                            <span class="stack-num"><?= sprintf('%02d', $si + 1) ?></span>
                            <h3 class="stack-cat"><?= e($skill['category']) ?></h3>
                        </div>
                        <ul class="stack-taglist">
                            <?php foreach ($skillTags[$skill['id']] as $tag): ?>
                                <li class="stack-tag"><?= e($tag['name']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="contact" class="section">
            <header class="section-head" data-reveal>
                <span class="section-index">04</span>
                <h2 class="section-title">Contact</h2>
            </header>
            <div class="contact-grid">
                <div class="contact-intro" data-reveal>
                    <p class="about-lead">Have a project, a question, or an opportunity? My inbox is open.</p>
                    <p class="about-body">I'm currently looking for roles and collaborations in embedded systems, robotics, and software engineering. Reach me through any channel below.</p>
                    <?php if ($cvUrl): ?>
                        <p class="about-body"><a class="link-arrow" href="<?= e($cvUrl) ?>" download>Download my CV <span aria-hidden="true">&#8595;</span></a></p>
                    <?php endif; ?>
                </div>
                <div class="contact-rows" data-reveal>
                    <?php foreach ($contacts as $contact): ?>
                        <?php if ($contact['href']): ?>
                            <a class="contact-row" href="<?= e($contact['href']) ?>" <?= in_array($contact['type'], ['github', 'linkedin']) ? 'target="_blank" rel="noopener"' : '' ?>>
                        <?php else: ?>
                            <div class="contact-row">
                        <?php endif; ?>
                                <span class="contact-label"><?= e($contact['label']) ?></span>
                                <span class="contact-value"><?= e($contact['value']) ?></span>
                                <?php if ($contact['href']): ?>
                                    <span class="contact-arrow" aria-hidden="true">&#8599;</span>
                                <?php else: ?>
                                    <span class="contact-arrow contact-arrow-static" aria-hidden="true">&#8226;</span>
                                <?php endif; ?>
                        <?php if ($contact['href']): ?>
                            </a>
                        <?php else: ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> Emin D. Imura — built with PHP + MySQL</p>
        <a class="footer-top" href="#home">Back to top <span aria-hidden="true">&uarr;</span></a>
    </footer>

    <div class="modal-backdrop" id="loginModal" hidden>
        <div class="modal-card" role="dialog" aria-modal="true" aria-labelledby="loginTitle">
            <button type="button" class="modal-close" id="closeLogin" aria-label="Close login window">&times;</button>
            <h2 id="loginTitle">Admin Login</h2>
            <p class="modal-sub">Sign in to manage your portfolio.</p>
            <form id="loginForm" action="admin/login_ajax.php" method="post">
                <div class="modal-alert" id="loginAlert" hidden></div>
                <div class="modal-field">
                    <label for="loginUsername">Username</label>
                    <input type="text" id="loginUsername" name="username" required autocomplete="username">
                </div>
                <div class="modal-field">
                    <label for="loginPassword">Password</label>
                    <input type="password" id="loginPassword" name="password" required autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-solid btn-block">Sign In</button>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js?v=20260813v"></script>
</body>
</html>
