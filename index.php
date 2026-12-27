
<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$about  = $pdo->query("SELECT * FROM about ORDER BY id LIMIT 1")->fetch();
$edus   = $pdo->query("SELECT * FROM education ORDER BY sort_order ASC, id DESC")->fetchAll();
$skills = $pdo->query("SELECT * FROM skills ORDER BY sort_order ASC, id ASC")->fetchAll();
$experiences = $pdo->query("SELECT * FROM experience ORDER BY sort_order ASC, id DESC")->fetchAll();
$projs  = $pdo->query("SELECT * FROM projects ORDER BY sort_order ASC, id DESC")->fetchAll();
$certs  = $pdo->query("SELECT * FROM certificates ORDER BY sort_order ASC, id DESC")->fetchAll();

/* LOAD PROJECT GALLERY SCREENSHOTS */
$galleryByProject = [];

$stmt = $pdo->query("
    SELECT project_id, image
    FROM project_images
    ORDER BY id ASC
");

$galleryImages = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($galleryImages as $gallery) {
    $galleryByProject[$gallery['project_id']][] = $gallery['image'];
}

// Handle contact form
$form_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_msg'])) {

    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subj  = trim($_POST['subject'] ?? '');
    $msg   = trim($_POST['message'] ?? '');

    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && $msg) {

        $st = $pdo->prepare("
            INSERT INTO messages (name, email, subject, message)
            VALUES (?, ?, ?, ?)
        ");

        $st->execute([$name, $email, $subj, $msg]);

        $form_msg = ['success', 'Message sent successfully! I will get back to you soon.'];

    } else {

        $form_msg = ['danger', 'Please fill in all required fields with a valid email.'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($about['full_name'] ?? 'My Portfolio') ?> | <?= e($about['job_title'] ?? 'Portfolio') ?></title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="/my-portfolio/assets/css/style.css?v=<?= time() ?>">
</head>

<body>

<!-- ================= NAVBAR ================= -->

<nav class="navbar">

    <div class="logo"><span> Hashir </span> Khan</div>

    <ul class="nav-links">
        <li><a href="#home" class="active">Home</a></li>
        <li><a href="#about">About</a></li>
        <li><a href="#education">Education</a></li>
        <li><a href="#skills">Skills</a></li>
        <li><a href="#experience">Experiences</a></li>
        <li><a href="#projects">Projects</a></li>
        <li><a href="#certificates">Certificates</a></li>
       
        <li><a href="#contact">Contact</a></li>
    </ul>

    <button class="hamburger">
        <i class="bi bi-list"></i>
    </button>

</nav>


<!-- ================= HERO ================= -->

<header class="hero" id="home">

    <div class="hero-text reveal visible">

        <span class="hero-tag">Welcome to my portfolio</span>

        <h1>
            Hi, I'm
            <span class="grad"><?= e($about['full_name'] ?? '') ?></span>
            <br>
            <?= e($about['job_title'] ?? '') ?>
        </h1>

        <p>
            <?= e(mb_strimwidth($about['bio'] ?? '', 0, 180, '...')) ?>
        </p>

        <div class="hero-btns">

            <a href="#projects" class="btn btn-primary">
                <i class="bi bi-code-slash"></i> View My Work
            </a>

            <a href="#contact" class="btn btn-outline">
                <i class="bi bi-chat-dots"></i> Contact Me
            </a>

        </div>

    </div>

    <div class="hero-img reveal visible">
        <div class="frame">
            <img src="assets/images/img.png" alt="Hashir Khan">
        </div>
    </div>

</header>


<!-- ================= ABOUT ================= -->

<!-- <section id="about">

    <div class="sec-head reveal">
        <span class="tag">Who I Am</span>
        <h2>About <span>Me</span></h2>
    </div>

    <div class="about-wrap">

        <div class="right reveal">

            <p><?= nl2br(e($about['bio'] ?? '')) ?></p>

            <div class="info-grid">

                <div class="info-item">
                    <b>Email</b>
                    <?= e($about['email'] ?? '-') ?>
                </div>

                <div class="info-item">
                    <b>Phone</b>
                    <?= e($about['phone'] ?? '-') ?>
                </div>

                <div class="info-item">
                    <b>Location</b>
                    <?= e($about['location'] ?? '-') ?>
                </div>

            </div>

            <div class="socials">

                <?php if (!empty($about['github'])): ?>
                    <a href="<?= e($about['github']) ?>" target="_blank" rel="noopener noreferrer" class="social-btn github" title="GitHub">
                        <i class="bi bi-github"></i>
                        <span>GitHub</span>
                    </a>
                <?php endif; ?>

                <?php if (!empty($about['linkedin'])): ?>
                    <a href="<?= e($about['linkedin']) ?>" target="_blank" rel="noopener noreferrer" class="social-btn linkedin" title="LinkedIn">
                        <i class="bi bi-linkedin"></i>
                        <span>LinkedIn</span>
                    </a>
                <?php endif; ?>

                <?php if (!empty($about['email'])): ?>
                    <a href="mailto:<?= e($about['email']) ?>" class="social-btn email" title="Email">
                        <i class="bi bi-envelope-fill"></i>
                        <span>Email Me</span>
                    </a>
                <?php endif; ?>

                <?php if (!empty($about['cv_link'])): ?>
                    <a href="<?= e($about['cv_link']) ?>" target="_blank" rel="noopener noreferrer" class="social-btn cv" title="Download CV">
                        <i class="bi bi-file-earmark-person-fill"></i>
                        <span>My Resume</span>
                    </a>
                <?php endif; ?>

            </div>

        </div>

    </div>

</section> -->


<section id="about" class="about-section">

    <!-- ANIMATED ABOUT ME CHARACTER -->
<!-- <div class="about-mascot">
    <div class="about-board">
        <span>Check IT </span>
    </div>

    <div class="mascot-person">
        <div class="mascot-head"></div>
        <div class="mascot-body"></div>
        <div class="mascot-arm left-arm"></div>
        <div class="mascot-arm right-arm"></div>
        <div class="mascot-leg left-leg"></div>
        <div class="mascot-leg right-leg"></div>
    </div>
</div>

 -->
 <!-- ANIMATED ABOUT ME CHARACTER -->
<!-- <div class="about-mascot">
    <div class="mascot-person">
        <div class="mascot-head"></div>
        <div class="mascot-body"></div>
        <div class="mascot-arm left-arm"></div>
        <div class="mascot-arm right-arm"></div>
        <div class="mascot-leg left-leg"></div>
        <div class="mascot-leg right-leg"></div>
    </div>
 -->



    <div class="sec-head reveal">
        <span class="tag">GET TO KNOW ME</span>
        <h2>About <span>Me</span></h2>
        <p class="about-subtitle">
            A little introduction about who I am and what I do.
        </p>
    </div>

    <div class="about-wrap">

        <!-- ABOUT CONTENT -->
        <div class="about-card reveal">

            <div class="about-card-top">
                <div class="about-icon">
                    <i class="bi bi-person-workspace"></i>
                </div>

                <div>
                    <span class="about-label">PERSONAL PROFILE</span>
                    <h3>Who Am I?</h3>
                </div>

                <div class="about-status">
                    <span></span> Available
                </div>
            </div>

            <div class="about-description">
                <p><?= nl2br(e($about['bio'] ?? '')) ?></p>
            </div>

            <!-- PERSONAL INFORMATION -->
            <div class="info-grid">

                <div class="info-item">
                    <div class="info-icon">
                        <i class="bi bi-envelope"></i>
                    </div>
                    <div>
                        <span>Email Address</span>
                        <strong><?= e($about['email'] ?? '-') ?></strong>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">
                        <i class="bi bi-telephone"></i>
                    </div>
                    <div>
                        <span>Phone Number</span>
                        <strong><?= e($about['phone'] ?? '-') ?></strong>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-icon">
                        <i class="bi bi-geo-alt"></i>
                    </div>
                    <div>
                        <span>Location</span>
                        <strong><?= e($about['location'] ?? '-') ?></strong>
                    </div>
                </div>

            </div>

            <!-- SOCIAL LINKS -->
            <div class="about-social-area">

                <div class="about-social-heading">
                    <h4>Let's Connect</h4>
                    <span>Find me online</span>
                </div>

                <div class="socials">

                    <?php if (!empty($about['github'])): ?>
                        <a href="<?= e($about['github']) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="social-btn github">
                            <i class="bi bi-github"></i>
                            <span>GitHub</span>
                            <i class="bi bi-arrow-up-right social-arrow"></i>
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($about['linkedin'])): ?>
                        <a href="<?= e($about['linkedin']) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="social-btn linkedin">
                            <i class="bi bi-linkedin"></i>
                            <span>LinkedIn</span>
                            <i class="bi bi-arrow-up-right social-arrow"></i>
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($about['email'])): ?>
                        <a href="mailto:<?= e($about['email']) ?>"
                           class="social-btn email">
                            <i class="bi bi-envelope-fill"></i>
                            <span>Email Me</span>
                            <i class="bi bi-arrow-up-right social-arrow"></i>
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($about['cv_link'])): ?>
                        <a href="<?= e($about['cv_link']) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="social-btn cv">
                            <i class="bi bi-file-earmark-person-fill"></i>
                            <span>My Resume</span>
                            <i class="bi bi-arrow-up-right social-arrow"></i>
                        </a>
                    <?php endif; ?>

                    <?php if (!empty($about['phone'])): ?>
                      <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $about['phone']) ?>"
                         target="_blank"
                          rel="noopener noreferrer"
                         class="social-btn whatsapp">
                         <i class="bi bi-whatsapp"></i>
                           <span>WhatsApp</span>
                           <i class="bi bi-arrow-up-right social-arrow"></i>
                             </a>
                            <?php endif; ?>

                </div>
            </div>

        </div>

    </div>

