<script>
    (function () {
        const toc = document.getElementById('doc-toc');
        const sidebar = document.getElementById('doc-sidebar');
        const backdrop = document.getElementById('toc-backdrop');
        const toggle = document.getElementById('toc-toggle');
        const closeBtn = document.getElementById('toc-close');
        const progress = document.getElementById('reading-progress');
        const article = document.querySelector('.doc-content');

        function openToc() {
            sidebar?.classList.add('is-open');
            backdrop?.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
        function closeToc() {
            sidebar?.classList.remove('is-open');
            backdrop?.classList.add('hidden');
            document.body.style.overflow = '';
        }
        toggle?.addEventListener('click', openToc);
        closeBtn?.addEventListener('click', closeToc);
        backdrop?.addEventListener('click', closeToc);

        if (toc) {
            toc.querySelectorAll('a[href^="#"]').forEach(function (link) {
                link.classList.add('doc-toc-link');
                if (!link.querySelector('.toc-dot')) {
                    const dot = document.createElement('span');
                    dot.className = 'toc-dot';
                    link.prepend(dot);
                }
                link.addEventListener('click', closeToc);
            });
        }

        document.querySelectorAll('.doc-content pre').forEach(function (pre) {
            if (pre.querySelector('.code-copy-btn')) return;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'code-copy-btn';
            btn.innerHTML = '<i class="fa-regular fa-copy"></i> Copy';
            btn.addEventListener('click', function () {
                const text = pre.querySelector('code')?.innerText || pre.innerText;
                navigator.clipboard.writeText(text).then(function () {
                    btn.innerHTML = '<i class="fa-solid fa-check"></i> Copied';
                    setTimeout(function () {
                        btn.innerHTML = '<i class="fa-regular fa-copy"></i> Copy';
                    }, 1600);
                });
            });
            pre.appendChild(btn);
        });

        const headings = article ? Array.from(article.querySelectorAll('h2[id]')) : [];
        const tocLinks = toc ? Array.from(toc.querySelectorAll('a[href^="#"]')) : [];

        if (headings.length && tocLinks.length) {
            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    const id = entry.target.getAttribute('id');
                    tocLinks.forEach(function (link) {
                        link.classList.toggle('is-active', link.getAttribute('href') === '#' + id);
                    });
                });
            }, { rootMargin: '-30% 0px -55% 0px', threshold: 0 });

            headings.forEach(function (heading) { observer.observe(heading); });
        }

        function updateProgress() {
            if (!article || !progress) return;
            const rect = article.getBoundingClientRect();
            const total = article.offsetHeight - window.innerHeight;
            if (total <= 0) return;
            const scrolled = Math.min(Math.max(-rect.top, 0), total);
            progress.style.transform = 'scaleX(' + (scrolled / total) + ')';
        }
        window.addEventListener('scroll', updateProgress, { passive: true });
        updateProgress();
    })();
</script>
