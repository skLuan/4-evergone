import { EditorState, Compartment, Prec, StateEffect, StateField } from '@codemirror/state';
import { Decoration, EditorView, keymap } from '@codemirror/view';
import { indentWithTab } from '@codemirror/commands';
import { html } from '@codemirror/lang-html';
import { oneDark } from '@codemirror/theme-one-dark';
import { basicSetup } from 'codemirror';

/**
 * Un solo texto con <style>, HTML y <script>. Los botones CSS / HTML / JS llevan a esa parte y
 * atenúan el resto, pero nada se oculta ni se separa: Ctrl+A sigue seleccionando todo.
 */

const setFocus = StateEffect.define();
const dimmed = Decoration.line({ class: 'cm-dimmed' });

/** Tramos [inicio, fin] de cada parte del texto. */
export function findParts(code) {
    const css = [];
    const js = [];
    const pattern = /<!--[\s\S]*?-->|<(style|script)\b[^>]*>[\s\S]*?(?:<\/\1\b[^>]*>|$)/gi;

    for (const match of code.matchAll(pattern)) {
        const list = { style: css, script: js }[match[1]?.toLowerCase()];
        list?.push([match.index, match.index + match[0].length]);
    }

    const others = [...css, ...js].sort((a, b) => a[0] - b[0]);
    const markup = [];
    let position = 0;

    for (const [from, to] of [...others, [code.length, code.length]]) {
        const text = code.slice(position, from);
        if (text.trim()) {
            const start = position + text.search(/\S/);
            markup.push([start, start + text.trim().length]);
        }
        position = to;
    }

    return { css, html: markup, js };
}

function decorate(state, part) {
    if (!part) return Decoration.none;

    const ranges = findParts(state.doc.toString())[part];
    if (!ranges.length) return Decoration.none;

    const lines = [];
    for (let number = 1; number <= state.doc.lines; number++) {
        const line = state.doc.line(number);
        if (!ranges.some(([from, to]) => line.to >= from && line.from <= to)) {
            lines.push(dimmed.range(line.from));
        }
    }

    return Decoration.set(lines);
}

const focusField = StateField.define({
    create: () => ({ part: null, decorations: Decoration.none }),
    update(value, transaction) {
        let { part } = value;
        for (const effect of transaction.effects) {
            if (effect.is(setFocus)) part = effect.value;
        }
        if (part === value.part && !transaction.docChanged) return value;

        return { part, decorations: decorate(transaction.state, part) };
    },
    provide: (field) => EditorView.decorations.from(field, (value) => value.decorations),
});

export default ({ state, label }) => {
    // Fuera del objeto de Alpine: un proxy reactivo rompe CodeMirror.
    let view = null;
    let themeObserver = null;
    const theme = new Compartment();
    const currentTheme = () => (document.documentElement.classList.contains('dark') ? oneDark : []);

    return {
        state,
        part: null,

        init() {
            const clearFocus = () => {
                if (!view.state.field(focusField).part) return false;
                view.dispatch({ effects: setFocus.of(null) });
                return true;
            };

            view = new EditorView({
                parent: this.$refs.editor,
                state: EditorState.create({
                    doc: this.state ?? '',
                    extensions: [
                        Prec.highest(
                            keymap.of([
                                // Quita el enfoque y deja que CodeMirror seleccione todo.
                                { key: 'Mod-a', run: () => (clearFocus(), false) },
                                { key: 'Escape', run: clearFocus },
                            ]),
                        ),
                        basicSetup,
                        keymap.of([indentWithTab]),
                        html(),
                        focusField,
                        theme.of(currentTheme()),
                        EditorView.contentAttributes.of({ 'aria-label': label }),
                        EditorView.updateListener.of((update) => {
                            if (update.docChanged) this.state = update.state.doc.toString();
                            this.part = update.state.field(focusField).part;
                        }),
                    ],
                }),
            });

            this.$watch('state', (value) => {
                const code = (value ?? '').replace(/\r\n?/g, '\n');
                if (code === view.state.doc.toString()) return;
                view.dispatch({ changes: { from: 0, to: view.state.doc.length, insert: code } });
            });

            themeObserver = new MutationObserver(() => view.dispatch({ effects: theme.reconfigure(currentTheme()) }));
            themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
        },

        focus(part) {
            if (this.part === part) {
                view.dispatch({ effects: setFocus.of(null) });
                view.focus();
                return;
            }

            let changes;
            let position = findParts(view.state.doc.toString())[part][0]?.[0];

            if (position === undefined) {
                const end = view.state.doc.length;
                if (part === 'css') {
                    changes = { from: 0, insert: '<style>\n\n</style>\n\n' };
                    position = '<style>\n'.length;
                } else if (part === 'js') {
                    changes = { from: end, insert: '\n\n<script>\n\n</script>\n' };
                    position = end + '\n\n<script>\n'.length;
                } else {
                    position = end;
                }
            }

            view.dispatch({
                changes,
                selection: { anchor: position },
                effects: setFocus.of(part),
            });
            view.focus();
            // Solo el editor: EditorView.scrollIntoView movería también la página del panel.
            view.scrollDOM.scrollTop = view.lineBlockAt(position).top;
        },

        destroy() {
            themeObserver?.disconnect();
            view?.destroy();
        },
    };
};
