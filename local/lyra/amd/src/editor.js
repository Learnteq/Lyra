// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Visual page editor: section list with drag and drop, settings forms generated from the section
 * schemas, live preview through the fragment API, undo and redo, section library and media library.
 *
 * @module     local_lyra/editor
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import SortableList from 'core/sortable_list';
import Fragment from 'core/fragment';
import Ajax from 'core/ajax';
import Notification from 'core/notification';
import Pending from 'core/pending';
import {getStrings} from 'core/str';
import ModalEvents from 'core/modal_events';
import Policy from 'core_ai/policy';
import PolicyModal from 'core_ai/policymodal';
import {getPolicyStatus as fetchPolicyStatus} from 'core_ai/repository';

const STRINGS = ['editor_saved', 'editor_unsaved', 'editor_saving', 'editor_savefailed', 'editor_published',
    'editor_moveup', 'editor_movedown', 'editor_duplicate', 'editor_delete', 'editor_hide', 'editor_show',
    'editor_move', 'editor_deleteconfirm', 'editor_variant', 'editor_additem', 'editor_removeitem', 'editor_item',
    'editor_chooseimage', 'editor_noimage', 'editor_publishconfirm', 'editor_all', 'editor_blank', 'editor_pattern',
    'editor_hidden', 'editor_dropped', 'editor_uploadfailed', 'editor_anchor', 'editor_hideon', 'editor_audience',
    'editor_roles', 'editor_cohorts', 'editor_langs', 'editor_from', 'editor_until', 'editor_visibilityhint',
    'editor_idlist', 'editor_htmlhint', 'editor_none', 'editor_select', 'editor_untitled', 'ai_button', 'ai_working',
    'ai_failed_short', 'ai_field'];

const MAXHISTORY = 60;

/**
 * Editor instance.
 */
class Editor {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Root element.
     * @param {Object} str Strings.
     */
    constructor(root, str) {
        this.root = root;
        this.str = str;
        this.data = JSON.parse(root.querySelector('[data-region="editor-data"]').textContent);
        this.sections = this.data.document.sections;
        this.types = {};
        this.data.types.forEach((type) => {
            this.types[type.type] = type;
        });
        this.selected = null;
        this.history = [];
        this.future = [];
        this.lastRecord = {key: null, time: 0};
        this.dirty = false;
        this.timers = {};
        this.firstuid = this.sections.length ? this.sections[0].uid : null;
        this.list = root.querySelector('[data-region="sections"]');
        this.iframe = root.querySelector('[data-region="preview"]');
        this.form = root.querySelector('[data-region="form"]');
        this.status = root.querySelector('[data-region="status"]');
        this.mediaTarget = null;
        this.frameReady = new Promise((resolve) => {
            const ready = () => {
                this.setupFrame();
                resolve();
            };
            const doc = this.iframe.contentDocument;
            // The preview may have finished loading before the editor started.
            if (doc && doc.readyState === 'complete' && doc.location.href !== 'about:blank') {
                ready();
            } else {
                this.iframe.addEventListener('load', ready, {once: true});
            }
        });
        this.bind();
        this.renderList();
        this.sortable = new SortableList(this.list, {moveHandlerSelector: '[data-drag-type="move"]'});
        this.sortable.getElementName = (element) => $.Deferred().resolve(element.attr('data-name'));
        $(this.list).on(SortableList.EVENTS.DROP, 'li', (e, info) => {
            if (info.positionChanged) {
                this.applyListOrder();
            }
        });
    }

    // State and history.

    /**
     * Record the state before a change (merges quick edits of the same field).
     *
     * @param {String} key Field key for merging, or null.
     */
    record(key = null) {
        const now = Date.now();
        if (!(key && key === this.lastRecord.key && now - this.lastRecord.time < 1200)) {
            this.history.push(JSON.stringify(this.sections));
            if (this.history.length > MAXHISTORY) {
                this.history.shift();
            }
        }
        this.lastRecord = {key, time: now};
        this.future = [];
        this.setDirty(true);
    }

    /**
     * Undo or redo.
     *
     * @param {Boolean} redo Redo instead of undo.
     */
    travel(redo) {
        const from = redo ? this.future : this.history;
        const to = redo ? this.history : this.future;
        if (!from.length) {
            return;
        }
        to.push(JSON.stringify(this.sections));
        this.sections = JSON.parse(from.pop());
        this.lastRecord = {key: null, time: 0};
        if (this.selected && !this.find(this.selected)) {
            this.selected = null;
        }
        this.setDirty(true);
        this.renderList();
        if (this.selected) {
            this.renderInspector();
        } else {
            this.showList();
        }
        this.renderAll();
    }

    /**
     * Set the dirty flag and update the status.
     *
     * @param {Boolean} dirty Dirty.
     */
    setDirty(dirty) {
        this.dirty = dirty;
        this.status.textContent = dirty ? this.str.editor_unsaved : this.str.editor_saved;
        this.status.classList.toggle('is-dirty', dirty);
        this.root.querySelector('[data-action="undo"]').disabled = !this.history.length;
        this.root.querySelector('[data-action="redo"]').disabled = !this.future.length;
    }

    /**
     * Find a section.
     *
     * @param {String} uid Uid.
     * @return {Object|undefined}
     */
    find(uid) {
        return this.sections.find((s) => s.uid === uid);
    }

    /**
     * New uid.
     *
     * @return {String}
     */
    static uid() {
        const bytes = new Uint8Array(5);
        window.crypto.getRandomValues(bytes);
        return 's-' + Array.from(bytes, (b) => b.toString(16).padStart(2, '0')).join('');
    }

    // Events.