</section>



<!-- ================= EDUCATION ================= -->

<section id="education">

    <div class="sec-head reveal">
        <span class="tag">My Journey</span>
        <h2>My <span>Education</span></h2>
    </div>

    <div class="timeline">

        <?php foreach ($edus as $e): ?>

            <div class="tl-item reveal">

                <div class="tl-dot"></div>

                <div class="tl-card glass">

                    <span class="years">
                        <?= e($e['start_year']) ?> — <?= e($e['end_year']) ?>
                    </span>

                    <h3><?= e($e['degree']) ?></h3>

                    <div class="inst">
                        <?= e($e['institution']) ?>
                    </div>

                    <?php if (!empty($e['description'])): ?>
                        <p><?= e($e['description']) ?></p>
                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</section>


<!-- ================= SKILLS ================= -->

<section id="skills">

    <div class="sec-head reveal">
        <span class="tag">What I Know</span>
        <h2>My <span>Skills</span></h2>
    </div>

    <div class="skills-grid">

        <?php foreach ($skills as $s): ?>

            <div class="skill-card glass reveal">

                <div class="top">
                    <span><?= e($s['skill_name']) ?></span>
                    <span><?= (int) $s['skill_level'] ?>%</span>
                </div>

                <div class="bar">
                    <i data-level="<?= (int) $s['skill_level'] ?>"></i>
                </div>

            </div>

        <?php endforeach; ?>

    </div>

