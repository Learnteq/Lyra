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
 * Commands of tiny_lyra: one toolbar menu button and an insert menu entry with the components.
 * Each component opens a small TinyMCE dialog and inserts plain, class based HTML that passes
 * the Moodle HTML filter and is styled by tiny_lyra/styles.css in any theme.
 *
 * @module     tiny_lyra/commands
 * @copyright  2026 Learnteq UG (haftungsbeschränkt)
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import {getButtonImage} from 'editor_tiny/utils';
import {component, buttonName, buttonIcon} from './common';

const KEYS = ['buttontitle', 'callout', 'callout_info', 'callout_tip', 'callout_warning', 'callout_important', 'callout_goals',
    'calloutkind', 'title', 'text', 'columns', 'columns2', 'columns3', 'accordion', 'accordionitems', 'buttonlink',
    'buttonlabel', 'buttonurl', 'buttonstyle', 'buttonstyle_primary', 'buttonstyle_secondary', 'box', 'steps', 'stepsitems',
    'insert', 'cancel', 'column', 'defaulttitle_info', 'defaulttitle_tip', 'defaulttitle_warning', 'defaulttitle_important',
    'defaulttitle_goals', 'placeholder'];

/**
 * Setup.
 *
 * @return {Promise<Function>}
 */
export const getSetup = async() => {
    const [values, image] = await Promise.all([
        getStrings(KEYS.map((key) => ({key, component}))),
        getButtonImage('icon', component),
    ]);
    const str = {};
    KEYS.forEach((key, i) => {
        str[key] = values[i];
    });

    return (editor) => {
        const enc = (text) => editor.dom.encode(String(text || ''));
        const paragraphs = (text) => String(text || '').split(/\n{2,}/).map((p) => p.trim()).filter(Boolean)
            .map((p) => '<p>' + enc(p).replace(/\n/g, '<br>') + '</p>').join('') || '<p>' + enc(str.placeholder) + '</p>';
        const selected = () => editor.selection.getContent({format: 'text'});

        const dialog = (title, items, initialData, build) => editor.windowManager.open({
            title,
            body: {type: 'panel', items},
            initialData,
            buttons: [
                {type: 'cancel', text: str.cancel},
                {type: 'submit', text: str.insert, primary: true},
            ],
            onSubmit: (api) => {
                editor.insertContent(build(api.getData()));
                api.close();
            },
        });

        const kinds = ['info', 'tip', 'warning', 'important', 'goals'];
        const actions = {
            callout: () => dialog(str.callout, [
                {type: 'selectbox', name: 'kind', label: str.calloutkind,
                    items: kinds.map((k) => ({value: k, text: str['callout_' + k]}))},
                {type: 'input', name: 'title', label: str.title},
                {type: 'textarea', name: 'text', label: str.text},
            ], {kind: 'tip', title: '', text: selected()}, (d) => '<div class="lyra-callout lyra-callout--' + enc(d.kind) + '">'
                + '<p class="lyra-callout__title">' + enc(d.title || str['defaulttitle_' + d.kind]) + '</p>'
                + paragraphs(d.text) + '</div><p></p>'),
            columns: () => dialog(str.columns, [
                {type: 'selectbox', name: 'count', label: str.columns,
                    items: [{value: '2', text: str.columns2}, {value: '3', text: str.columns3}]},
            ], {count: '2'}, (d) => '<div class="lyra-cols lyra-cols--' + enc(d.count) + '">'
                + Array.from({length: Number(d.count)}, (v, i) => '<div class="lyra-cols__col"><p>' + enc(str.column) + ' '
                    + (i + 1) + '</p></div>').join('') + '</div><p></p>'),
            accordion: () => dialog(str.accordion, [
                {type: 'textarea', name: 'items', label: str.accordionitems},
            ], {items: ''}, (d) => {
                const blocks = String(d.items || '').split(/\n{2,}/).map((b) => b.trim()).filter(Boolean);
                const entries = blocks.length ? blocks : [str.title + '\n' + str.text];
                return entries.map((b) => {
                    const [first, ...rest] = b.split('\n');
                    return '<details class="lyra-details"><summary>' + enc(first) + '</summary>' + paragraphs(rest.join('\n'))
                        + '</details>';
                }).join('') + '<p></p>';
            }),
            button: () => dialog(str.buttonlink, [
                {type: 'input', name: 'label', label: str.buttonlabel},
                {type: 'urlinput', name: 'url', label: str.buttonurl, filetype: 'file'},
                {type: 'selectbox', name: 'style', label: str.buttonstyle, items: [
                    {value: 'primary', text: str.buttonstyle_primary}, {value: 'secondary', text: str.buttonstyle_secondary}]},
            ], {label: selected(), url: {value: ''}, style: 'primary'}, (d) => {
                const url = (d.url && d.url.value) || '#';
                return '<p><a class="btn btn-' + enc(d.style) + ' lyra-btnlink" href="' + enc(url) + '">'
                    + enc(d.label || str.buttonlabel) + '</a></p>';
            }),
            box: () => dialog(str.box, [
                {type: 'input', name: 'title', label: str.title},
                {type: 'textarea', name: 'text', label: str.text},
            ], {title: '', text: selected()}, (d) => '<div class="lyra-box">'
                + (d.title ? '<p class="lyra-box__title">' + enc(d.title) + '</p>' : '') + paragraphs(d.text) + '</div><p></p>'),
            steps: () => dialog(str.steps, [
                {type: 'textarea', name: 'items', label: str.stepsitems},
            ], {items: selected()}, (d) => {
                const lines = String(d.items || '').split('\n').map((l) => l.trim()).filter(Boolean);
                return '<ol class="lyra-stepslist">' + (lines.length ? lines : [str.placeholder])
                    .map((l) => '<li>' + enc(l) + '</li>').join('') + '</ol><p></p>';
            }),
        };
        const entries = [
            ['callout', str.callout], ['box', str.box], ['columns', str.columns], ['accordion', str.accordion],
            ['steps', str.steps], ['button', str.buttonlink],
        ];

        editor.ui.registry.addIcon(buttonIcon, image.html);
        editor.ui.registry.addMenuButton(buttonName, {
            icon: buttonIcon,
            tooltip: str.buttontitle,
            fetch: (callback) => callback(entries.map(([key, text]) => ({type: 'menuitem', text, onAction: actions[key]}))),
        });
        editor.ui.registry.addNestedMenuItem(buttonName, {
            icon: buttonIcon,
            text: str.buttontitle,
            getSubmenuItems: () => entries.map(([key, text]) => ({type: 'menuitem', text, onAction: actions[key]})),
        });
    };
};