    /**
     * Bind event handlers.
     */
    bind() {
        this.root.addEventListener('click', (e) => {
            const action = e.target.closest('[data-action]');
            if (action && this.root.contains(action)) {
                this.action(action.dataset.action, action, e);
                return;
            }
            const device = e.target.closest('[data-device]');
            if (device && device.tagName === 'BUTTON') {
                this.setDevice(device.dataset.device);
            }
            const tab = e.target.closest('[role="tab"]');
            if (tab) {
                this.selectTab(tab.dataset.tab);
            }
        });
        this.root.querySelector('[role="tablist"]').addEventListener('keydown', (e) => {
            const tabs = Array.from(this.root.querySelectorAll('[role="tab"]'));
            const index = tabs.indexOf(document.activeElement);
            if (index < 0 || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) {
                return;
            }
            e.preventDefault();
            const targets = {Home: 0, End: tabs.length - 1, ArrowRight: index + 1, ArrowLeft: index - 1};
            const next = (targets[e.key] + tabs.length) % tabs.length;
            this.selectTab(tabs[next].dataset.tab);
            tabs[next].focus();
        });
        this.form.addEventListener('input', (e) => this.fieldChanged(e.target));
        this.form.addEventListener('change', (e) => this.fieldChanged(e.target));
        this.form.addEventListener('submit', (e) => e.preventDefault());
        document.addEventListener('keydown', (e) => {
            const mod = e.ctrlKey || e.metaKey;
            if (!mod) {
                return;
            }
            const key = e.key.toLowerCase();
            const typing = e.target.closest('input, textarea, select');
            if (key === 's') {
                e.preventDefault();
                this.save(false);
            } else if (!typing && key === 'z') {
                e.preventDefault();
                this.travel(e.shiftKey);
            } else if (!typing && key === 'y') {
                e.preventDefault();
                this.travel(true);
            }
        });
        window.addEventListener('beforeunload', (e) => {
            if (this.dirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
        const search = this.root.querySelector('[data-region="library-search"]');
        search.addEventListener('input', () => this.filterLibrary());
        this.root.querySelector('[data-region="media-upload"]').addEventListener('change', (e) => this.upload(e.target));
    }

    /**
     * Handle a button action.
     *
     * @param {String} action Action.
     * @param {HTMLElement} button Button.
     * @param {Event} e Event.
     */
    action(action, button, e) {
        const row = button.closest('[data-uid]');
        const uid = row ? row.dataset.uid : null;
        const handlers = {
            undo: () => this.travel(false),
            redo: () => this.travel(true),
            save: () => this.save(false),
            publish: () => Notification.saveCancelPromise(this.str.editor_published, this.str.editor_publishconfirm,
                button.textContent.trim()).then(() => this.save(true)).catch(() => null),
            library: () => this.openLibrary(),
            insert: () => this.insert(button.dataset.kind, button.dataset.key),
            select: () => this.select(uid, true),
            closeinspector: () => this.showList(),
            up: () => this.move(uid, -1),
            down: () => this.move(uid, 1),
            duplicate: () => this.duplicate(uid),
            'delete': () => this.remove(uid, button),
            togglehidden: () => this.toggleHidden(uid),
            additem: () => this.itemAction(action, button),
            removeitem: () => this.itemAction(action, button),
            itemup: () => this.itemAction(action, button),
            itemdown: () => this.itemAction(action, button),
            chooseimage: () => this.openMedia(button),
            pickimage: () => this.pickImage(button.dataset.url),
            ai: () => this.openAi(button),
            aigenerate: () => this.aiGenerate(),
            aiapply: () => this.aiApply(),
            clearimage: () => this.setImage(button.closest('[data-image]').querySelector('input'), ''),
        };
        if (!Object.prototype.hasOwnProperty.call(handlers, action)) {
            return;
        }
        handlers[action]();
        e.preventDefault();
    }

    // Section list.

    /**
     * Short summary of a section for the list.
     *
     * @param {Object} section Section.
     * @return {String}
     */
    summary(section) {
        const s = section.settings || {};
        const candidates = [s.heading, s.eyebrow, s.title, s.text, s.quote, s.label];
        const text = candidates.find((v) => typeof v === 'string' && v.trim() !== '');
        if (text) {
            return text.replace(/<[^>]+>/g, '').slice(0, 60);
        }
        if (Array.isArray(s.items) && s.items.length) {
            const first = s.items[0];
            const value = Object.values(first).find((v) => typeof v === 'string' && v.trim() !== '');
            if (value) {
                return value.replace(/<[^>]+>/g, '').slice(0, 60);
            }
        }
        return this.str.editor_untitled;
    }

    /**
     * Render the section list.
     */
    renderList() {
        const icons = this.data.icons;
        this.list.innerHTML = '';
        this.sections.forEach((section, index) => {
            const type = this.types[section.type];
            const name = type ? type.name : section.type;
            const li = document.createElement('li');
            li.className = 'lyra-editor__item' + (section.uid === this.selected ? ' is-selected' : '')
                + (section.hidden ? ' is-hidden' : '');
            li.dataset.uid = section.uid;
            li.dataset.name = name + ': ' + this.summary(section);
            li.innerHTML = `
                <span class="lyra-editor__drag" data-drag-type="move" role="button" tabindex="0"
                    title="${this.esc(this.str.editor_move)}">${icons.drag}
                    <span class="visually-hidden">${this.esc(this.str.editor_move)}: ${this.esc(li.dataset.name)}</span></span>
                <button type="button" class="lyra-editor__itemmain" data-action="select"
                    aria-current="${section.uid === this.selected}">
                    <span class="lyra-editor__itemtype">${this.esc(name)}${section.hidden
                        ? ' <span class="lyra-editor__badge">' + this.esc(this.str.editor_hidden) + '</span>' : ''}</span>
                    <span class="lyra-editor__itemtext">${this.esc(this.summary(section))}</span>
                </button>
                <span class="lyra-editor__itemactions">
                    ${this.iconButton('up', icons.up, this.str.editor_moveup, index === 0)}
                    ${this.iconButton('down', icons.down, this.str.editor_movedown, index === this.sections.length - 1)}
                    ${this.iconButton('togglehidden', section.hidden ? icons.show : icons.hide,
                        section.hidden ? this.str.editor_show : this.str.editor_hide)}
                    ${this.iconButton('duplicate', icons.duplicate, this.str.editor_duplicate)}
                    ${this.iconButton('delete', icons.delete, this.str.editor_delete)}
                </span>`;
            this.list.appendChild(li);
        });
        this.root.querySelector('[data-region="empty"]').hidden = this.sections.length > 0;
    }

    /**
     * Icon button markup.
     *
     * @param {String} action Action.
     * @param {String} icon Icon HTML.
     * @param {String} label Label.
     * @param {Boolean} disabled Disabled.
     * @return {String}
     */
    iconButton(action, icon, label, disabled = false) {
        return `<button type="button" class="btn btn-icon btn-sm" data-action="${action}" title="${this.esc(label)}"
            ${disabled ? 'disabled' : ''}>${icon}<span class="visually-hidden">${this.esc(label)}</span></button>`;
    }

    /**
     * Escape text for HTML.
     *
     * @param {String} text Text.
     * @return {String}
     */
    esc(text) {
        const div = document.createElement('div');
        div.textContent = text === null || text === undefined ? '' : String(text);
        return div.innerHTML.replace(/"/g, '&quot;');
    }

    /**
     * Apply the order of the list after drag and drop.
     */
    applyListOrder() {
        const order = Array.from(this.list.children).map((li) => li.dataset.uid);
        this.record();
        this.sections.sort((a, b) => order.indexOf(a.uid) - order.indexOf(b.uid));
        this.renderList();
        this.syncPreview();
    }

    /**
     * Move a section up or down (keyboard alternative to drag and drop).
     *
     * @param {String} uid Uid.
     * @param {Number} step -1 or 1.
     */
    move(uid, step) {
        const index = this.sections.findIndex((s) => s.uid === uid);
        const target = index + step;
        if (index < 0 || target < 0 || target >= this.sections.length) {
            return;
        }
        this.record();
        const [section] = this.sections.splice(index, 1);
        this.sections.splice(target, 0, section);
        this.renderList();
        const button = this.list.querySelector(`[data-uid="${uid}"] [data-action="${step < 0 ? 'up' : 'down'}"]`);
        (button && !button.disabled ? button : this.list.querySelector(`[data-uid="${uid}"] [data-action="select"]`)).focus();
        this.syncPreview();
    }

    /**
     * Duplicate a section.
     *
     * @param {String} uid Uid.
     */
    duplicate(uid) {
        const index = this.sections.findIndex((s) => s.uid === uid);
        if (index < 0) {
            return;
        }
        this.record();
        const copy = JSON.parse(JSON.stringify(this.sections[index]));
        copy.uid = Editor.uid();
        copy.style.anchor = '';
        this.sections.splice(index + 1, 0, copy);
        this.renderList();
        this.syncPreview().then(() => this.select(copy.uid, false)).catch(Notification.exception);
    }

    /**
     * Delete a section after confirmation.
     *
     * @param {String} uid Uid.
     * @param {HTMLElement} button Button.
     */
    remove(uid, button) {
        const section = this.find(uid);
        if (!section) {
            return;
        }
        Notification.deleteCancelPromise(this.str.editor_delete, this.str.editor_deleteconfirm, this.str.editor_delete)
            .then(() => {
                this.record();
                this.sections = this.sections.filter((s) => s.uid !== uid);
                if (this.selected === uid) {
                    this.selected = null;
                    this.showList();
                }
                this.renderList();
                this.syncPreview();
                const add = this.root.querySelector('[data-action="library"]');
                add.focus();
                return null;
            })
            .catch(() => button.focus());
    }

    /**
     * Hide or show a section on the published page.
     *
     * @param {String} uid Uid.
     */
    toggleHidden(uid) {
        const section = this.find(uid);
        if (!section) {
            return;
        }
        this.record();
        section.hidden = !section.hidden;
        this.renderList();
        this.list.querySelector(`[data-uid="${uid}"] [data-action="togglehidden"]`).focus();
        this.refresh(uid, true);
    }

    /**
     * Select a section and open its settings.
     *
     * @param {String} uid Uid.
     * @param {Boolean} focus Move the focus into the panel.
     */
    select(uid, focus) {
        if (!this.find(uid)) {
            return;
        }
        this.selected = uid;
        this.renderList();
        this.renderInspector();
        this.highlight(uid, true);
        if (focus) {
            this.root.querySelector('[data-region="inspector-title"]').focus();
        }
    }

    /**
     * Back to the list.
     */
    showList() {
        const previous = this.selected;
        this.selected = null;
        this.root.querySelector('[data-region="inspector"]').hidden = true;
        this.root.querySelector('[data-region="list-view"]').hidden = false;
        this.renderList();
        this.highlight(null, false);
        const item = previous && this.list.querySelector(`[data-uid="${previous}"] [data-action="select"]`);
        if (item) {
            item.focus();
        }
    }

    // Inspector.

    /**
     * Show a tab of the inspector.
     *
     * @param {String} name content, style or visibility.
     */
    selectTab(name) {
        this.root.querySelectorAll('[role="tab"]').forEach((tab) => {
            const active = tab.dataset.tab === name;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
        });
        this.form.querySelectorAll('[data-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.panel !== name;
        });
        this.tab = name;
    }

    /**
     * Render the settings of the selected section.
     */
    renderInspector() {
        const section = this.find(this.selected);
        const type = this.types[section.type];
        this.root.querySelector('[data-region="list-view"]').hidden = true;
        this.root.querySelector('[data-region="inspector"]').hidden = false;
        const title = this.root.querySelector('[data-region="inspector-title"]');
        title.textContent = type.name;
        title.tabIndex = -1;

        const content = this.form.querySelector('[data-panel="content"]');
        content.innerHTML = '';
        if (type.variants.length > 1) {
            content.appendChild(this.field({name: 'variant', type: 'enum', label: this.str.editor_variant,
                options: type.variants}, section.variant, 'variant'));
        }
        type.properties.forEach((property) => {
            content.appendChild(this.field(property, section.settings[property.name], 'settings.' + property.name));
        });

        const style = this.form.querySelector('[data-panel="style"]');
        style.innerHTML = '';
        this.data.style.forEach((option) => {
            style.appendChild(this.field({name: option.name, type: 'enum', label: option.label, options: option.options},
                section.style[option.name], 'style.' + option.name));
        });
        style.appendChild(this.field({name: 'anchor', type: 'string', label: this.str.editor_anchor, maxLength: 40},
            section.style.anchor, 'style.anchor'));
        style.appendChild(this.checkboxes('style.hide', this.str.editor_hideon, this.data.visibility.breakpoints,
            section.style.hide));

        const vis = this.form.querySelector('[data-panel="visibility"]');
        const v = section.visibility;
        vis.innerHTML = `<p class="lyra-editor__hint">${this.esc(this.str.editor_visibilityhint)}</p>`;
        vis.appendChild(this.field({name: 'audience', type: 'enum', label: this.str.editor_audience,
            options: this.data.visibility.audiences}, v.audience, 'visibility.audience'));
        vis.appendChild(this.checkboxes('visibility.roles', this.str.editor_roles, this.data.visibility.roles, v.roles));
        if (this.data.visibility.cohorts.length) {
            vis.appendChild(this.checkboxes('visibility.cohorts', this.str.editor_cohorts, this.data.visibility.cohorts,
                v.cohorts));
        }
        if (this.data.visibility.langs.length > 1) {
            vis.appendChild(this.checkboxes('visibility.langs', this.str.editor_langs, this.data.visibility.langs, v.langs));
        }
        vis.appendChild(this.field({name: 'from', type: 'datetime', label: this.str.editor_from}, v.from, 'visibility.from'));
        vis.appendChild(this.field({name: 'until', type: 'datetime', label: this.str.editor_until}, v.until,
            'visibility.until'));
        this.selectTab(this.tab || 'content');
    }

    /**
     * Build one form field.
     *
     * @param {Object} property Labelled schema property.
     * @param {*} value Current value.
     * @param {String} path Path in the section.
     * @return {HTMLElement}
     */
    field(property, value, path) {
        if (property.type === 'items') {
            return this.repeater(property, Array.isArray(value) ? value : [], path);
        }
        const id = 'lyra-f-' + path.replace(/[^a-z0-9]/gi, '-');
        const wrap = document.createElement('div');
        wrap.className = 'lyra-editor__field lyra-editor__field--' + property.type;
        if (property.type === 'image') {
            wrap.dataset.image = '1';
        }
        const help = property.help ? `<p class="lyra-editor__help" id="${id}-help">${this.esc(property.help)}</p>` : '';
        const described = property.help ? `aria-describedby="${id}-help"` : '';
        const ctx = {
            id,
            label: this.labelRow(property, id, path),
            common: `id="${id}" data-path="${path}" data-type="${property.type}" ${described}`,
            max: property.maxLength ? `maxlength="${property.maxLength}"` : '',
        };
        wrap.innerHTML = this.control(property, value, ctx) + help;
        return wrap;
    }

    /**
     * Label row of a field, with the AI button for text fields when available.
     *
     * @param {Object} property Labelled schema property.
     * @param {String} id Field id.
     * @param {String} path Path in the section.
     * @return {String} HTML.
     */
    labelRow(property, id, path) {
        const aitypes = ['string', 'text', 'html'];
        let aibutton = '';
        if (this.data.ai && aitypes.includes(property.type) && path.startsWith('settings.')) {
            aibutton = `<button type="button" class="btn btn-link btn-sm lyra-editor__aibutton" data-action="ai"
                data-target="${id}" aria-label="${this.esc(this.str.ai_button + ': ' + property.label)}">`
                + `${this.esc(this.str.ai_button)}</button>`;
        }
        return `<span class="lyra-editor__labelrow"><label for="${id}">${this.esc(property.label)}</label>${aibutton}</span>`;
    }

    /**
     * Control markup of a field, including its label.
     *
     * @param {Object} property Labelled schema property.
     * @param {*} value Current value.
     * @param {Object} ctx Shared parts: id, label, common attributes, maxlength.
     * @return {String} HTML.
     */
    control(property, value, ctx) {
        const {id, label, common, max} = ctx;
        const attr = (name, v) => (v === undefined ? '' : `${name}="${v}"`);
        const textarea = () => {
            const html = property.type === 'html';
            const hint = html ? `<p class="lyra-editor__help">${this.esc(this.str.editor_htmlhint)}</p>` : '';
            return label + `<textarea class="form-control" rows="${html ? 6 : 3}" ${common} ${max}>${this.esc(value)}</textarea>`
                + hint;
        };
        const renderers = {
            'boolean': () => `<div class="form-check"><input type="checkbox" class="form-check-input" ${common}
                ${value ? 'checked' : ''}><label class="form-check-label" for="${id}">${this.esc(property.label)}</label></div>`,
            'enum': () => label + `<select class="form-select" ${common}>${property.options.map((o) =>
                `<option value="${this.esc(o.value)}" ${String(o.value) === String(value) ? 'selected' : ''}>
                ${this.esc(o.label)}</option>`).join('')}</select>`,
            integer: () => label + `<input type="number" class="form-control" ${common} value="${this.esc(value)}"
                ${attr('min', property.minimum)} ${attr('max', property.maximum)}>`,
            text: textarea,
            html: textarea,
            intlist: () => label + `<input type="text" class="form-control" ${common}
                value="${this.esc((value || []).join(', '))}" inputmode="numeric">
                <p class="lyra-editor__help">${this.esc(this.str.editor_idlist)}</p>`,
            datetime: () => label + `<input type="datetime-local" class="form-control" ${common}
                value="${value ? this.toLocal(value) : ''}">`,
            image: () => label + `<div class="lyra-editor__image">
                <span class="lyra-editor__thumb" data-region="thumb">${this.thumb(value)}</span>
                <input type="text" class="form-control" ${common} value="${this.esc(value)}">
                <span class="lyra-editor__imagebuttons">
                <button type="button" class="btn btn-secondary btn-sm" data-action="chooseimage">
                    ${this.esc(this.str.editor_chooseimage)}</button>
                <button type="button" class="btn btn-link btn-sm" data-action="clearimage">
                    ${this.esc(this.str.editor_none)}</button>
                </span></div>`,
        };
        const render = renderers[property.type];
        return render ? render() : label + `<input type="text" class="form-control" ${common} value="${this.esc(value)}" ${max}>`;
    }

    /**
     * Repeater for item lists.
     *
     * @param {Object} property Property with child properties.
     * @param {Array} items Items.
     * @param {String} path Path.
     * @return {HTMLElement}
     */
    repeater(property, items, path) {
        const wrap = document.createElement('fieldset');
        wrap.className = 'lyra-editor__repeater';
        wrap.dataset.items = path;
        wrap.innerHTML = `<legend>${this.esc(property.label)}</legend>`;
        items.forEach((item, index) => {
            const box = document.createElement('fieldset');
            box.className = 'lyra-editor__repeateritem';
            box.dataset.index = index;
            box.innerHTML = `<legend>${this.esc(property.itemlabel)} ${index + 1}</legend>
                <div class="lyra-editor__repeaterbar">
                ${this.iconButton('itemup', this.data.icons.up, this.str.editor_moveup, index === 0)}
                ${this.iconButton('itemdown', this.data.icons.down, this.str.editor_movedown, index === items.length - 1)}
                ${this.iconButton('removeitem', this.data.icons.delete, this.str.editor_removeitem)}
                </div>`;
            property.properties.forEach((child) => {
                box.appendChild(this.field(child, item[child.name], path + '.' + index + '.' + child.name));
            });
            wrap.appendChild(box);
        });
        const add = document.createElement('button');
        add.type = 'button';
        add.className = 'btn btn-secondary btn-sm';
        add.dataset.action = 'additem';
        add.disabled = property.maxItems !== undefined && items.length >= property.maxItems;
        add.textContent = this.str.editor_additem;
        wrap.appendChild(add);
        wrap.lyraProperty = property;
        return wrap;
    }

    /**
     * Add, remove or move an item of a repeater.
     *
     * @param {String} action Action.
     * @param {HTMLElement} button Button.
     */
    itemAction(action, button) {
        const repeater = button.closest('[data-items]');
        const path = repeater.dataset.items;
        const property = repeater.lyraProperty;
        const section = this.find(this.selected);
        const items = this.getPath(section, path) || [];
        const box = button.closest('[data-index]');
        const index = box ? Number(box.dataset.index) : -1;
        this.record();
        if (action === 'additem') {
            const item = {};
            property.properties.forEach((child) => {
                item[child.name] = JSON.parse(JSON.stringify(child.default));
            });
            items.push(item);
        } else if (action === 'removeitem') {
            items.splice(index, 1);
        } else {
            const target = index + (action === 'itemup' ? -1 : 1);
            [items[index], items[target]] = [items[target], items[index]];
        }
        this.setPath(section, path, items);
        const fresh = this.repeater(property, items, path);
        repeater.replaceWith(fresh);
        const shift = {itemup: -1, itemdown: 1}[action] || 0;
        const wanted = action === 'additem' ? items.length - 1 : index + shift;
        const focusIndex = Math.min(Math.max(0, wanted), items.length - 1);
        const target = fresh.querySelector(`[data-index="${focusIndex}"] input, [data-index="${focusIndex}"] select`)
            || fresh.querySelector('[data-action="additem"]');
        target.focus();
        this.renderList();
        this.refresh(this.selected, true);
    }

    /**
     * Checkbox group.
     *
     * @param {String} path Path.
     * @param {String} label Legend.
     * @param {Array} options Options.
     * @param {Array} values Selected values.
     * @return {HTMLElement}
     */
    checkboxes(path, label, options, values) {
        const wrap = document.createElement('fieldset');
        wrap.className = 'lyra-editor__field lyra-editor__checks';
        wrap.innerHTML = `<legend>${this.esc(label)}</legend>` + options.map((o, i) => {
            const id = 'lyra-c-' + path.replace(/[^a-z0-9]/gi, '-') + '-' + i;
            return `<div class="form-check"><input type="checkbox" class="form-check-input" id="${id}" data-path="${path}"
                data-type="checklist" value="${this.esc(o.value)}" ${(values || []).map(String).includes(String(o.value))
                ? 'checked' : ''}><label class="form-check-label" for="${id}">${this.esc(o.label)}</label></div>`;
        }).join('');
        return wrap;
    }

    /**
     * A field changed: update the section and the preview.
     *
     * @param {HTMLElement} input Field.
     */
    fieldChanged(input) {
        const path = input.dataset.path;
        if (!path || !this.selected) {
            return;
        }
        const section = this.find(this.selected);
        let value;
        switch (input.dataset.type) {
            case 'boolean':
                value = input.checked;
                break;
            case 'integer':
                value = input.value === '' ? 0 : Number(input.value);
                break;
            case 'intlist':
                value = input.value.split(/[\s,;]+/).map(Number).filter((n) => Number.isInteger(n) && n > 0);
                break;
            case 'datetime':
                value = input.value ? Math.floor(new Date(input.value).getTime() / 1000) : 0;
                break;
            case 'checklist': {
                const boxes = this.form.querySelectorAll(`[data-path="${path}"]:checked`);
                value = Array.from(boxes, (b) => (path === 'visibility.cohorts' ? Number(b.value) : b.value));
                break;
            }
            default:
                value = input.value;
        }
        this.record(path);
        this.setPath(section, path, value);
        if (input.dataset.type === 'image') {
            input.closest('[data-image]').querySelector('[data-region="thumb"]').innerHTML = this.thumb(value);
        }
        if (/^settings\.(heading|eyebrow|title|text|quote|label)$/.test(path) || /\.0\.[a-z]+$/.test(path)) {
            const item = this.list.querySelector(`[data-uid="${section.uid}"] .lyra-editor__itemtext`);
            if (item) {
                item.textContent = this.summary(section);
            }
        }
        this.refresh(section.uid, false);
    }

    /**
     * Read a value by path.
     *
     * @param {Object} object Object.
     * @param {String} path Dotted path.
     * @return {*}
     */
    getPath(object, path) {
        return path.split('.').reduce((o, key) => (o === undefined || o === null ? undefined : o[key]), object);
    }

    /**
     * Write a value by path.
     *
     * @param {Object} object Object.
     * @param {String} path Dotted path.
     * @param {*} value Value.
     */
    setPath(object, path, value) {
        const keys = path.split('.');
        const last = keys.pop();
        const target = keys.reduce((o, key) => o[key], object);
        target[last] = value;
    }

    /**
     * Timestamp to datetime-local value.
     *
     * @param {Number} timestamp Seconds.
     * @return {String}
     */
    toLocal(timestamp) {
        const d = new Date(timestamp * 1000);
        const pad = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
    }

    // Images.

    /**
     * Thumbnail markup.
     *
     * @param {String} value Stored value.
     * @return {String}
     */
    thumb(value) {
        if (!value) {
            return `<span class="lyra-editor__nothumb">${this.esc(this.str.editor_noimage)}</span>`;
        }
        const known = this.data.demoimages.concat(this.media || []).find((m) => m.url === value);
        let src = '';
        if (known) {
            src = known.previewurl;
        } else if (/^https?:\/\//.test(value)) {
            src = value;
        } else if (value.startsWith('/')) {
            src = M.cfg.wwwroot + value;
        }
        return src ? `<img src="${this.esc(src)}" alt="">` : '';
    }

    /**
     * Open the media library for an image field.
     *
     * @param {HTMLElement} button Button inside the field.
     */
    openMedia(button) {
        this.mediaTarget = button.closest('[data-image]').querySelector('input');
        const dialog = this.root.querySelector('[data-region="media"]');
        this.mediaError('');
        dialog.showModal();
        this.loadMedia();
    }

    /**
     * Show or clear an error inside the media dialog.
     *
     * Core notifications would open behind the modal dialog, so errors are shown in it.
     *
     * @param {String} message Message, empty to clear.
     */
    mediaError(message) {
        const status = this.root.querySelector('[data-region="media-status"]');
        status.textContent = message;
        status.hidden = message === '';
    }

    /**
     * Load and show the media library.
     *
     * @return {Promise}
     */
    loadMedia() {
        const grid = this.root.querySelector('[data-region="media-grid"]');
        return Ajax.call([{methodname: 'local_lyra_list_media', args: {}}])[0].then((media) => {
            this.media = media;
            grid.innerHTML = media.concat(this.data.demoimages).map((m) => `<button type="button" class="lyra-editor__mediaitem"
                data-action="pickimage" data-url="${this.esc(m.url)}"><img src="${this.esc(m.previewurl)}" alt="">
                <span>${this.esc(m.filename)}</span></button>`).join('');
            return media;
        }).catch((e) => this.mediaError(e.message || this.str.editor_uploadfailed));
    }

    /**
     * Use an image from the library.
     *
     * @param {String} url Stored value.
     */
    pickImage(url) {
        this.root.querySelector('[data-region="media"]').close();
        if (this.mediaTarget) {
            this.setImage(this.mediaTarget, url);
            this.mediaTarget.focus();
        }
    }

    /**
     * Set an image field.
     *
     * @param {HTMLInputElement} input Field.
     * @param {String} url Value.
     */
    setImage(input, url) {
        input.value = url;
        this.fieldChanged(input);
    }

    /**
     * Upload an image.
     *
     * @param {HTMLInputElement} input File input.
     */
    upload(input) {
        const file = input.files[0];
        if (!file) {
            return;
        }
        const reader = new FileReader();
        const pending = new Pending('local_lyra/editor:upload');
        this.mediaError('');
        reader.onload = () => {
            const content = String(reader.result).split(',')[1];
            // Native promise: the jQuery promise of Ajax.call() has no finally().
            Promise.resolve(Ajax.call([{methodname: 'local_lyra_upload_media', args: {filename: file.name, content}}])[0])
                .then((media) => {
                    input.value = '';
                    return Promise.all([media, this.loadMedia()]);
                })
                .then(([media]) => this.pickImage(media.url))
                .catch((e) => this.mediaError(this.str.editor_uploadfailed + (e && e.message ? ' ' + e.message : '')))
                .finally(() => pending.resolve());
        };
        reader.readAsDataURL(file);
    }

    // AI writing assistant (core_ai).

    /**
     * Open the AI dialog for a field.
     *
     * @param {HTMLElement} button AI button of the field.
     */
    openAi(button) {
        const dialog = this.root.querySelector('[data-region="ai"]');
        this.aiTarget = document.getElementById(button.dataset.target);
        const label = this.aiTarget.closest('.lyra-editor__field').querySelector('label').textContent;
        this.aiField = label;
        dialog.querySelector('[data-region="ai-field"]').textContent = this.str.ai_field + ' ' + label;
        const presets = dialog.querySelector('[data-region="ai-presets"]');
        const hastext = this.aiTarget.value.trim() !== '';
        presets.innerHTML = this.data.ai.presets.map((p, i) => `<div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" name="lyra-ai-preset" id="lyra-ai-p${i}" value="${p.value}"
            ${(hastext ? p.value === 'improve' : p.value === 'write') ? 'checked' : ''}>
            <label class="form-check-label" for="lyra-ai-p${i}">${this.esc(p.label)}</label></div>`).join('');
        dialog.querySelector('[data-region="ai-result"]').innerHTML = '';
        dialog.querySelector('[data-region="ai-actions"]').hidden = true;
        dialog.showModal();
    }

    /**
     * Make sure the AI policy of the site is accepted (core_ai policy dialog).
     *
     * @return {Promise<Boolean>}
     */
    async aiPolicy() {
        if (await Policy.getPolicyStatus(M.cfg.userId)) {
            return true;
        }
        // The AI dialog is a modal <dialog> in the top layer: core modals would open behind it and could
        // not be reached. Close it while the policy is shown and open it again afterwards.
        const dialog = this.root.querySelector('[data-region="ai"]');
        dialog.close();
        const modal = await PolicyModal.create({});
        const accepted = await new Promise((resolve) => {
            modal.getRoot().on(ModalEvents.save, () => resolve(true));
            modal.getRoot().on(ModalEvents.hidden, () => resolve(false));
        });
        dialog.showModal();
        // Core stores the acceptance in the background: wait until the server knows it,
        // otherwise the first request is refused.
        if (accepted) {
            for (let i = 0; i < 20; i++) {
                const status = await fetchPolicyStatus(M.cfg.userId);
                if (status.status) {
                    break;
                }
                await new Promise((resolve) => setTimeout(resolve, 250));
            }
        }
        return accepted;
    }

    /**
     * Generate text for the field.
     */
    async aiGenerate() {
        const dialog = this.root.querySelector('[data-region="ai"]');
        const result = dialog.querySelector('[data-region="ai-result"]');
        const pending = new Pending('local_lyra/editor:ai');
        try {
            if (!(await this.aiPolicy())) {
                pending.resolve();
                return;
            }
            result.textContent = this.str.ai_working;
            const preset = dialog.querySelector('[name="lyra-ai-preset"]:checked');
            const section = this.find(this.selected);
            const response = await Ajax.call([{methodname: 'local_lyra_ai_generate', args: {
                pageid: this.data.page.id,
                preset: preset ? preset.value : 'write',
                instruction: dialog.querySelector('[data-region="ai-instruction"]').value,
                current: this.aiTarget.value,
                field: this.aiField,
                section: this.types[section.type].name,
                html: this.aiTarget.dataset.type === 'html',
            }}])[0];
            this.aiText = response.text;
            result.innerHTML = '';
            const preview = document.createElement(this.aiTarget.dataset.type === 'html' ? 'div' : 'p');
            preview.className = 'lyra-editor__aitext';
            if (this.aiTarget.dataset.type === 'html') {
                // Server side cleaned HTML.
                preview.innerHTML = response.text;
            } else {
                preview.textContent = response.text;
            }
            result.appendChild(preview);
            dialog.querySelector('[data-region="ai-actions"]').hidden = false;
        } catch (e) {
            result.textContent = this.str.ai_failed_short + ' ' + (e.message || '');
        }
        pending.resolve();
    }

    /**
     * Put the generated text into the field.
     */
    aiApply() {
        this.root.querySelector('[data-region="ai"]').close();
        const max = Number(this.aiTarget.getAttribute('maxlength')) || 0;
        this.aiTarget.value = max ? this.aiText.slice(0, max) : this.aiText;
        this.fieldChanged(this.aiTarget);
        this.aiTarget.focus();
    }

    // Library.

    /**
     * Open the section library.
     */
    openLibrary() {
        const dialog = this.root.querySelector('[data-region="library"]');
        if (!this.libraryBuilt) {
            this.buildLibrary();
        }
        dialog.showModal();
        dialog.querySelector('[data-region="library-search"]').focus();
    }

    /**
     * Build the library cards.
     */
    buildLibrary() {
        const cards = [];
        this.data.patterns.forEach((pattern) => {
            const type = this.types[pattern.type];
            if (type && type.allowed) {
                cards.push({kind: 'pattern', key: pattern.key, name: pattern.name, description: type.name,
                    category: pattern.category, badge: this.str.editor_pattern});
            }
        });
        this.data.types.filter((t) => t.allowed).forEach((type) => {
            cards.push({kind: 'type', key: type.type, name: type.name, description: type.description,
                category: type.category, badge: this.str.editor_blank});
        });
        const categories = Array.from(new Set(cards.map((c) => c.category)));
        const labels = this.data.categories || {};
        const tabs = this.root.querySelector('[data-region="library-categories"]');
        tabs.innerHTML = [['', this.str.editor_all]].concat(categories.map((c) => [c, labels[c] || c]))
            .map(([value, label], i) => `<button type="button" class="btn btn-sm ${i === 0 ? 'btn-primary' : 'btn-secondary'}"
                data-category="${this.esc(value)}" aria-pressed="${i === 0}">${this.esc(label)}</button>`).join('');
        tabs.addEventListener('click', (e) => {
            const button = e.target.closest('[data-category]');
            if (!button) {
                return;
            }
            tabs.querySelectorAll('[data-category]').forEach((b) => {
                const active = b === button;
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
                b.classList.toggle('btn-primary', active);
                b.classList.toggle('btn-secondary', !active);
            });
            this.libraryCategory = button.dataset.category;
            this.filterLibrary();
        });
        const grid = this.root.querySelector('[data-region="library-grid"]');
        grid.innerHTML = cards.map((c) => `<button type="button" class="lyra-editor__card" data-action="insert"
            data-kind="${c.kind}" data-key="${this.esc(c.key)}" data-category="${this.esc(c.category)}"
            data-search="${this.esc((c.name + ' ' + c.description).toLowerCase())}">
            <span class="lyra-editor__cardbadge">${this.esc(c.badge)}</span>
            <span class="lyra-editor__cardname">${this.esc(c.name)}</span>
            <span class="lyra-editor__carddesc">${this.esc(c.description)}</span></button>`).join('');
        this.libraryBuilt = true;
        this.libraryCategory = '';
    }

    /**
     * Filter the library by text and category.
     */
    filterLibrary() {
        const query = this.root.querySelector('[data-region="library-search"]').value.trim().toLowerCase();
        this.root.querySelectorAll('.lyra-editor__card').forEach((card) => {
            card.hidden = (this.libraryCategory && card.dataset.category !== this.libraryCategory)
                || (query && !card.dataset.search.includes(query));
        });
    }

    /**
     * Insert a new section after the selected one (or at the end).
     *
     * @param {String} kind type or pattern.
     * @param {String} key Type or pattern key.
     */
    insert(kind, key) {
        let section;
        if (kind === 'pattern') {
            section = JSON.parse(JSON.stringify(this.data.patterns.find((p) => p.key === key).section));
        } else {
            const type = this.types[key];
            const style = {anchor: '', hide: []};
            this.data.style.forEach((o) => {
                style[o.name] = o.options[0].value;
            });
            section = {type: key, variant: type.variants[0].value, settings: JSON.parse(JSON.stringify(type.defaults)), style,
                visibility: {audience: 'all', roles: [], cohorts: [], langs: [], from: 0, until: 0}, hidden: false};
        }
        section.uid = Editor.uid();
        section.hidden = false;
        this.record();
        const index = this.selected ? this.sections.findIndex((s) => s.uid === this.selected) + 1 : this.sections.length;
        this.sections.splice(index, 0, section);
        this.root.querySelector('[data-region="library"]').close();
        this.renderList();
        this.syncPreview().then(() => this.select(section.uid, true)).catch(Notification.exception);
    }

    // Preview.

    /**
     * Set the preview device.
     *
     * @param {String} device desktop, tablet or mobile.
     */
    setDevice(device) {
        this.root.querySelector('[data-region="frame"]').dataset.device = device;
        this.root.querySelectorAll('button[data-device]').forEach((b) => {
            b.setAttribute('aria-pressed', b.dataset.device === device ? 'true' : 'false');
        });
    }

    /**
     * Prepare the preview document: selection on click, no navigation, highlight style.
     */
    setupFrame() {
        const doc = this.iframe.contentDocument;
        const style = doc.createElement('style');
        style.textContent = `[data-lyra-section]{cursor:pointer;outline-offset:-3px}
            [data-lyra-section]:hover{outline:2px dashed rgba(16,119,203,.55)}
            [data-lyra-section].lyra-editor-selected{outline:3px solid #1077cb}
            #page-footer,.lyra-setupprompt,[data-region="lyra-ticker"],dialog[data-region="lyra-dialog"]{display:none!important}`;
        doc.head.appendChild(style);
        doc.addEventListener('click', (e) => {
            const node = e.target.closest('[data-lyra-section]');
            if (e.target.closest('a, button, input, select, textarea, summary') || node) {
                if (!e.target.closest('summary')) {
                    e.preventDefault();
                }
            }
            if (node) {
                this.select(node.dataset.lyraSection, false);
            }
        }, true);
        doc.addEventListener('submit', (e) => e.preventDefault(), true);
    }

    /**
     * Container of the sections in the preview.
     *
     * @return {HTMLElement|null}
     */
    container() {
        return this.iframe.contentDocument ? this.iframe.contentDocument.querySelector('[data-region="lyra-page"]') : null;
    }

    /**
     * Highlight a section in the preview.
     *
     * @param {String|null} uid Uid.
     * @param {Boolean} scroll Scroll it into view.
     */
    highlight(uid, scroll) {
        const container = this.container();
        if (!container) {
            return;
        }
        container.querySelectorAll('.lyra-editor-selected').forEach((n) => n.classList.remove('lyra-editor-selected'));
        const node = uid ? container.querySelector(`[data-lyra-section="${uid}"]`) : null;
        if (node) {
            node.classList.add('lyra-editor-selected');
            if (scroll) {
                node.scrollIntoView({behavior: 'smooth', block: 'nearest'});
            }
        }
    }

    /**
     * Re-render one section (debounced for typing).
     *
     * @param {String} uid Uid.
     * @param {Boolean} now Without delay.
     */
    refresh(uid, now) {
        clearTimeout(this.timers[uid]);
        const run = () => {
            const index = this.sections.findIndex((s) => s.uid === uid);
            if (index >= 0) {
                this.renderSection(this.sections[index], index).catch(Notification.exception);
            }
        };
        if (now) {
            run();
        } else {
            this.timers[uid] = setTimeout(run, 350);
        }
    }

    /**
     * Render a section through the fragment API and put it into the preview.
     *
     * @param {Object} section Section.
     * @param {Number} index Position.
     * @return {Promise}
     */
    renderSection(section, index) {
        const pending = new Pending('local_lyra/editor:render');
        const params = {pageid: this.data.page.id, section: JSON.stringify(section), first: index === 0 ? 1 : 0};
        const request = Fragment.loadFragment('local_lyra', 'section', this.data.page.contextid, params);
        // The fragment promise resolves with two values (html, js): keep both.
        const fragment = new Promise((resolve, reject) => {
            request.done((html, js) => resolve({html, js})).fail(reject);
        });
        return Promise.all([this.frameReady, fragment]).then(([, result]) => {
            this.place(section.uid, result.html, result.js);
            pending.resolve();
            return result.html;
        }).catch((e) => {
            pending.resolve();
            throw e;
        });
    }

    /**
     * Put rendered HTML at the right position of the preview.
     *
     * @param {String} uid Uid.
     * @param {String} html HTML.
     * @param {String} js JavaScript of the templates.
     */
    place(uid, html, js) {
        const container = this.container();
        const index = this.sections.findIndex((s) => s.uid === uid);
        if (!container || index < 0) {
            return;
        }
        const doc = this.iframe.contentDocument;
        const holder = doc.createElement('div');
        holder.innerHTML = html;
        const node = holder.firstElementChild || doc.createElement('section');
        if (!node.dataset.lyraSection) {
            node.dataset.lyraSection = uid;
        }
        const existing = container.querySelector(`[data-lyra-section="${uid}"]`);
        if (existing) {
            existing.replaceWith(node);
        } else {
            const next = this.sections.slice(index + 1).map((s) => container.querySelector(`[data-lyra-section="${s.uid}"]`))
                .find(Boolean);
            container.insertBefore(node, next || null);
        }
        if (uid === this.selected) {
            node.classList.add('lyra-editor-selected');
        }
        const win = this.iframe.contentWindow;
        if (js && win.require) {
            win.require(['core/templates'], (Templates) => Templates.runTemplateJS(js));
        }
    }

    /**
     * Bring the preview in line with the section order (moves, deletes, inserts).
     *
     * @return {Promise}
     */
    syncPreview() {
        return this.frameReady.then(() => {
            const container = this.container();
            if (!container) {
                return null;
            }
            const uids = this.sections.map((s) => s.uid);
            container.querySelectorAll('[data-lyra-section]').forEach((node) => {
                if (!uids.includes(node.dataset.lyraSection)) {
                    node.remove();
                }
            });
            const missing = [];
            this.sections.forEach((section, index) => {
                const node = container.querySelector(`[data-lyra-section="${section.uid}"]`);
                if (node) {
                    container.appendChild(node);
                } else {
                    missing.push(this.renderSection(section, index));
                }
            });
            const first = this.sections.length ? this.sections[0].uid : null;
            if (first !== this.firstuid) {
                [this.firstuid, first].forEach((uid) => {
                    if (uid && this.find(uid) && !missing.length) {
                        this.refresh(uid, true);
                    }
                });
                this.firstuid = first;
            }
            return Promise.all(missing);
        });
    }

    /**
     * Re-render every section (after undo and redo).
     *
     * @return {Promise}
     */
    renderAll() {
        return this.frameReady.then(() => {
            const container = this.container();
            if (container) {
                container.innerHTML = '';
            }
            this.firstuid = this.sections.length ? this.sections[0].uid : null;
            return Promise.all(this.sections.map((section, index) => this.renderSection(section, index)));
        }).catch(Notification.exception);
    }

    // Saving.

    /**
     * Save the draft and optionally publish it. One after the other: each save needs the version the last one returned.
     *
     * @param {Boolean} publish Publish.
     * @return {Promise}
     */
    save(publish) {
        this.saving = Promise.resolve(this.saving).then(() => this.send(publish));
        return this.saving;
    }

    /**
     * Send the draft to the server.
     *
     * @param {Boolean} publish Publish.
     * @return {Promise}
     */
    send(publish) {
        const pending = new Pending('local_lyra/editor:save');
        this.status.textContent = this.str.editor_saving;
        const sent = JSON.stringify(this.sections);
        const document = JSON.stringify({schemaversion: 1, sections: this.sections});
        const args = {pageid: this.data.page.id, document, publish, version: this.data.version};
        return Ajax.call([{methodname: 'local_lyra_save_draft', args}])[0]
            .then((result) => {
                this.data.version = result.version;
                // Typed while the request was running: keep it and stay unsaved.
                const edited = JSON.stringify(this.sections) !== sent;
                const saved = edited ? this.sections : JSON.parse(result.document).sections;
                const changed = !edited && JSON.stringify(saved) !== sent;
                this.sections = saved;
                this.setDirty(edited);
                if (!edited) {
                    this.status.textContent = publish ? this.str.editor_published : this.str.editor_saved;
                }
                if (result.dropped.length) {
                    Notification.addNotification({message: this.str.editor_dropped + ' ' + result.dropped.join(', '),
                        type: 'warning'});
                }
                if (changed) {
                    if (this.selected && !this.find(this.selected)) {
                        this.selected = null;
                        this.showList();
                    }
                    this.renderList();
                    if (this.selected) {
                        this.renderInspector();
                    }
                    this.renderAll();
                }
                pending.resolve();
                return result;
            })
            .catch((e) => {
                this.status.textContent = this.str.editor_savefailed;
                pending.resolve();
                Notification.exception(e);
            });
    }
}

/**
 * Start the editor.
 *
 * @param {String} selector Root selector.
 */
export const init = async(selector) => {
    const root = document.querySelector(selector);
    if (!root || root.dataset.initialised) {
        return;
    }
    root.dataset.initialised = '1';
    const pending = new Pending('local_lyra/editor:init');
    const values = await getStrings(STRINGS.map((key) => ({key, component: 'local_lyra'})));
    const str = {};
    STRINGS.forEach((key, i) => {
        str[key] = values[i];
    });
    new Editor(root, str);
    pending.resolve();
};