</section>


<!-- ================= EXPERIENCE ================= -->

<section id="experience">

    <div class="sec-head reveal">
        <span class="tag">Professional Journey</span>
        <h2>My <span>Experience</span></h2>
        <p>My professional journey, responsibilities and achievements.</p>
    </div>

    <div class="timeline experience-timeline">

        <?php foreach ($experiences as $exp): ?>

            <div class="tl-item reveal">

                <div class="tl-dot exp-dot">
                    <i class="bi bi-briefcase-fill"></i>
                </div>

                <div class="tl-card glass exp-card">

                    <!-- Employment Period -->

                    <span class="years exp-period">
                        <i class="bi bi-calendar3"></i>
                        <?= e($exp['period']) ?>
                    </span>

                    <!-- Job Title -->

                    <h3><?= e($exp['role']) ?></h3>

                    <!-- Company -->

                    <div class="inst exp-company">
                        <i class="bi bi-building"></i>
                        <?= e($exp['org']) ?>
                    </div>

                    <!-- Responsibilities -->

                    <?php
                    $points = json_decode($exp['points'] ?? '[]', true);
                    ?>

                    <?php if (!empty($points) && is_array($points)): ?>

                        <ul class="exp-points">

                            <?php foreach ($points as $point): ?>

                                <li>
                                    <i class="bi bi-check-circle-fill"></i>
                                    <span><?= e($point) ?></span>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</section>


