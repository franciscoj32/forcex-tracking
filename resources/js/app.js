import './bootstrap';

// Registra las fuentes en el manifest de Vite para poder precargarlas en el <head>.
import.meta.glob(['../fonts/*.woff2']);

import Alpine from 'alpinejs';
import flatpickr from 'flatpickr';
import {
    Anchor,
    ArrowRight,
    BadgeCheck,
    Clock3,
    Container,
    createIcons,
    Download,
    FileCheck,
    FlagTriangleRight,
    MapPinned,
    PackageCheck,
    Plane,
    PlaneLanding,
    PlaneTakeoff,
    Ship,
    Trash2,
    Truck,
    Warehouse,
} from 'lucide';

window.Alpine = Alpine;

Alpine.data('filterCombobox', (config = {}) => ({
    options: config.options ?? [],
    value: String(config.value ?? ''),
    placeholder: config.placeholder ?? 'Seleccionar',
    searchPlaceholder: config.searchPlaceholder ?? 'Buscar...',
    emptyText: config.emptyText ?? 'No hay resultados.',
    allLabel: config.allLabel ?? 'Todos',
    searchEnabled: config.searchEnabled ?? false,
    query: '',
    open: false,
    activeIndex: -1,

    init() {
        this.value = String(this.value ?? '');
    },

    get selectedOption() {
        return this.options.find((option) => String(option.value) === this.value) ?? null;
    },

    get buttonLabel() {
        return this.selectedOption?.label ?? this.allLabel ?? this.placeholder;
    },

    get filteredOptions() {
        if (!this.searchEnabled || this.query.trim() === '') {
            return this.options;
        }

        const term = this.query.trim().toLowerCase();

        return this.options.filter((option) => option.label.toLowerCase().includes(term));
    },

    toggle() {
        this.open ? this.closePanel() : this.openPanel();
    },

    openPanel() {
        this.open = true;
        this.activeIndex = this.filteredOptions.findIndex((option) => String(option.value) === this.value);

        this.$nextTick(() => {
            if (this.searchEnabled) {
                this.$refs.searchInput?.focus();
                this.$refs.searchInput?.select();
            }
        });
    },

    closePanel() {
        this.open = false;
        this.query = '';
        this.activeIndex = -1;
    },

    choose(option) {
        this.value = String(option.value);
        this.closePanel();
    },

    clear() {
        this.value = '';
        this.closePanel();
    },

    move(step) {
        if (!this.open) {
            this.openPanel();
            return;
        }

        const total = this.filteredOptions.length;
        if (total === 0) {
            return;
        }

        if (this.activeIndex === -1) {
            this.activeIndex = step > 0 ? 0 : total - 1;
        } else {
            this.activeIndex = (this.activeIndex + step + total) % total;
        }

        this.$nextTick(() => {
            this.$refs.optionNodes?.[this.activeIndex]?.scrollIntoView({ block: 'nearest' });
        });
    },

    confirmActive() {
        if (!this.open) {
            this.openPanel();
            return;
        }

        const option = this.filteredOptions[this.activeIndex];
        if (option) {
            this.choose(option);
        }
    },
}));

Alpine.data('formAutocomplete', (config = {}) => ({
    options: config.options ?? [],
    value: String(config.value ?? ''),
    placeholder: config.placeholder ?? '',
    searchPlaceholder: config.searchPlaceholder ?? 'Buscar...',
    emptyText: config.emptyText ?? 'No hay coincidencias.',
    open: false,
    activeIndex: -1,

    get filteredOptions() {
        const term = this.value.trim().toLowerCase();

        if (term === '') {
            return this.options;
        }

        return this.options.filter((option) => option.label.toLowerCase().includes(term));
    },

    openPanel() {
        this.open = true;
        this.activeIndex = this.filteredOptions.findIndex((option) => option.label.toLowerCase() === this.value.trim().toLowerCase());
    },

    closePanel() {
        this.open = false;
        this.activeIndex = -1;
    },

    move(step) {
        if (!this.open) {
            this.openPanel();
            return;
        }

        const total = this.filteredOptions.length;
        if (total === 0) {
            return;
        }

        if (this.activeIndex === -1) {
            this.activeIndex = step > 0 ? 0 : total - 1;
        } else {
            this.activeIndex = (this.activeIndex + step + total) % total;
        }

        this.$nextTick(() => {
            this.$refs.optionNodes?.[this.activeIndex]?.scrollIntoView({ block: 'nearest' });
        });
    },

    confirmActive() {
        if (!this.open) {
            this.openPanel();
            return;
        }

        const option = this.filteredOptions[this.activeIndex];
        if (option) {
            this.pick(option.label);
        } else {
            this.closePanel();
        }
    },

    pick(label) {
        this.value = label;
        this.closePanel();
    },
}));

