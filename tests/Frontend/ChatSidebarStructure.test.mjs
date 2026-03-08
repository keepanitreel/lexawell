import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import path from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';
import { NodeTypes, parse as parseTemplate } from '@vue/compiler-dom';
import { parse as parseSfc } from '@vue/compiler-sfc';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const componentPath = path.resolve(
    __dirname,
    '../../resources/js/components/chat/ChatSidebar.vue',
);

const source = await readFile(componentPath, 'utf8');
const { descriptor } = parseSfc(source);

assert.ok(descriptor.scriptSetup, 'ChatSidebar should use <script setup>.');
assert.ok(descriptor.template, 'ChatSidebar should have a template.');

const templateAst = parseTemplate(descriptor.template.content);

function walk(nodes, visit) {
    for (const node of nodes) {
        visit(node);

        if (node.type === NodeTypes.ELEMENT || node.type === NodeTypes.ROOT) {
            walk(node.children ?? [], visit);
        }

        if (node.type === NodeTypes.IF) {
            for (const branch of node.branches) {
                walk(branch.children ?? [], visit);
            }
        }

        if (node.type === NodeTypes.FOR) {
            walk(node.children ?? [], visit);
        }
    }
}

function elementHasStaticAttribute(node, name, value) {
    return node.props?.some(
        (prop) =>
            prop.type === NodeTypes.ATTRIBUTE
            && prop.name === name
            && prop.value?.content === value,
    );
}

function hasDescendant(node, predicate) {
    let found = false;

    walk(node.children ?? [], (child) => {
        if (!found && predicate(child)) {
            found = true;
        }
    });

    return found;
}

function collectElements(tag) {
    const matches = [];

    walk(templateAst.children, (node) => {
        if (node.type === NodeTypes.ELEMENT && node.tag === tag) {
            matches.push(node);
        }
    });

    return matches;
}

test('conversation action dropdown stays outside the navigation link', () => {
    const linkNodes = collectElements('Link');

    assert.ok(linkNodes.length > 0, 'Expected at least one conversation Link.');

    for (const linkNode of linkNodes) {
        assert.equal(
            hasDescendant(
                linkNode,
                (child) =>
                    child.type === NodeTypes.ELEMENT
                    && (child.tag === 'DropdownMenu'
                        || elementHasStaticAttribute(
                            child,
                            'data-test',
                            'conversation-menu-trigger',
                        )),
            ),
            false,
            'Conversation links should not contain the dropdown or trigger button.',
        );
    }
});

test('conversation action dropdown is controlled by row open state', () => {
    assert.match(
        descriptor.scriptSetup.content,
        /openConversationMenuId\s*=\s*ref<number\s*\|\s*null>\(null\)/,
    );
    assert.match(
        descriptor.scriptSetup.content,
        /function setConversationMenuOpen\(/,
    );
    assert.match(
        descriptor.template.content,
        /:open="isConversationMenuOpen\(conversation\.id\)"/,
    );
    assert.match(
        descriptor.template.content,
        /@update:open=/,
    );
});