<!-- ================= PROJECTS ================= -->

<section id="projects" class="projects-section">

    <div class="sec-head reveal">

        <span class="tag">MY PORTFOLIO</span>

        <h2>Featured <span>Projects</span></h2>

        <p class="projects-intro">
            A selection of my recent work, creative ideas, and development projects.
        </p>

    </div>

    <div class="proj-grid">

        <?php foreach ($projs as $p):

            $techs = array_filter(
                array_map('trim', explode(',', $p['tech_stack'] ?? ''))
            );

            $imagePath = !empty($p['image']) ? $p['image'] : '';
            $videoPath = !empty($p['video']) ? $p['video'] : '';

            $projectGallery = $galleryByProject[$p['id']] ?? [];

        ?>

            <article class="proj-card reveal">

                <!-- MAIN PROJECT IMAGE OR VIDEO -->

                <div class="proj-media">

                    <?php if ($videoPath): ?>

                        <video
                            class="project-video"
                            controls
                            preload="metadata"
                            playsinline
                            <?php if ($imagePath): ?>
                                poster="<?= e($imagePath) ?>"
                            <?php endif; ?>
                        >

                            <source src="<?= e($videoPath) ?>">

                            Your browser does not support video.

                        </video>

                        <span class="media-label">
                            <i class="bi bi-play-circle-fill"></i>
                            Project Video
                        </span>

                    <?php elseif ($imagePath): ?>

                        <img
                            src="<?= e($imagePath) ?>"
                            alt="<?= e($p['title']) ?>"
                            loading="lazy"
                        >

                        <span class="media-label">
                            <i class="bi bi-image"></i>
                            Project Preview
                        </span>

                    <?php else: ?>

                        <div class="project-placeholder">

                            <i class="bi bi-code-slash"></i>

                            <span><?= e($p['title']) ?></span>

                        </div>

                    <?php endif; ?>

                </div>


                <!-- MULTIPLE PROJECT SCREENSHOTS -->

                <?php if (!empty($projectGallery)): ?>

                    <div class="project-gallery">

                        <?php foreach ($projectGallery as $galleryImage): ?>

                            <img
                                src="<?= e($galleryImage) ?>"
                                alt="<?= e($p['title']) ?> screenshot"
                                loading="lazy"
                            >

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>


                <!-- PROJECT DETAILS -->

                <div class="proj-content">

                    <div class="proj-number">

                        <span>PROJECT</span>

                        <i class="bi bi-arrow-up-right"></i>

                    </div>

                    <h3><?= e($p['title']) ?></h3>

                    <p class="proj-description">
                        <?= nl2br(e($p['description'])) ?>
                    </p>


                    <!-- TECHNOLOGIES -->

                    <?php if ($techs): ?>

                        <div class="proj-tech">

                            <?php foreach ($techs as $t): ?>

                                <span><?= e($t) ?></span>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>


                    <!-- PROJECT LINKS -->

                    <div class="proj-links">

                        <?php if (!empty($p['project_link'])): ?>

                            <a
                                href="<?= e($p['project_link']) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="project-btn demo-btn"
                            >
                                <i class="bi bi-box-arrow-up-right"></i>
                                Live Demo
                            </a>

                        <?php endif; ?>


                        <?php if (!empty($p['github_link'])): ?>

                            <a
                                href="<?= e($p['github_link']) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="project-btn code-btn"
                            >
                                <i class="bi bi-github"></i>
                                Source Code
                            </a>

                        <?php endif; ?>

                    </div>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>


