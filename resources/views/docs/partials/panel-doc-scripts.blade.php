<script>
document.addEventListener('DOMContentLoaded', function () {
    const article = document.getElementById('panel-doc-article');
    const navLinks = Array.from(document.querySelectorAll('#panel-doc-toc a[href^="#"], #panel-doc-nav-mobile a[href^="#"]'));

    navLinks.forEach(function (link) {
        const sectionId = link.getAttribute('href')?.replace('#', '');
        if (sectionId) {
            link.dataset.sectionId = sectionId;
        }
    });

    function setActiveSection(sectionId) {
        navLinks.forEach(function (link) {
            link.classList.toggle('is-active', link.dataset.sectionId === sectionId);
        });
    }

    navLinks.forEach(function (link) {
        link.addEventListener('click', function (event) {
            const targetId = link.getAttribute('href')?.replace('#', '');
            const target = targetId ? document.getElementById(targetId) : null;
            if (!target) {
                return;
            }
            event.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            setActiveSection(targetId);
            if (history.replaceState) {
                history.replaceState(null, '', '#' + targetId);
            }
        });
    });

    const headings = article ? Array.from(article.querySelectorAll('h2[id]')) : [];
    if (headings.length && navLinks.length) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }
                setActiveSection(entry.target.id);
            });
        }, { rootMargin: '-20% 0px -60% 0px', threshold: 0 });

        headings.forEach(function (heading) {
            observer.observe(heading);
        });
    }

    const initialHash = window.location.hash.replace('#', '');
    if (initialHash && document.getElementById(initialHash)) {
        setActiveSection(initialHash);
        document.getElementById(initialHash)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else if (headings[0]) {
        setActiveSection(headings[0].id);
    }
});
</script>
