<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f8f5">
    <meta name="description" content="NeuroLearn brings autistic learners, families, and educators together with personalized learning, practical progress tracking, and supportive school-home collaboration.">
    <title>NeuroLearn | Every learner, supported</title>
    <link rel="preconnect" href="https://cdn.jsdelivr.net">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="neuro-site">
    <a class="skip-link" href="#main-content">Skip to content</a>

    <header class="site-header">
        <div class="site-wrap site-nav">
            <a class="site-brand" href="{{ route('home') }}" aria-label="NeuroLearn home">
                <span class="site-brand-mark" aria-hidden="true"><i class="bi bi-puzzle-fill"></i></span>
                <span>
                    <span class="site-brand-name">NeuroLearn</span>
                    <span class="site-brand-caption">Learning, built around the learner</span>
                </span>
            </a>

            <nav class="site-nav-links" aria-label="Main navigation">
                <a href="#platform">Platform</a>
                <a href="#who-we-support">Who we support</a>
                <a href="#how-it-works">How it works</a>
                <a href="#faq">FAQs</a>
            </nav>

            <div class="site-nav-actions">
                <a class="site-login" href="{{ route('login') }}">Sign in</a>
                <a class="site-button" href="{{ route('register') }}">Get started <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                <details class="site-menu">
                    <summary aria-label="Open navigation menu"><i class="bi bi-list" aria-hidden="true"></i><span>Menu</span></summary>
                    <nav class="site-mobile-nav" aria-label="Mobile navigation">
                        <a href="#platform">Platform</a>
                        <a href="#who-we-support">Who we support</a>
                        <a href="#how-it-works">How it works</a>
                        <a href="#faq">FAQs</a>
                        <a href="{{ route('login') }}">Sign in</a>
                    </nav>
                </details>
            </div>
        </div>
    </header>

    <main id="main-content">
        <section class="site-hero" aria-labelledby="hero-title">
            <div class="site-wrap hero-grid">
                <div class="hero-copy" data-reveal>
                    <span class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span> A calmer, more connected way to grow</span>
                    <h1 id="hero-title">Unlocking Every Autistic Child's <span>Full Potential</span></h1>
                    <p class="hero-lede">An advanced support platform connecting children, parents, teachers, and specialists through personalized learning, intelligent progress tracking, and meaningful developmental support.</p>
                    <div class="hero-actions">
                        <a class="site-button" href="{{ route('register') }}">Start Your Journey <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        <a class="site-button site-button-secondary" href="#how-it-works"><i class="bi bi-play-circle" aria-hidden="true"></i> Watch Demo</a>
                    </div>
                    <p class="hero-note"><i class="bi bi-info-circle-fill" aria-hidden="true"></i><span>Families can create a guardian account. Student and staff accounts are set up by their school.</span></p>
                </div>

                <div class="hero-art" role="img" aria-label="Illustration of a personalized learning path with small achievable steps">
                    <div class="art-orbit" aria-hidden="true"></div>
                    <svg class="art-illustration" viewBox="0 0 520 440" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <defs>
                            <linearGradient id="pathGradient" x1="106" y1="319" x2="397" y2="112" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#4A7C59"/>
                                <stop offset="1" stop-color="#6B8CAE"/>
                            </linearGradient>
                            <linearGradient id="bookGradient" x1="174" y1="211" x2="346" y2="367" gradientUnits="userSpaceOnUse">
                                <stop stop-color="#FFFFFF"/>
                                <stop offset="1" stop-color="#EAF3EC"/>
                            </linearGradient>
                        </defs>
                        <circle cx="260" cy="220" r="151" fill="#E4EFE6"/>
                        <circle cx="260" cy="220" r="118" fill="#EFF5F0"/>
                        <path d="M92 288C143 288 145 185 206 185C267 185 262 282 326 282C380 282 382 152 431 152" stroke="url(#pathGradient)" stroke-width="8" stroke-linecap="round" stroke-dasharray="1 18"/>
                        <circle cx="92" cy="288" r="18" fill="#4A7C59"/>
                        <circle cx="206" cy="185" r="18" fill="#7EAC8A"/>
                        <circle cx="326" cy="282" r="18" fill="#8BAFC7"/>
                        <circle cx="431" cy="152" r="18" fill="#365F77"/>
                        <path d="M181 230C181 220.611 188.611 213 198 213H257V354H198C188.611 354 181 346.389 181 337V230Z" fill="url(#bookGradient)" stroke="#B7CCBC" stroke-width="3"/>
                        <path d="M257 213H316C325.389 213 333 220.611 333 230V337C333 346.389 325.389 354 316 354H257V213Z" fill="white" stroke="#B7CCBC" stroke-width="3"/>
                        <path d="M257 218V354" stroke="#B7CCBC" stroke-width="3"/>
                        <path d="M202 244H237M202 263H237M202 282H229M277 244H312M277 263H312M277 282H303" stroke="#9BB5A1" stroke-width="5" stroke-linecap="round"/>
                        <path d="M215 315L228 328L246 304" stroke="#4A7C59" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M348 100L357 119L378 122L363 137L366 158L348 148L330 158L333 137L318 122L339 119L348 100Z" fill="#E9B96C"/>
                        <circle cx="150" cy="137" r="7" fill="#6B8CAE"/>
                        <circle cx="385" cy="335" r="8" fill="#4A7C59"/>
                        <path d="M125 110L130 120L141 122L133 130L135 141L125 136L115 141L117 130L109 122L120 120L125 110Z" fill="#9AB9CF"/>
                    </svg>

                    <div class="art-card art-card-top" aria-hidden="true">
                        <div class="art-card-label"><i class="bi bi-signpost-2-fill"></i> PERSONALIZED PATH</div>
                        <div class="art-card-strong">One step at a time</div>
                        <div class="art-step-row"><span class="art-step active"></span><span class="art-step"></span><span class="art-step"></span></div>
                    </div>
                    <div class="art-card art-card-bottom" aria-hidden="true">
                        <div class="art-card-label"><i class="bi bi-heart-fill"></i> GROWTH THAT MATTERS</div>
                        <div class="art-card-strong">Progress, at their pace</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" aria-label="Platform commitments">
            <div class="site-wrap">
                <div class="trust-row">
                    <div class="trust-chip"><i class="bi bi-check-circle-fill" aria-hidden="true"></i> Personalized learning</div>
                    <div class="trust-chip"><i class="bi bi-shield-lock-fill" aria-hidden="true"></i> Role-based privacy</div>
                    <div class="trust-chip"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Progress tracking</div>
                    <div class="trust-chip"><i class="bi bi-people-fill" aria-hidden="true"></i> Parent collaboration</div>
                    <div class="trust-chip"><i class="bi bi-easel2-fill" aria-hidden="true"></i> Teacher tools</div>
                    <div class="trust-chip"><i class="bi bi-universal-access-circle" aria-hidden="true"></i> Accessibility first</div>
                </div>
            </div>
        </section>

        <section class="section section-tinted" id="about">
            <div class="site-wrap">
                <div class="section-heading" data-reveal>
                    <span class="section-kicker">The need is personal</span>
                    <h2>Support works better when everyone can see the next step.</h2>
                    <p>Every learner is different. NeuroLearn brings everyday learning, family insight, and educator support into a more connected experience—without treating a child like a checklist.</p>
                </div>
                <div class="two-column">
                    <article class="surface-card" data-reveal>
                        <span class="card-icon" aria-hidden="true"><i class="bi bi-cloud-fog2"></i></span>
                        <h3>When support feels disconnected</h3>
                        <p>Families and educators can have a hard time seeing the same picture of a learner's day and growth.</p>
                        <ul class="challenge-list">
                            <li><i class="bi bi-dash-circle-fill" aria-hidden="true"></i><span>Learning activities may not fit a child's strengths or needs.</span></li>
                            <li><i class="bi bi-dash-circle-fill" aria-hidden="true"></i><span>Progress can be difficult to notice between check-ins.</span></li>
                            <li><i class="bi bi-dash-circle-fill" aria-hidden="true"></i><span>Home and school updates can get lost in busy routines.</span></li>
                            <li><i class="bi bi-dash-circle-fill" aria-hidden="true"></i><span>Important goals and small wins are easy to overlook.</span></li>
                        </ul>
                    </article>
                    <article class="surface-card solution-card" data-reveal>
                        <span class="card-icon" aria-hidden="true"><i class="bi bi-compass-fill"></i></span>
                        <h3>A shared path, shaped around the learner</h3>
                        <p>One practical platform gives children, parents, and teachers tools to communicate, learn, and follow progress together.</p>
                        <ul class="challenge-list">
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Offer learning activities with clear, adaptable instructions.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Track goals, activities, attendance, and achievements over time.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Share check-ins and useful context between home and school.</span></li>
                            <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Make each next step easier to understand and act on.</span></li>
                        </ul>
                    </article>
                </div>
            </div>
        </section>

        <section class="section" id="platform">
            <div class="site-wrap">
                <div class="section-heading" data-reveal>
                    <span class="section-kicker">One connected toolkit</span>
                    <h2>Helpful tools for the moments that make up a learning journey.</h2>
                    <p>Bring daily activities, communication, and progress into one coordinated school-home experience.</p>
                </div>
                <div class="feature-grid">
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-stars"></i></span><h3>AI Study Helper</h3><p>Ask learning questions and get clear, guided explanations.</p></article>
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-bar-chart-line-fill"></i></span><h3>Progress insights</h3><p>Review activities, results, milestones, and learning patterns.</p></article>
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-heart-pulse-fill"></i></span><h3>Emotional check-ins</h3><p>Give learners a simple way to share their energy and support needs.</p></article>
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-calendar2-check-fill"></i></span><h3>Daily learning tasks</h3><p>Keep class activities and next steps easy to find.</p></article>
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-house-heart-fill"></i></span><h3>Parent portal</h3><p>See updates, goals, learning progress, and fee information.</p></article>
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-easel2-fill"></i></span><h3>Teacher portal</h3><p>Manage classes, attendance, activities, exams, and milestones.</p></article>
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-file-earmark-bar-graph-fill"></i></span><h3>Progress reports</h3><p>Make learner progress easier to review and share with the team.</p></article>
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-chat-dots-fill"></i></span><h3>Communication center</h3><p>Connect teacher check-ins with thoughtful family responses.</p></article>
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-trophy-fill"></i></span><h3>Achievement tracking</h3><p>Recognize completed activities, effort, and goals reached.</p></article>
                    <article class="feature-card" data-reveal><span class="card-icon"><i class="bi bi-signpost-split-fill"></i></span><h3>Personalized learning paths</h3><p>Adapt the experience with visual, audio, and step-by-step support.</p></article>
                </div>
            </div>
        </section>

        <section class="section section-tinted" id="who-we-support">
            <div class="site-wrap">
                <div class="benefit-layout">
                    <div class="benefit-copy" data-reveal>
                        <span class="section-kicker">For every learner</span>
                        <h2>Build skills in a way that respects how each child learns.</h2>
                        <p>Progress is personal. NeuroLearn makes room for practice, reflection, and small wins—so a learner can build confidence without being rushed or compared.</p>
                        <ul class="benefit-list">
                            <li><i class="bi bi-check2-circle"></i><span>Communication practice</span></li>
                            <li><i class="bi bi-check2-circle"></i><span>Supported social learning</span></li>
                            <li><i class="bi bi-check2-circle"></i><span>Emotional check-in tools</span></li>
                            <li><i class="bi bi-check2-circle"></i><span>Personalized activities</span></li>
                            <li><i class="bi bi-check2-circle"></i><span>Confidence through practice</span></li>
                            <li><i class="bi bi-check2-circle"></i><span>Growing independence</span></li>
                        </ul>
                    </div>
                    <div class="benefit-visual" aria-hidden="true" data-reveal>
                        <div class="benefit-quote"><i class="bi bi-brightness-high-fill"></i><p>A good next step is one that feels possible for this learner, today.</p><small>Learning that starts with strengths</small></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="section" aria-labelledby="family-heading">
            <div class="site-wrap benefit-layout reverse">
                <div class="benefit-visual" aria-hidden="true" data-reveal>
                    <div class="benefit-quote"><i class="bi bi-house-heart-fill"></i><p>Be part of the progress—not just the update at the end.</p><small>Home and school, in conversation</small></div>
                </div>
                <div class="benefit-copy" data-reveal>
                    <span class="section-kicker">For parents &amp; caregivers</span>
                    <h2 id="family-heading">Feel closer to the learning happening every day.</h2>
                    <p>See what is moving forward, share context that matters, and work with educators around goals that make sense for your child.</p>
                    <ul class="benefit-list">
                        <li><i class="bi bi-check2-circle"></i><span>Progress and activity updates</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Teacher check-ins and replies</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Milestones and learning goals</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Clear learner reports</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Practical insights to discuss</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>A more connected support team</span></li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="section section-tinted" aria-labelledby="educator-heading">
            <div class="site-wrap benefit-layout">
                <div class="benefit-copy" data-reveal>
                    <span class="section-kicker">For teachers &amp; schools</span>
                    <h2 id="educator-heading">Spend less time chasing information. More time supporting learners.</h2>
                    <p>Bring essential classroom workflows together and keep learner needs, family context, and progress in view.</p>
                    <ul class="benefit-list">
                        <li><i class="bi bi-check2-circle"></i><span>Class and learner overviews</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Attendance and check-ins</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Activities, exams, and results</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Individual milestones</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Family collaboration</span></li>
                        <li><i class="bi bi-check2-circle"></i><span>Progress reporting</span></li>
                    </ul>
                </div>
                <div class="benefit-visual" aria-hidden="true" data-reveal>
                    <div class="benefit-quote"><i class="bi bi-people-fill"></i><p>One shared understanding can make support more consistent.</p><small>Tools for the people around the learner</small></div>
                </div>
            </div>
        </section>

        <section class="section" id="how-it-works">
            <div class="site-wrap">
                <div class="section-heading" data-reveal>
                    <span class="section-kicker">A practical path forward</span>
                    <h2>Start with the learner. Keep building together.</h2>
                    <p>Small, connected steps make progress easier to support at school and at home.</p>
                </div>
                <div class="steps-grid">
                    <article class="step-card" data-reveal><h3>Create a student profile</h3><p>School staff set up the learner's account and support information.</p></article>
                    <article class="step-card" data-reveal><h3>Shape a learning plan</h3><p>Choose accessible learning approaches and meaningful goals.</p></article>
                    <article class="step-card" data-reveal><h3>Track progress daily</h3><p>Record check-ins, activity, attendance, and learning results.</p></article>
                    <article class="step-card" data-reveal><h3>Collaborate with family</h3><p>Share observations and coordinate helpful next steps.</p></article>
                    <article class="step-card" data-reveal><h3>Celebrate growth</h3><p>Notice effort, completed activities, and milestones reached.</p></article>
                </div>
            </div>
        </section>

        <section class="section section-tinted" id="impact">
            <div class="site-wrap">
                <div class="section-heading" data-reveal>
                    <span class="section-kicker">Progress you can see</span>
                    <h2>Measure the things that help a support team move forward.</h2>
                    <p>NeuroLearn gives schools and families a place to follow meaningful indicators over time—not a promise that every learner's journey looks the same.</p>
                </div>
                <div class="metric-grid">
                    <article class="metric-card" data-reveal><div class="metric-value"><span data-count="4">4</span></div><h3>Connected roles</h3><p>Student, parent, teacher, and school administrator experiences.</p></article>
                    <article class="metric-card" data-reveal><div class="metric-value"><span data-count="5">5</span></div><h3>Steps in the support cycle</h3><p>From creating a profile to recognizing growth.</p></article>
                    <article class="metric-card" data-reveal><div class="metric-value"><span data-count="10" data-suffix="+">10+</span></div><h3>Everyday support tools</h3><p>Activities, goals, reports, check-ins, and more.</p></article>
                    <article class="metric-card" data-reveal><div class="metric-value"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></div><h3>Outcomes worth tracking</h3><p>Activities completed, goals achieved, family engagement, and participation.</p></article>
                </div>
                <p class="metric-disclaimer">These are platform capabilities and counts—not claims of clinical outcomes or customer results.</p>
            </div>
        </section>

        <section class="section" aria-labelledby="voices-heading">
            <div class="site-wrap">
                <div class="section-heading" data-reveal>
                    <span class="section-kicker">Designed around real needs</span>
                    <h2 id="voices-heading">A better support experience, from every perspective.</h2>
                    <p>We do not publish invented customer testimonials. These illustrative perspectives show the kinds of needs the platform is designed to support.</p>
                </div>
                <div class="voice-grid">
                    <article class="voice-card" data-reveal>
                        <div class="voice-role"><i class="bi bi-house-heart-fill"></i> Parent perspective</div>
                        <blockquote>“Help me understand what my child is working on—and how I can support the next step.”</blockquote>
                        <p>Illustrative example, not a customer testimonial.</p>
                    </article>
                    <article class="voice-card" data-reveal>
                        <div class="voice-role"><i class="bi bi-easel2-fill"></i> Teacher perspective</div>
                        <blockquote>“Give me a clearer view of each learner's strengths, goals, and daily progress.”</blockquote>
                        <p>Illustrative example, not a customer testimonial.</p>
                    </article>
                    <article class="voice-card" data-reveal>
                        <div class="voice-role"><i class="bi bi-building-fill-check"></i> School perspective</div>
                        <blockquote>“Help our teams coordinate support with information they can actually use.”</blockquote>
                        <p>Illustrative example, not a customer testimonial.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="section section-tinted" id="faq">
            <div class="site-wrap">
                <div class="section-heading" data-reveal>
                    <span class="section-kicker">Questions, answered</span>
                    <h2>Good support starts with clear information.</h2>
                </div>
                <div class="faq-list">
                    <details class="faq-item" id="privacy"><summary>How does NeuroLearn protect privacy?</summary><div class="faq-answer"><p>Accounts use role-based access, and parent views are limited to linked learners. Schools should follow their own privacy, consent, and record-retention policies when deciding what information to enter and who may access it. NeuroLearn is a learning-support tool, not a diagnostic service.</p></div></details>
                    <details class="faq-item"><summary>What progress can families and teachers track?</summary><div class="faq-answer"><p>Depending on the learner's setup, the platform can show activities, attendance and energy check-ins, exam results, learning goals, and other recorded milestones. Progress data reflects what the support team records.</p></div></details>
                    <details class="faq-item"><summary>How does a parent get access?</summary><div class="faq-answer"><p>A guardian can register, or school administration can create and link an account. Parents see only learners connected to their account.</p></div></details>
                    <details class="faq-item"><summary>How do teachers collaborate with parents?</summary><div class="faq-answer"><p>Teachers can share check-ins and progress updates. Linked parents can respond or share relevant context through their portal.</p></div></details>
                    <details class="faq-item"><summary>Does NeuroLearn diagnose or provide therapy?</summary><div class="faq-answer"><p>No. NeuroLearn supports learning routines and communication between a learner's school-home team. It does not diagnose autism, replace professional advice, or provide therapy.</p></div></details>
                    <details class="faq-item" id="terms"><summary>Where can I find terms of use?</summary><div class="faq-answer"><p>NeuroLearn access is provided through a school or guardian account. Ask your school administrator for the applicable account, acceptable-use, consent, and data-retention terms before adding learner information.</p></div></details>
                </div>
            </div>
        </section>

        <section class="cta-section" id="contact">
            <div class="site-wrap">
                <div class="cta-panel" data-reveal>
                    <h2>Every Child Deserves The Opportunity To Thrive</h2>
                    <p>Make space for progress that is personal, support that is connected, and a next step that feels possible.</p>
                    <a class="site-button" href="{{ route('register') }}">Start Your Journey <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                    <p class="mt-3 mb-0 small" style="font-size:.78rem">For school or staff access, contact your school administrator.</p>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="site-wrap">
            <div class="footer-grid">
                <div>
                    <a class="site-brand" href="{{ route('home') }}">
                        <span class="site-brand-mark" aria-hidden="true"><i class="bi bi-puzzle-fill"></i></span>
                        <span class="site-brand-name">NeuroLearn</span>
                    </a>
                    <p class="footer-brand-copy">A connected learning-support platform for autistic learners, families, and educators. Built to support growth—not define a child by a diagnosis.</p>
                </div>
                <nav class="footer-column" aria-label="About NeuroLearn">
                    <h2>About</h2>
                    <a href="#about">Our approach</a>
                    <a href="#who-we-support">Who we support</a>
                    <a href="#contact">Contact your school</a>
                </nav>
                <nav class="footer-column" aria-label="Platform resources">
                    <h2>Platform</h2>
                    <a href="#platform">Features</a>
                    <a href="#how-it-works">How it works</a>
                    <a href="#faq">FAQs &amp; resources</a>
                </nav>
                <nav class="footer-column" aria-label="Account and policies">
                    <h2>Account &amp; policies</h2>
                    <a href="{{ route('login') }}">Sign in</a>
                    <a href="#privacy">Privacy information</a>
                    <a href="#terms">Terms information</a>
                </nav>
            </div>
            <div class="footer-bottom">
                <span>© {{ date('Y') }} NeuroLearn. A more supportive path, together.</span>
                <div class="footer-social" aria-label="Share NeuroLearn">
                    <span>Share:</span>
                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url('/')) }}" target="_blank" rel="noopener noreferrer" aria-label="Share NeuroLearn on LinkedIn">LinkedIn</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url('/')) }}" target="_blank" rel="noopener noreferrer" aria-label="Share NeuroLearn on Facebook">Facebook</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