<!-- ================= CERTIFICATES ================= -->

<!-- <section id="certificates">

    <div class="sec-head reveal">
        <span class="tag">Achievements</span>
        <h2>My <span>Certificates</span></h2>
    </div>

    <div class="cert-grid">

        <?php foreach ($certs as $c): ?>

            <div class="cert-card glass reveal">

                <?php if (!empty($c['image'])): ?>

                    <div class="cert-img">
                        <img
                            src="uploads/certificates/<?= e($c['image']) ?>"
                            alt="<?= e($c['title']) ?>"
                        >
                    </div>

                <?php else: ?>

                    <div class="cert-icon">
                        <i class="bi bi-award-fill"></i>
                    </div>

                <?php endif; ?>

                <div class="cert-body">

                    <h3><?= e($c['title']) ?></h3>

                    <div class="issuer">
                        <?= e($c['issuer']) ?>
                    </div>

                    <div class="date">
                        <i class="bi bi-calendar3"></i>
                        <?= e($c['issue_date']) ?>
                    </div>

                    <?php if (!empty($c['credential_link'])): ?>

                        <a href="<?= e($c['credential_link']) ?>" target="_blank" rel="noopener noreferrer">
                            Verify Credential
                            <i class="bi bi-arrow-right"></i>
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</section>
 -->

 <?php
