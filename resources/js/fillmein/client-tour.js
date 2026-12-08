/**
 * Samouczek edytora klienta: dymki krok po kroku („Wstecz” / „Dalej” / „Pomiń”).
 *
 * - Pokazuje się przy każdej wizycie (nowa karta / ponowne otwarcie linku), ale tylko raz na kartę przeglądarki,
 *   żeby nie wracał przy przechodzeniu między podstronami.
 * - Klient może go wyłączyć („Nie pokazuj więcej”) — zapis w localStorage tego urządzenia.
 * - Kroki, których element nie istnieje lub jest niewidoczny na danej podstronie, są pomijane.
 */
const EDITOR_STEPS = [
  {
    title: 'Witaj!',
    text: 'Tu uzupełnisz treści do swojej strony. Pokażemy Ci w kilku krokach, jak to działa — zajmie to chwilę.',
  },
  {
    target: 'nav[aria-label="Podstrony"]',
    title: 'Podstrony',
    text: 'Lista podstron do uzupełnienia. Możesz przechodzić między nimi w dowolnej kolejności.',
  },
  {
    // Bez wymaganego elementu: krok pokazuje się zawsze, z przykładem w dymku; gdy plus jest na liście — wskazuje go.
    target: '[data-duplicable-badge]',
    optional: true,
    example: 'duplicable',
    title: 'Podstrony do powielenia',
    text: 'Podstrona z zielonym plusem to taka, którą możesz powielić — np. gdy masz kilka produktów tego samego typu. Kolejną dodasz przyciskiem na dole tej podstrony.',
  },
  {
    target: 'nav[aria-label="Sekcje tej podstrony"]',
    title: 'Sekcje podstrony',
    text: 'Każda podstrona składa się z sekcji. Kliknij numer, aby przejść od razu do wybranej.',
  },
  {
    target: 'section figure',
    title: 'Projekt sekcji',
    text: 'Tak wygląda ta część strony w projekcie. Kliknij obrazek, aby go powiększyć.',
  },
  {
    target: '[data-field-id]',
    title: 'Pola do uzupełnienia',
    text: 'Wpisz tu swoją treść. Szary tekst w polu to podpowiedź z projektu — możesz go zastąpić własnym.',
  },
  {
    target: '[data-progress-key="page"]',
    title: 'Postęp',
    text: 'Wszystko zapisuje się samo, bez przycisku „Zapisz”. Tu widzisz, ile zostało do uzupełnienia.',
  },
  {
    target: '[data-section-note-add]',
    title: 'Coś więcej?',
    text: 'Masz treść, której nie ma w projekcie, albo uwagę do sekcji? Dodaj ją tutaj.',
  },
  {
    target: '[data-client-page-actions]',
    title: 'Kolejne podstrony',
    text: 'Tu możesz dodać kolejną podstronę tego samego typu, np. dla następnego produktu.',
  },
  {
    title: 'Gotowe!',
    text: 'Do edytora możesz wrócić w każdej chwili przez ten sam link. Samouczek uruchomisz ponownie przyciskiem „Samouczek” u góry strony.',
  },
];


const REVIEW_STEPS = [
  {
    title: 'Witaj!',
    text: 'Tu przejrzysz projekt strony i zostawisz swoje uwagi. Pokażemy Ci w kilku krokach, jak to działa.',
  },
  {
    target: '[data-guest-name-form]',
    title: 'Jak Cię podpisać?',
    text: 'Wpisz swoje imię, żeby zespół wiedział, od kogo są uwagi. Nie zakładamy konta.',
  },
  {
    target: '[data-screen-tabs]',
    title: 'Ekrany projektu',
    text: 'Przełączaj ekrany tutaj albo strzałkami ← → na klawiaturze.',
  },
  {
    target: '[data-pin-surface]',
    title: 'Dodawanie uwag',
    text: 'Kliknij w dowolne miejsce projektu, aby postawić pinezkę i opisać, co chcesz zmienić.',
  },
  {
    target: '[data-pin]',
    title: 'Pinezki',
    text: 'Kliknij pinezkę, aby zobaczyć wątek i odpowiedzieć.',
  },
  {
    target: '[data-comment-whole]',
    title: 'Uwaga do całego ekranu',
    text: 'Masz uwagę ogólną, bez wskazywania konkretnego miejsca? Dodaj ją tutaj.',
  },
  {
    target: '#uwagi',
    title: 'Lista uwag',
    text: 'Tu znajdziesz wszystkie uwagi i odpowiedzi zespołu.',
  },
  {
    target: '[data-decision-card]',
    title: 'Akceptacja',
    text: 'Gdy projekt jest gotowy, zaakceptuj go albo poproś o zmiany.',
  },
  {
    title: 'Gotowe!',
    text: 'Do recenzji wrócisz w każdej chwili przez ten sam link. Samouczek uruchomisz ponownie przyciskiem „Samouczek” u góry strony.',
  },
];

const TOURS = { editor: EDITOR_STEPS, review: REVIEW_STEPS };

const PAD = 8;

function visible(el) {
  return el && el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
}

