/* Витрина UI-компонентов (Extensions/Content/tpl/ui.tpl): поведение страницы на Alpine.js. Подключается до alpine.min.js.
 * Страницу целиком рисует PHP; здесь только меню (группы и поиск), тема страницы, вкладки тем и подсветка раздела
 * в «На странице». */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('uiShowcase', () => ({
        // тема страницы (светлая или тёмная), хранится в браузере
        theme: 'light',
        // что показывать в вариантах: both, light, dark
        mode: 'both',
        query: '',
        active: '',
        // меню на телефоне раскрыто
        isMenuOpen: false,
        isNothingFound: false,
        foundIndex: -1,

        init() {
            try {
                this.theme = localStorage.getItem('sfShowcaseTheme') === 'dark' ? 'dark' : 'light';
                this.mode = localStorage.getItem('sfShowcaseMode') || 'both';
            } catch (e) {
                // хранилище недоступно - остаются значения по умолчанию
            }
            this.initNav();
            this.observeSections();
        },

        setTheme(theme) {
            this.theme = theme;
            this.store('sfShowcaseTheme', theme);
        },

        setMode(mode) {
            this.mode = mode;
            this.store('sfShowcaseMode', mode);
        },

        store(key, value) {
            try {
                localStorage.setItem(key, value);
            } catch (e) {
                // не критично
            }
        },

        // группы меню — <details>; раскрытые хранятся в браузере, группа текущей страницы раскрыта всегда
        initNav() {
            const nav = this.$refs.nav;
            const opened = this.read(localStorage, 'sfShowcaseNavOpen', []);
            nav.querySelectorAll('[data-nav-group]').forEach((group) => {
                group.open = group.hasAttribute('data-nav-current') || opened.includes(group.dataset.navGroup);
                group.addEventListener('toggle', () => this.saveOpened());
            });

            // меню остаётся на том же месте после перехода, текущий пункт всегда виден
            const side = nav.closest('.docs-side');
            side.scrollTop = this.read(sessionStorage, 'sfShowcaseNavScroll', 0);
            window.addEventListener('pagehide', () => sessionStorage.setItem('sfShowcaseNavScroll', side.scrollTop));
            requestAnimationFrame(() => {
                const link = nav.querySelector('.docs-nav__link_active');
                if (!link) {
                    return;
                }
                const box = link.getBoundingClientRect();
                const area = side.getBoundingClientRect();
                const top = area.top + side.querySelector('.docs-tools').offsetHeight;
                if (box.top < top || box.bottom > area.bottom) {
                    side.scrollTop += box.top - area.top - side.clientHeight / 2;
                }
            });

            this.$watch('query', () => this.filterNav());
            document.addEventListener('keydown', (event) => {
                if (event.key === '/' && !event.target.closest('input, textarea, select, [contenteditable]')) {
                    event.preventDefault();
                    this.$refs.search.focus();
                }
            });
        },

        read(storage, key, fallback) {
            try {
                return JSON.parse(storage.getItem(key)) ?? fallback;
            } catch (e) {
                return fallback;
            }
        },

        saveOpened() {
            // раскрытое поиском не запоминается
            if (this.query.trim() !== '') {
                return;
            }
            const opened = [...this.$refs.nav.querySelectorAll('[data-nav-group][open]')].map((group) => group.dataset.navGroup);
            this.store('sfShowcaseNavOpen', JSON.stringify(opened));
        },

        closeAll() {
            this.query = '';
            this.$refs.nav.querySelectorAll('[data-nav-group]').forEach((group) => { group.open = false; });
            this.store('sfShowcaseNavOpen', '[]');
        },

        // поиск по названию компонента, группы и раздела: все слова запроса должны найтись
        filterNav() {
            const words = this.query.trim().toLowerCase().split(/\s+/).filter(Boolean);
            const nav = this.$refs.nav;
            nav.querySelectorAll('[data-nav-item]').forEach((item) => {
                item.hidden = !words.every((word) => item.dataset.navItem.includes(word));
            });
            const opened = this.read(localStorage, 'sfShowcaseNavOpen', []);
            nav.querySelectorAll('[data-nav-group]').forEach((group) => {
                const isFound = !!group.querySelector('[data-nav-item]:not([hidden])');
                group.parentElement.hidden = !isFound;
                group.open = words.length
                    ? isFound
                    : group.hasAttribute('data-nav-current') || opened.includes(group.dataset.navGroup);
            });
            nav.querySelectorAll('[data-nav-section]').forEach((section) => {
                section.hidden = !section.querySelector('[data-nav-item]:not([hidden])');
            });
            this.isNothingFound = !nav.querySelector('[data-nav-section]:not([hidden])');
            this.markFound(words.length ? 0 : -1);
        },

        foundLinks() {
            return [...this.$refs.nav.querySelectorAll('[data-nav-item]:not([hidden]) > a')];
        },

        markFound(index) {
            this.foundIndex = index;
            this.foundLinks().forEach((link, i) => link.classList.toggle('docs-nav__link_found', i === index));
            this.$refs.nav.querySelector('.docs-nav__link_found')?.scrollIntoView({block: 'nearest'});
        },

        moveFound(step) {
            const count = this.foundLinks().length;
            if (this.query.trim() !== '' && count) {
                this.markFound((this.foundIndex + step + count) % count);
            }
        },

        openFound() {
            const link = this.query.trim() !== '' && this.foundLinks()[this.foundIndex];
            if (link) {
                window.location.href = link.href;
            }
        },

        observeSections() {
            const sections = document.querySelectorAll('[data-docs-section]');
            if (!sections.length || !('IntersectionObserver' in window)) {
                return;
            }
            this.active = sections[0].id;
            const observer = new IntersectionObserver((entries) => {
                for (const entry of entries) {
                    if (entry.isIntersecting) {
                        this.active = entry.target.id;
                    }
                }
            }, {rootMargin: '0px 0px -70% 0px'});
            sections.forEach((section) => observer.observe(section));
        },
    }));
});