$certs = $pdo->query("
    SELECT *
    FROM education
    WHERE certificate_image IS NOT NULL
    AND certificate_image != ''
    ORDER BY sort_order ASC, id DESC
")->fetchAll();
?>

<!-- <section id="certificates">

    <div class="sec-head reveal">
        <span class="tag">Achievements</span>
        <h2>My <span>Certificates</span></h2>
    </div>

    <div class="cert-grid">

        <?php foreach ($certs as $c): ?>

            <div class="cert-card glass reveal">

                <?php if (!empty($c['certificate_image'])): ?>

                    <div class="cert-img">
                        <a href="<?= e($c['certificate_image']) ?>" target="_blank">
                            <img
                                src="<?= e($c['certificate_image']) ?>"
                                alt="<?= e($c['degree']) ?>"
                            >
                        </a>
                    </div>

                <?php else: ?>

                    <div class="cert-icon">
                        <i class="bi bi-award-fill"></i>
                    </div>

                <?php endif; ?>

                <div class="cert-body">

                    <h3><?= e($c['degree']) ?></h3>

                    <div class="issuer">
                        <?= e($c['institution']) ?>
                    </div>

                    <div class="date">
                        <i class="bi bi-calendar3"></i>
                        <?= e($c['start_year']) ?>
                        -
                        <?= e($c['end_year']) ?>
                    </div>

                    <?php if (!empty($c['description'])): ?>
                        <p><?= e($c['description']) ?></p>
                    <?php endif; ?>

                    <a href="<?= e($c['certificate_image']) ?>"
                       target="_blank"
                       rel="noopener noreferrer">
                        View Certificate
                        <i class="bi bi-arrow-right"></i>
                    </a>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</section>
 -->


<section id="certificates">

    <div class="sec-head reveal">
        <span class="tag">Achievements</span>
        <h2>My <span>Certificates</span></h2>
        <p>Professional certifications and learning achievements.</p>
    </div>

    <div class="cert-grid">

        <?php foreach ($certs as $c): ?>

            <div class="cert-card glass reveal">

                <div class="cert-img">

                    <?php if (!empty($c['certificate_image'])): ?>

                        <a href="<?= e($c['certificate_image']) ?>"
                           target="_blank"
                           rel="noopener noreferrer">

                            <img
                                src="<?= e($c['certificate_image']) ?>"
                                alt="<?= e($c['degree']) ?>"
                            >

                            <span class="cert-view">
                                <i class="bi bi-zoom-in"></i>
                                View Image
                            </span>

                        </a>

                    <?php else: ?>

                        <div class="cert-placeholder">
                            <i class="bi bi-award-fill"></i>
                        </div>

                    <?php endif; ?>

                </div>

                <div class="cert-body">

                    <div class="cert-badge">
                        <i class="bi bi-patch-check-fill"></i>
                        Certification
                    </div>

                    <h3><?= e($c['degree']) ?></h3>

                    <div class="issuer">
                        <i class="bi bi-building"></i>
                        <?= e($c['institution']) ?>
                    </div>

                    <div class="date">
                        <i class="bi bi-calendar3"></i>
                        <?= e($c['start_year']) ?>
                        -
                        <?= e($c['end_year']) ?>
                    </div>

                    <?php if (!empty($c['description'])): ?>

                        <p class="cert-description">
                            <?= e($c['description']) ?>
                        </p>

                    <?php endif; ?>

                    <?php if (!empty($c['certificate_image'])): ?>

                        <a class="cert-link"
                           href="<?= e($c['certificate_image']) ?>"
                           target="_blank"
                           rel="noopener noreferrer">

                            View Certificate
                            <i class="bi bi-arrow-up-right"></i>

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        <?php endforeach; ?>

    </div>

</section>




<!-- ================= CONTACT ================= -->

<section id="contact">

    <div class="sec-head reveal">
        <span class="tag">Get In Touch</span>
        <h2>Contact <span>Me</span></h2>
    </div>

    <div class="contact-wrap">

        <div class="contact-info glass reveal">

            <h3>Let's work together</h3>

            <div class="c-item">
                <div class="ic"><i class="bi bi-geo-alt-fill"></i></div>
                <?= e($about['location'] ?? '') ?>
            </div>

            <div class="c-item">
                <div class="ic"><i class="bi bi-envelope-fill"></i></div>
                <?= e($about['email'] ?? '') ?>
            </div>

            <div class="c-item">
                <div class="ic"><i class="bi bi-telephone-fill"></i></div>
                <?= e($about['phone'] ?? '') ?>
            </div>

            <div class="c-item">
                <div class="ic"><i class="bi bi-clock-fill"></i></div>
                Available for freelance & full-time
            </div>

        </div>


        <div class="contact-form glass reveal">

            <?php if ($form_msg): ?>

                <div class="alert alert-<?= $form_msg[0] ?>">
                    <?= e($form_msg[1]) ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label>Your Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Your Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>

                <div class="form-group">
                    <label>Subject</label>
                    <input type="text" name="subject" class="form-control">
                </div>

                <div class="form-group">
                    <label>Message *</label>
                    <textarea name="message" class="form-control" required></textarea>
                </div>

                <button
                    type="submit"
                    name="send_msg"
                    class="btn btn-primary"
                    style="width:100%;justify-content:center;"
                >
                    <i class="bi bi-send-fill"></i>
                    Send Message
                </button>

            </form>

        </div>

    </div>

</section>


<!-- ================= FOOTER ================= -->

<footer>

    © <?= date('Y') ?>
    <?= e($about['full_name'] ?? '') ?>.
    All rights reserved.

    &nbsp;|&nbsp;

    Built with
    <i class="bi bi-heart-fill" style="color:#e74c3c"></i>
    using PHP & MySQL

</footer>


<script src="assets/js/main.js"></script>

</body>
</html>