function storage(kind, action, key, value) {
  try {
    const store = kind === 'local' ? localStorage : sessionStorage;

    if (action === 'get') return store.getItem(key);
    if (action === 'set') store.setItem(key, value);
    if (action === 'remove') store.removeItem(key);
  } catch {
    // bez dostępu do storage samouczek po prostu pokaże się ponownie
  }

  return null;
}

export function clientTour({ tour = 'editor' } = {}) {
  // Osobne klucze dla każdego samouczka — wyłączenie jednego nie wyłącza drugiego (edytor zachowuje stare klucze).
  const OFF_KEY = tour === 'editor' ? 'fmi:tour-off' : `fmi:tour-off:${tour}`;
  const SEEN_KEY = tour === 'editor' ? 'fmi:tour-seen' : `fmi:tour-seen:${tour}`;
  const STEPS = TOURS[tour] ?? EDITOR_STEPS;

  return {
    open: false,
    steps: [],
    index: 0,
    off: false,
    hole: null,
    tracking: false,
    bubble: { top: 0, left: 0, placement: 'center' },

    init() {
      this.off = storage('local', 'get', OFF_KEY) === '1';
      if (!this.off && storage('session', 'get', SEEN_KEY) !== '1') {
        // Chwila na wczytanie obrazków i Alpine, żeby pozycje elementów były już ostateczne.
        setTimeout(() => this.start(), 600);
      }
    },

    get step() {
      return this.steps[this.index] ?? {};
    },

    get isLast() {
      return this.index >= this.steps.length - 1;
    },

    start() {
      this.steps = STEPS.filter((step) => !step.target || step.optional || visible(document.querySelector(step.target)));
      this.index = 0;
      this.open = true;
      storage('session', 'set', SEEN_KEY, '1');
      this.show();
    },

    next() {
      if (this.isLast) {
        this.close();

        return;
      }

      this.index++;
      this.show();
    },

    back() {
      if (this.index > 0) {
        this.index--;
        this.show();
      }
    },

    close() {
      this.open = false;
      this.hole = null;
      storage('local', this.off ? 'set' : 'remove', OFF_KEY, '1');
    },

    toggleOff() {
      storage('local', this.off ? 'set' : 'remove', OFF_KEY, '1');
    },

    show() {
      const el = this.step.target ? document.querySelector(this.step.target) : null;

      if (el) {
        const rect = el.getBoundingClientRect();
        const header = this.headerHeight();
        // Wysoki element (np. cały projekt) — pokazujemy jego początek pod nagłówkiem, niski — na środku ekranu.
        const top = rect.height > (window.innerHeight - header) * 0.6
          ? window.scrollY + rect.top - header - 24
          : window.scrollY + rect.top - (window.innerHeight - rect.height) / 2;
        window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
      }

      this.track();
      this.$nextTick(() => this.$refs.next?.focus({ preventScroll: true }));
    },

    // Pozycję liczymy w każdej klatce, dopóki samouczek jest otwarty — podświetlenie nadąża za płynnym
    // przewijaniem, doładowanymi obrazkami i zmianą układu.
    track() {
      if (this.tracking) return;
      this.tracking = true;
      const loop = () => {
        if (!this.open) {
          this.tracking = false;
          return;
        }
        this.place();
        requestAnimationFrame(loop);
      };
      requestAnimationFrame(loop);
    },

    headerHeight() {
      const header = document.querySelector('header.sticky');

      return header ? header.getBoundingClientRect().height : 0;
    },

    place() {
      const el = this.step.target ? document.querySelector(this.step.target) : null;

      if (!el || !visible(el)) {
        this.hole = null;
        this.bubble = { top: 0, left: 0, placement: 'center' };

        return;
      }

      const rect = el.getBoundingClientRect();
      const viewTop = this.headerHeight() + PAD;
      const viewBottom = window.innerHeight - PAD;
      const width = this.$refs.bubble?.offsetWidth || Math.min(384, window.innerWidth - 32);
      const height = this.$refs.bubble?.offsetHeight || 220;
      const gap = 12;

      // Podświetlamy tylko widoczną część elementu (wysokie elementy wychodzą poza ekran).
      const top = Math.max(rect.top - PAD, viewTop);
      const bottom = Math.min(rect.bottom + PAD, viewBottom);
      this.hole = bottom > top
        ? { top, left: rect.left - PAD, width: rect.width + PAD * 2, height: bottom - top }
        : null;

      let bubbleTop;
      if (bottom + gap + height <= viewBottom) bubbleTop = bottom + gap;
      else if (top - gap - height >= viewTop) bubbleTop = top - gap - height;
      else bubbleTop = Math.min(Math.max(viewTop + gap, bottom - height - gap), viewBottom - height); // na elemencie

      const left = Math.min(Math.max(16, rect.left), window.innerWidth - width - 16);
      const next = { top: Math.round(bubbleTop), left: Math.round(left), placement: 'anchored' };

      if (next.top !== this.bubble.top || next.left !== this.bubble.left || this.bubble.placement !== 'anchored') this.bubble = next;
    },

    keydown(event) {
      if (!this.open) return;
      if (event.key === 'Escape') this.close();
      if (event.key === 'ArrowRight') this.next();
      if (event.key === 'ArrowLeft') this.back();
    },
  };
}
