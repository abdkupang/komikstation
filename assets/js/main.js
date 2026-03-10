/**
 * KomikStation — Main Client-Side Logic
 * Handles: Slider, Star Rating, AJAX Comments/Bookmarks, Mobile Menu, Toasts
 */

document.addEventListener('DOMContentLoaded', () => {

    // ---- Mobile Menu ----
    const hamburger = document.getElementById('hamburger');
    const sidebar = document.getElementById('mobile-sidebar');
    const overlay = document.getElementById('mobile-overlay');
    const sidebarClose = document.getElementById('sidebar-close');

    function openSidebar() {
        sidebar?.classList.add('active');
        overlay?.classList.add('active');
        overlay.style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar?.classList.remove('active');
        overlay?.classList.remove('active');
        document.body.style.overflow = '';
        setTimeout(() => { if (overlay) overlay.style.display = 'none'; }, 300);
    }

    hamburger?.addEventListener('click', openSidebar);
    sidebarClose?.addEventListener('click', closeSidebar);
    overlay?.addEventListener('click', closeSidebar);

    // ---- Dropdown (desktop) ----
    document.querySelectorAll('.dropdown-trigger').forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            e.stopPropagation();
            const dropdown = trigger.closest('.nav-dropdown');
            document.querySelectorAll('.nav-dropdown.open').forEach(d => {
                if (d !== dropdown) d.classList.remove('open');
            });
            dropdown.classList.toggle('open');
        });
    });

    document.addEventListener('click', () => {
        document.querySelectorAll('.nav-dropdown.open').forEach(d => d.classList.remove('open'));
    });

    // ---- Hero Slider ----
    const slides = document.querySelectorAll('.slide');
    const dots = document.querySelectorAll('.dot');
    const prevBtn = document.getElementById('slider-prev');
    const nextBtn = document.getElementById('slider-next');
    let currentSlide = 0;
    let sliderInterval;

    function goToSlide(index) {
        if (slides.length === 0) return;
        slides.forEach(s => s.classList.remove('active'));
        dots.forEach(d => d.classList.remove('active'));
        currentSlide = (index + slides.length) % slides.length;
        slides[currentSlide].classList.add('active');
        if (dots[currentSlide]) dots[currentSlide].classList.add('active');
    }

    function startAutoSlide() {
        sliderInterval = setInterval(() => goToSlide(currentSlide + 1), 5000);
    }

    function resetAutoSlide() {
        clearInterval(sliderInterval);
        startAutoSlide();
    }

    prevBtn?.addEventListener('click', () => { goToSlide(currentSlide - 1); resetAutoSlide(); });
    nextBtn?.addEventListener('click', () => { goToSlide(currentSlide + 1); resetAutoSlide(); });
    dots.forEach(dot => {
        dot.addEventListener('click', () => {
            goToSlide(parseInt(dot.dataset.index));
            resetAutoSlide();
        });
    });

    if (slides.length > 1) startAutoSlide();

    // ---- Star Rating Widget ----
    const ratingStars = document.querySelectorAll('.rating-stars .star');
    ratingStars.forEach(star => {
        star.addEventListener('mouseenter', () => {
            const val = parseInt(star.dataset.value);
            ratingStars.forEach(s => {
                s.classList.toggle('active', parseInt(s.dataset.value) <= val);
            });
        });

        star.addEventListener('click', () => {
            const comicId = star.closest('.rating-widget')?.dataset.comicId;
            const score = parseInt(star.dataset.value);
            if (!comicId) return;

            fetch(getBaseUrl() + 'api/rate.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ comic_id: comicId, score: score })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('Rating berhasil disimpan!', 'success');
                    const avgEl = document.querySelector('.rating-avg');
                    const countEl = document.querySelector('.rating-count');
                    if (avgEl) avgEl.textContent = parseFloat(data.avg).toFixed(1);
                    if (countEl) countEl.textContent = data.count + ' rating';
                    // Keep stars active
                    ratingStars.forEach(s => {
                        s.classList.toggle('active', parseInt(s.dataset.value) <= score);
                    });
                } else {
                    showToast(data.message || 'Gagal menyimpan rating', 'error');
                }
            })
            .catch(() => showToast('Terjadi kesalahan', 'error'));
        });
    });

    const ratingContainer = document.querySelector('.rating-stars');
    ratingContainer?.addEventListener('mouseleave', () => {
        const current = ratingContainer.dataset.userRating || 0;
        ratingStars.forEach(s => {
            s.classList.toggle('active', parseInt(s.dataset.value) <= current);
        });
    });

    // ---- Comment Form ----
    const commentForm = document.getElementById('comment-form');
    commentForm?.addEventListener('submit', (e) => {
        e.preventDefault();
        const body = commentForm.querySelector('textarea').value.trim();
        const comicId = commentForm.dataset.comicId;
        const chapterId = commentForm.dataset.chapterId || null;
        if (!body) return;

        const submitBtn = commentForm.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner"></span> Mengirim...';

        fetch(getBaseUrl() + 'api/comment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ comic_id: comicId, chapter_id: chapterId, body: body })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('Komentar berhasil ditambahkan!', 'success');
                // Add comment to list
                const list = document.querySelector('.comment-list');
                if (list) {
                    const item = document.createElement('div');
                    item.className = 'comment-item';
                    item.innerHTML = `
                        <div class="comment-header">
                            <div class="user-avatar" style="width:28px;height:28px;font-size:0.7rem">${data.comment.avatar}</div>
                            <span class="comment-username">${escapeHtml(data.comment.username)}</span>
                            <span class="comment-time">Baru saja</span>
                        </div>
                        <div class="comment-body">${escapeHtml(data.comment.body)}</div>
                    `;
                    list.prepend(item);
                }
                commentForm.querySelector('textarea').value = '';
            } else {
                showToast(data.message || 'Gagal mengirim komentar', 'error');
            }
        })
        .catch(() => showToast('Terjadi kesalahan', 'error'))
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = 'Kirim Komentar';
        });
    });

    // ---- Bookmark Toggle ----
    document.querySelectorAll('.bookmark-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const comicId = btn.dataset.comicId;
            if (!comicId) return;

            fetch(getBaseUrl() + 'api/bookmark.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ comic_id: comicId })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    btn.classList.toggle('bookmarked', data.bookmarked);
                    const label = btn.querySelector('.bookmark-label');
                    if (label) {
                        label.textContent = data.bookmarked ? 'Bookmarked' : 'Bookmark';
                    }
                    showToast(data.bookmarked ? 'Ditambahkan ke bookmark!' : 'Dihapus dari bookmark', 'success');
                } else {
                    showToast(data.message || 'Gagal', 'error');
                }
            })
            .catch(() => showToast('Terjadi kesalahan', 'error'));
        });
    });

    // ---- Detail Tabs ----
    document.querySelectorAll('.detail-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.tab;
            document.querySelectorAll('.detail-tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            tab.classList.add('active');
            document.getElementById(target)?.classList.add('active');
        });
    });

    // ---- Reader: Show/Hide Header on Scroll ----
    const readerHeader = document.querySelector('.reader-header');
    let lastScroll = 0;
    if (readerHeader) {
        window.addEventListener('scroll', () => {
            const current = window.scrollY;
            if (current > lastScroll && current > 100) {
                readerHeader.classList.add('hidden');
            } else {
                readerHeader.classList.remove('hidden');
            }
            lastScroll = current;
        });
    }

    // ---- Reader: Keyboard Navigation ----
    const prevChapter = document.getElementById('prev-chapter');
    const nextChapter = document.getElementById('next-chapter');
    if (prevChapter || nextChapter) {
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft' && prevChapter && !prevChapter.disabled) {
                window.location.href = prevChapter.href || prevChapter.dataset.href;
            }
            if (e.key === 'ArrowRight' && nextChapter && !nextChapter.disabled) {
                window.location.href = nextChapter.href || nextChapter.dataset.href;
            }
        });
    }

    // ---- Filter chips toggle ----
    document.querySelectorAll('.filter-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            chip.classList.toggle('active');
        });
    });

    // ---- Toast notification system ----
    function showToast(message, type = 'success') {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(20px)';
            toast.style.transition = 'all 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    }
    window.showToast = showToast;

    // ---- Helper: Get base URL ----
    function getBaseUrl() {
        const base = document.querySelector('link[rel="stylesheet"]')?.href || '';
        const match = base.match(/(.*\/komikstation\/)/);
        return match ? match[1] : '/komikstation/';
    }
    window.getBaseUrl = getBaseUrl;

    // ---- Helper: Escape HTML ----
    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
});