Alpine.data('formDatePicker', (config = {}) => ({
    picker: null,
    init() {
        this.picker = flatpickr(this.$refs.input, {
            allowInput: true,
            altInput: true,
            altInputClass: 'fx-input fx-date-alt-input',
            altFormat: config.enableTime ? 'd/m/Y H:i' : 'd/m/Y',
            dateFormat: config.enableTime ? 'Y-m-d H:i:S' : 'Y-m-d',
            enableTime: Boolean(config.enableTime),
            time_24hr: true,
            minuteIncrement: 5,
            defaultDate: config.value || null,
            locale: {
                firstDayOfWeek: 1,
            },
            onReady: (_selectedDates, _dateStr, instance) => {
                if (instance.altInput) {
                    instance.altInput.placeholder = config.placeholder || '';
                }
            },
            onOpen: () => {
                this.$refs.wrapper?.setAttribute('data-open', 'true');
            },
            onClose: () => {
                this.$refs.wrapper?.setAttribute('data-open', 'false');
            },
        });
    },

    open() {
        this.picker?.open();
    },
}));

// Formulario de cotizacion: busca el RUC entre los clientes, lineas de tarifa y totales con IGV.
Alpine.data('quotationForm', (config = {}) => ({
    lookupUrl: config.lookupUrl,
    igvRate: Number(config.igvRate ?? 0.18),
    concepts: config.concepts ?? [],
    customer: Object.assign({ ruc: '', razon_social: '', direccion: '', contacto_nombre: '', contacto_correo: '', contacto_telefono: '' }, config.customer ?? {}),
    rows: (config.rows ?? []).length ? config.rows : [],
    lookup: { state: config.linked ? 'found' : '', contacts: [], name: '' },
    lastRuc: '',

    init() {
        if (this.rows.length === 0) {
            this.add();
        }
        this.lastRuc = this.customer.ruc;
    },

    blankRow(currency = 'USD') {
        return { rate_concept_id: '', descripcion: '', cantidad: '1', precio_unitario: '', moneda: currency, afecto_igv: true };
    },

    add() {
        const last = this.rows[this.rows.length - 1];
        this.rows.push(this.blankRow(last ? last.moneda : 'USD'));
    },

    remove(index) {
        this.rows.splice(index, 1);
        if (this.rows.length === 0) {
            this.add();
        }
    },

    // Al elegir un concepto se usa su nombre. El flete internacional es inafecto a IGV.
    pickConcept(row) {
        const concept = this.concepts.find((item) => String(item.id) === String(row.rate_concept_id));
        if (!concept) {
            return;
        }
        row.descripcion = concept.nombre;
        row.afecto_igv = !/flete/i.test(concept.nombre);
    },

    async findRuc() {
        const ruc = (this.customer.ruc || '').replace(/\D+/g, '');
        this.customer.ruc = ruc;
        if (ruc.length !== 11) {
            this.lookup.state = ruc.length ? 'invalid' : '';
            return;
        }
        if (ruc === this.lastRuc && this.lookup.state !== '' && this.lookup.state !== 'invalid') {
            return;
        }
        this.lastRuc = ruc;
        this.lookup.state = 'loading';
        try {
            const response = await fetch(`${this.lookupUrl}?ruc=${ruc}`, { headers: { Accept: 'application/json' } });
            const data = await response.json();
            if (!data.found) {
                this.lookup = { state: 'missing', contacts: [], name: '' };
                return;
            }
            if (data.blocked) {
                this.lookup = { state: 'blocked', contacts: [], name: '', message: data.message };
                return;
            }
            const client = data.client;
            this.lookup = { state: 'found', contacts: client.contacts, name: client.razon_social, stage: data.stage };
            this.customer.razon_social = client.razon_social;
            this.customer.direccion = client.direccion || '';
            const main = client.contacts[0];
            this.customer.contacto_nombre = main ? main.nombre : '';
            this.customer.contacto_correo = main ? main.correo || '' : client.correo || '';
            this.customer.contacto_telefono = main ? main.telefono || '' : client.telefono || '';
        } catch (error) {
            this.lookup = { state: 'error', contacts: [], name: '' };
        }
    },

    pickContact(event) {
        const contact = this.lookup.contacts[event.target.value];
        if (!contact) {
            return;
        }
        this.customer.contacto_nombre = contact.nombre;
        this.customer.contacto_correo = contact.correo || '';
        this.customer.contacto_telefono = contact.telefono || '';
    },

    lineTotal(row) {
        return (parseFloat(row.cantidad) || 0) * (parseFloat(row.precio_unitario) || 0);
    },

    currencies() {
        return ['USD', 'PEN'].filter((currency) => this.rows.some((row) => row.moneda === currency));
    },

    totals(currency) {
        const rows = this.rows.filter((row) => row.moneda === currency);
        const subtotal = rows.reduce((sum, row) => sum + this.lineTotal(row), 0);
        const igv = rows.filter((row) => row.afecto_igv).reduce((sum, row) => sum + this.lineTotal(row) * this.igvRate, 0);
        return { subtotal, igv, total: subtotal + igv };
    },

    money(amount, currency) {
        const symbol = currency === 'PEN' ? 'S/' : 'US$';
        return `${symbol} ${amount.toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    },
}));

/* ------------------------------------------------------------------------
 * Modulo de Productividad (solo se usa si el modulo esta encendido)
 * --------------------------------------------------------------------- */

const jsonHeaders = { headers: { Accept: 'application/json' } };

// Avisos de la esquina compartidos (campanita y chat): maximo 3, se van solos.
Alpine.store('fxToasts', {
    items: [],
    seen: new Set(),

    /** Devuelve true si el aviso es nuevo y se mostro. */
    push(notice) {
        if (this.seen.has(notice.id)) {
            return false;
        }
        this.seen.add(notice.id);
        if (this.items.length >= 3) {
            this.dismiss(this.items[0]);
        }
        this.items.push({ ...notice, key: `${notice.id}-${Date.now()}`, show: false, timer: null });
        // Se toma el objeto reactivo para que la entrada se anime.
        const toast = this.items[this.items.length - 1];
        requestAnimationFrame(() => {
            toast.show = true;
        });
        this.schedule(toast, 6000);

        return true;
    },

    schedule(toast, ms) {
        clearTimeout(toast.timer);
        toast.timer = setTimeout(() => this.dismiss(toast), ms);
    },

    pause(toast) {
        clearTimeout(toast.timer);
    },

    resume(toast) {
        this.schedule(toast, 2500);
    },

    dismiss(toast) {
        if (!toast) {
            return;
        }
        clearTimeout(toast.timer);
        toast.show = false;
        setTimeout(() => {
            this.items = this.items.filter((item) => item.key !== toast.key);
        }, 250);
    },

    open(toast) {
        this.dismiss(toast);
        if (toast.chat_user) {
            window.dispatchEvent(new CustomEvent('open-chat', { detail: toast.chat_user }));
        } else if (toast.url) {
            window.location.href = toast.url;
        }
    },
});

// Post-it flotante: tareas de hoy, se arrastra, se minimiza y recuerda su lugar.
Alpine.data('stickyNote', (config = {}) => ({
    tasks: config.tasks ?? [],
    storeUrl: config.storeUrl,
    key: `fx-postit-${config.userId}`,
    minimized: false,
    x: null,
    y: null,
    dragging: false,
    moved: false,
    offset: { x: 0, y: 0 },
    draft: '',
    saving: false,
    error: '',
    mobile: window.matchMedia('(max-width: 639px)').matches,

    init() {
        let saved = {};
        try {
            saved = JSON.parse(localStorage.getItem(this.key) || '{}');
        } catch (error) {
            saved = {};
        }
        // En el celular empieza minimizado para no tapar la pantalla.
        this.minimized = this.mobile ? true : Boolean(saved.minimized);
        this.x = this.mobile ? null : saved.x ?? null;
        this.y = this.mobile ? null : saved.y ?? null;
        this.$nextTick(() => this.clamp());
        window.addEventListener('resize', () => this.clamp());
    },

    get pending() {
        return this.tasks.filter((task) => !task.completada).length;
    },

    get done() {
        return this.tasks.filter((task) => task.completada).length;
    },

    position() {
        return this.x === null ? '' : `left:${this.x}px;top:${this.y}px;right:auto;bottom:auto;`;
    },

    startDrag(event) {
        if (this.mobile || (event.button !== undefined && event.button !== 0) || event.target.closest('[data-no-drag]')) {
            return;
        }
        const rect = this.$refs.box.getBoundingClientRect();
        this.offset = { x: event.clientX - rect.left, y: event.clientY - rect.top };
        this.dragging = true;
        this.moved = false;
    },

    onDrag(event) {
        if (!this.dragging) {
            return;
        }
        const rect = this.$refs.box.getBoundingClientRect();
        const nextX = event.clientX - this.offset.x;
        const nextY = event.clientY - this.offset.y;
        if (!this.moved && Math.abs(nextX - rect.left) + Math.abs(nextY - rect.top) < 4) {
            return;
        }
        this.moved = true;
        this.x = nextX;
        this.y = nextY;
        this.clamp();
    },

    endDrag() {
        if (!this.dragging) {
            return;
        }
        this.dragging = false;
        if (this.moved) {
            this.save();
        }
    },

    clamp() {
        if (this.x === null || !this.$refs.box) {
            return;
        }
        const rect = this.$refs.box.getBoundingClientRect();
        const margin = 8;
        this.x = Math.min(Math.max(margin, this.x), window.innerWidth - rect.width - margin);
        this.y = Math.min(Math.max(margin, this.y), window.innerHeight - rect.height - margin);
    },

    save() {
        localStorage.setItem(this.key, JSON.stringify({ x: this.x, y: this.y, minimized: this.minimized }));
    },

    toggleMinimized() {
        // Si se acaba de arrastrar, el clic no cuenta.
        if (this.moved) {
            this.moved = false;
            return;
        }
        this.minimized = !this.minimized;
        this.save();
        this.$nextTick(() => {
            this.clamp();
            if (!this.minimized) {
                this.$refs.draft?.focus();
            }
        });
    },

    async add() {
        const titulo = this.draft.trim();
        if (!titulo || this.saving) {
            return;
        }
        this.saving = true;
        this.error = '';
        try {
            const { data } = await window.axios.post(this.storeUrl, { titulo }, jsonHeaders);
            this.tasks.push(data.task);
            this.draft = '';
        } catch (error) {
            this.error = error.response?.data?.message || 'No se pudo guardar. Intenta otra vez.';
        } finally {
            this.saving = false;
        }
    },

    async toggle(task) {
        task.completada = !task.completada;
        try {
            const { data } = await window.axios.post(task.toggle_url, {}, jsonHeaders);
            task.completada = data.completada;
        } catch (error) {
            task.completada = !task.completada;
        }
    },

    clearDone() {
        this.tasks = this.tasks.filter((task) => !task.completada);
    },
}));

// Campanita y avisos de la esquina (sutiles: maximo 3, se van solos).
Alpine.data('notificationBell', (config = {}) => ({
    count: config.count ?? 0,
    items: [],
    open: false,
    loading: false,
    loaded: false,
    ring: false,
    key: `fx-avisos-${config.userId}`,

    init() {
        const seen = Date.parse(localStorage.getItem(this.key) || '') || 0;
        (config.recent ?? [])
            .filter((notice) => Date.parse(notice.creado) > seen)
            .forEach((notice, index) => setTimeout(() => this.toast(notice), 500 + index * 400));
        this.markSeen(config.now);

        setInterval(() => {
            if (document.visibilityState === 'visible') {
                this.poll();
            }
        }, 120000);
    },

    markSeen(timestamp) {
        if (timestamp) {
            localStorage.setItem(this.key, timestamp);
        }
    },

    async poll() {
        try {
            const { data } = await window.axios.get(config.pollUrl, { params: { desde: localStorage.getItem(this.key) || '' } });
            if (data.count > this.count) {
                this.ringBell();
            }
            this.count = data.count;
            data.nuevos.forEach((notice, index) => setTimeout(() => this.toast(notice), index * 400));
            if (data.nuevos.length) {
                this.loaded = false;
            }
            this.markSeen(data.ahora);
        } catch (error) {
            // Sin conexion: se intenta en el siguiente ciclo.
        }
    },

    async toggle() {
        this.open = !this.open;
        if (this.open && !this.loaded) {
            await this.load();
        }
    },

    async load() {
        this.loading = true;
        try {
            const { data } = await window.axios.get(config.listUrl);
            this.items = data.items;
            this.count = data.count;
            this.loaded = true;
        } catch (error) {
            this.items = [];
        } finally {
            this.loading = false;
        }
    },

    async readAll() {
        try {
            await window.axios.post(config.readAllUrl, {}, jsonHeaders);
            this.count = 0;
            this.items.forEach((item) => {
                item.leido = true;
            });
        } catch (error) {
            // Se reintenta la proxima vez.
        }
    },

    toast(notice) {
        if (Alpine.store('fxToasts').push(notice)) {
            this.ringBell();
        }
    },

    ringBell() {
        this.ring = false;
        this.$nextTick(() => {
            this.ring = true;
            setTimeout(() => {
                this.ring = false;
            }, 1000);
        });
    },
}));

// "En linea" y chat interno uno a uno. Sin websockets (hosting compartido):
// consulta cada 30 s con la ventana cerrada, 20 s con la lista abierta y 8 s
// dentro de una conversacion. Solo mientras la pestana esta a la vista.
Alpine.data('teamChat', (config = {}) => ({
    online: config.online ?? 0,
    unread: config.unread ?? 0,
    open: false,
    view: 'list',
    tab: 'online',
    loading: false,
    people: [],
    conversations: [],
    contacts: [],
    search: '',
    partner: null,
    messages: [],
    vistoHasta: null,
    canWrite: true,
    draft: '',
    sending: false,
    error: '',
    timer: null,
    key: `fx-chat-${config.userId}`,

    init() {
        const seen = Date.parse(localStorage.getItem(this.key) || '') || 0;
        (config.recent ?? [])
            .filter((notice) => Date.parse(notice.creado) > seen)
            .forEach((notice, index) => setTimeout(() => Alpine.store('fxToasts').push(notice), 700 + index * 400));
        this.markSeen(config.now);

        setInterval(() => {
            if (document.visibilityState === 'visible' && !this.open) {
                this.poll();
            }
        }, 30000);
        window.addEventListener('open-chat', (event) => this.openWith(event.detail));
    },

    markSeen(timestamp) {
        if (timestamp) {
            localStorage.setItem(this.key, timestamp);
        }
    },

    async poll() {
        try {
            const { data } = await window.axios.get(config.statusUrl, { params: { desde: localStorage.getItem(this.key) || '' } });
            this.online = data.online;
            this.unread = data.unread;
            data.nuevos.forEach((notice, index) => setTimeout(() => Alpine.store('fxToasts').push(notice), index * 400));
            this.markSeen(data.ahora);
        } catch (error) {
            // Se reintenta en el siguiente ciclo.
        }
    },

    toggle() {
        if (this.open) {
            this.close();
        } else {
            this.show();
        }
    },

    async show() {
        this.open = true;
        this.view = 'list';
        this.partner = null;
        await this.loadList();
        this.startPolling();
    },

    close() {
        this.open = false;
        this.partner = null;
        this.view = 'list';
        clearInterval(this.timer);
        this.timer = null;
    },

    startPolling() {
        clearInterval(this.timer);
        this.timer = setInterval(() => {
            if (document.visibilityState !== 'visible' || !this.open) {
                return;
            }
            if (this.view === 'conversation') {
                this.loadNew();
            } else {
                this.loadList(true);
            }
        }, this.view === 'conversation' ? 8000 : 20000);
    },

    async loadList(silent = false) {
        if (!silent) {
            this.loading = true;
        }
        try {
            const { data } = await window.axios.get(config.indexUrl);
            this.people = data.online;
            this.conversations = data.conversations;
            this.contacts = data.contacts;
            this.unread = data.unread;
            this.online = data.online.length;
            if (!silent && this.unread > 0) {
                this.tab = 'chats';
            }
        } catch (error) {
            this.error = 'No se pudo cargar el equipo.';
        } finally {
            this.loading = false;
        }
    },

    async openWith(userId) {
        this.open = true;
        await this.openConversation(userId);
    },

    async openConversation(userId) {
        this.view = 'conversation';
        this.partner = { id: userId, name: '', initials: '', status: null, role: '' };
        this.messages = [];
        this.error = '';
        this.loading = true;
        try {
            const { data } = await window.axios.get(`${config.chatUrl}/${userId}`);
            this.apply(data, true);
        } catch (error) {
            this.error = 'No se pudo abrir la conversación.';
        } finally {
            this.loading = false;
        }
        this.startPolling();
        this.$nextTick(() => this.$refs.draft?.focus());
    },

    apply(data, replace) {
        this.partner = data.partner;
        this.canWrite = data.puede_escribir;
        this.vistoHasta = data.visto_hasta;
        this.unread = data.unread;
        if (replace) {
            this.messages = data.messages;
        } else {
            data.messages.forEach((message) => {
                if (!this.messages.some((existing) => existing.id === message.id)) {
                    this.messages.push(message);
                }
            });
        }
        if (replace || data.messages.length) {
            this.scrollDown();
        }
    },

    async loadNew() {
        if (!this.partner) {
            return;
        }
        const last = this.messages.length ? this.messages[this.messages.length - 1].id : 0;
        try {
            const { data } = await window.axios.get(`${config.chatUrl}/${this.partner.id}`, { params: { despues: last } });
            this.apply(data, false);
        } catch (error) {
            // Se reintenta en el siguiente ciclo.
        }
    },

    async send() {
        const texto = this.draft.trim();
        if (!texto || this.sending || !this.partner) {
            return;
        }
        this.sending = true;
        this.error = '';
        try {
            const { data } = await window.axios.post(`${config.chatUrl}/${this.partner.id}`, { texto }, jsonHeaders);
            this.messages.push(data.message);
            this.draft = '';
            this.scrollDown();
            this.$nextTick(() => this.autosize());
        } catch (error) {
            this.error = error.response?.data?.message || 'No se pudo enviar. Intenta otra vez.';
        } finally {
            this.sending = false;
        }
    },

    back() {
        this.view = 'list';
        this.partner = null;
        this.loadList(true);
        this.startPolling();
    },

    scrollDown() {
        this.$nextTick(() => {
            const thread = this.$refs.thread;
            if (thread) {
                thread.scrollTop = thread.scrollHeight;
            }
        });
    },

    autosize() {
        const field = this.$refs.draft;
        if (!field) {
            return;
        }
        field.style.height = 'auto';
        field.style.height = `${Math.min(field.scrollHeight, 120)}px`;
    },

    onKey(event) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            this.send();
        }
    },

    filtered(list) {
        const query = this.search.trim().toLowerCase();
        return query ? list.filter((person) => (person.name || person.user?.name || '').toLowerCase().includes(query)) : list;
    },

    newDay(index) {
        return index === 0 || this.messages[index - 1].day !== this.messages[index].day;
    },

    get lastMineId() {
        const mine = this.messages.filter((message) => message.mine);
        return mine.length ? mine[mine.length - 1].id : null;
    },

    avatar(id) {
        const palette = [
            'bg-sky-100 text-sky-700',
            'bg-violet-100 text-violet-700',
            'bg-amber-100 text-amber-800',
            'bg-rose-100 text-rose-700',
            'bg-emerald-100 text-emerald-700',
            'bg-indigo-100 text-indigo-700',
            'bg-teal-100 text-teal-700',
            'bg-orange-100 text-orange-700',
        ];
        return palette[Number(id) % palette.length];
    },
}));

// Confeti breve y liviano (sin librerias). Respeta "reducir movimiento".
window.fxConfetti = (duration = 2600) => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }
    const canvas = document.createElement('canvas');
    canvas.style.cssText = 'position:fixed;inset:0;width:100%;height:100%;pointer-events:none;z-index:70';
    document.body.appendChild(canvas);
    const context = canvas.getContext('2d');
    const ratio = window.devicePixelRatio || 1;
    canvas.width = window.innerWidth * ratio;
    canvas.height = window.innerHeight * ratio;
    context.scale(ratio, ratio);

    const colors = ['#f43f5e', '#f59e0b', '#10b981', '#3b82f6', '#a855f7', '#ec4899'];
    const pieces = Array.from({ length: 130 }, () => ({
        x: window.innerWidth / 2 + (Math.random() - 0.5) * window.innerWidth * 0.5,
        y: -20 - Math.random() * window.innerHeight * 0.3,
        w: 6 + Math.random() * 6,
        h: 8 + Math.random() * 8,
        vx: (Math.random() - 0.5) * 5,
        vy: 2 + Math.random() * 4,
        rotation: Math.random() * Math.PI,
        spin: (Math.random() - 0.5) * 0.3,
        color: colors[Math.floor(Math.random() * colors.length)],
    }));
    const start = performance.now();

    const frame = (time) => {
        const elapsed = time - start;
        context.clearRect(0, 0, window.innerWidth, window.innerHeight);
        context.globalAlpha = Math.max(0, 1 - Math.max(0, elapsed - duration + 600) / 600);
        pieces.forEach((piece) => {
            piece.x += piece.vx;
            piece.y += piece.vy;
            piece.vy += 0.05;
            piece.rotation += piece.spin;
            context.save();
            context.translate(piece.x, piece.y);
            context.rotate(piece.rotation);
            context.fillStyle = piece.color;
            context.fillRect(-piece.w / 2, -piece.h / 2, piece.w, piece.h);
            context.restore();
        });
        if (elapsed < duration) {
            requestAnimationFrame(frame);
        } else {
            canvas.remove();
        }
    };
    requestAnimationFrame(frame);
};

// Saludo de cumpleanos: una sola vez por dia en cada equipo.
Alpine.data('birthdayGreeting', (config = {}) => ({
    show: false,
    key: `fx-cumple-${config.userId}-${config.day}`,

    init() {
        if (localStorage.getItem(this.key)) {
            return;
        }
        setTimeout(() => {
            this.show = true;
            window.fxConfetti();
        }, 700);
    },

    close() {
        this.show = false;
        localStorage.setItem(this.key, '1');
    },
}));

Alpine.start();

const disableNativeAutocomplete = () => {
    document
        .querySelectorAll('form[data-disable-native-autocomplete="true"] input:not([type="password"]):not([type="email"]):not([type="hidden"]):not([type="file"]), form[data-disable-native-autocomplete="true"] textarea')
        .forEach((field) => {
            field.setAttribute('autocomplete', 'off');
            field.setAttribute('autocorrect', 'off');
            field.setAttribute('autocapitalize', 'none');
            field.setAttribute('spellcheck', 'false');
        });
};

const renderLucideIcons = () =>
    createIcons({
        icons: {
            Anchor,
            ArrowRight,
            BadgeCheck,
            Clock3,
            Container,
            Download,
            FileCheck,
            FlagTriangleRight,
            MapPinned,
            PackageCheck,
            Plane,
            PlaneLanding,
            PlaneTakeoff,
            Ship,
            Trash2,
            Truck,
            Warehouse,
        },
    });

document.addEventListener('DOMContentLoaded', renderLucideIcons);
document.addEventListener('alpine:navigated', renderLucideIcons);
document.addEventListener('DOMContentLoaded', disableNativeAutocomplete);
document.addEventListener('alpine:navigated', disableNativeAutocomplete);
