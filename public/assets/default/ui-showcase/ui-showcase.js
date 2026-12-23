/* Витрина UI-компонентов (Extensions/Content/tpl/ui.tpl): поведение страницы на Alpine.js. Подключается до alpine.min.js.
 * Страницу целиком рисует PHP; здесь только меню (разделы, группы и поиск), тема страницы и вкладки тем. */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('uiShowcase', () => ({
        // тема страницы (светлая или тёмная), хранится в браузере
        theme: 'light',
        // что показывать в вариантах: both, light, dark
        mode: 'both',
        query: '',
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

        // разделы и группы меню — <details>: открыт один раздел и в нём одна группа, поэтому меню остаётся коротким
        initNav() {
            const nav = this.$refs.nav;
            nav.querySelectorAll('summary').forEach((summary) => {
                summary.addEventListener('click', () => this.closeSiblings(summary));
            });

            // меню остаётся на том же месте после перехода, текущий пункт всегда виден
            nav.scrollTop = this.read(sessionStorage, 'sfShowcaseNavScroll', 0);
            window.addEventListener('pagehide', () => {
                try {
                    sessionStorage.setItem('sfShowcaseNavScroll', nav.scrollTop);
                } catch (e) {
                    // не критично
                }
            });
            requestAnimationFrame(() => this.showCurrent());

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

        // меню на телефоне: до раскрытия оно скрыто, поэтому прокрутка к текущему пункту - после показа
        toggleMenu() {
            this.isMenuOpen = !this.isMenuOpen;
            if (this.isMenuOpen) {
                this.$nextTick(() => this.showCurrent());
            }
        },

        // прокручивает меню к текущему пункту, если он не виден (сверху его закрывает прилипший заголовок раздела)
        showCurrent() {
            const nav = this.$refs.nav;
            const link = nav.querySelector('.docs-nav__link_active');
            if (!link) {
                return;
            }
            const box = link.getBoundingClientRect();
            const area = nav.getBoundingClientRect();
            const top = area.top + link.closest('[data-nav-section]').querySelector('summary').offsetHeight;
            if (box.top < top || box.bottom > area.bottom) {
                nav.scrollTop += box.top - area.top - nav.clientHeight / 2;
            }
        },

        // закрывает соседей открываемого раздела или группы; нажатый заголовок остаётся под курсором
        closeSiblings(summary) {
            const details = summary.parentElement;
            if (details.open || this.query.trim() !== '') {
                return;
            }
            const nav = this.$refs.nav;
            const isSection = details.hasAttribute('data-nav-section');
            const siblings = isSection
                ? nav.querySelectorAll('[data-nav-section][open]')
                : details.closest('[data-nav-section]').querySelectorAll('[data-nav-group][open]');
            const before = summary.getBoundingClientRect().top;
            siblings.forEach((sibling) => { sibling.open = false; });
            nav.scrollTop += summary.getBoundingClientRect().top - before;
        },

        // поиск по названию компонента, группы и раздела: все слова запроса должны найтись
        filterNav() {
            const words = this.query.trim().toLowerCase().split(/\s+/).filter(Boolean);
            const nav = this.$refs.nav;
            nav.querySelectorAll('[data-nav-item]').forEach((item) => {
                item.hidden = !words.every((word) => item.dataset.navItem.includes(word));
            });
            nav.querySelectorAll('[data-nav-group], [data-nav-section]').forEach((details) => {
                const isFound = !!details.querySelector('[data-nav-item]:not([hidden])');
                const box = details.hasAttribute('data-nav-group') ? details.parentElement : details;
                box.hidden = !isFound;
                details.open = words.length ? isFound : details.hasAttribute('data-nav-current');
            });
            this.isNothingFound = !nav.querySelector('[data-nav-section]:not([hidden])');
            this.markFound(words.length ? 0 : -1);
            if (!words.length) {
                this.showCurrent();
            }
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
    }));
});
