import { afterEach, describe, expect, it, vi } from 'vitest';
import { Application, Controller } from '@hotwired/stimulus';
import { waitFor } from '@testing-library/dom';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { clearDOM, mountDOM } from './stimulus-helpers.js';

const guardTemplate = readFileSync(
    resolve(process.cwd(), '../templates/components/AdminAction/_ConfirmGuard.html.twig'),
    'utf8',
);
const inlineHandler = guardTemplate.match(/onclick="([^"]+)"/)?.[1];

if (!inlineHandler) {
    throw new Error('Could not find the inline confirmation handler in _ConfirmGuard.html.twig');
}

function createHandler(message) {
    const source = inlineHandler.replace('{{ escapedMessage }}', message);
    return new Function('event', source);
}

describe('batch action confirmation guard', () => {
    /** @type {Application} */
    let application;

    afterEach(() => {
        application?.stop();
        clearDOM();
        vi.unstubAllGlobals();
    });

    async function mountActionButton() {
        const action = vi.fn();
        class LiveController extends Controller {
            action() {
                action();
            }
        }

        const container = mountDOM(`
            <button type="button" data-controller="live" data-action="live#action">
                Execute
            </button>
        `);
        const button = container.querySelector('button');

        return {
            action,
            button,
            connect: async () => {
                application = Application.start();
                application.register('live', LiveController);
                await waitFor(() => {
                    if (!application.getControllerForElementAndIdentifier(button, 'live')) {
                        throw new Error('Live controller has not connected yet');
                    }
                });
            },
        };
    }

    it('does not call the LiveComponent action when the user cancels', async () => {
        const confirm = vi.fn(() => false);
        vi.stubGlobal('confirm', confirm);
        const { action, button, connect } = await mountActionButton();

        button.onclick = createHandler('Confirm action?');
        await connect();
        button.click();

        expect(confirm).toHaveBeenCalledOnce();
        expect(action).not.toHaveBeenCalled();
    });

    it('calls the LiveComponent action once when the user confirms', async () => {
        const confirm = vi.fn(() => true);
        vi.stubGlobal('confirm', confirm);
        const { action, button, connect } = await mountActionButton();

        button.onclick = createHandler('Confirm action?');
        await connect();
        button.click();

        expect(confirm).toHaveBeenCalledOnce();
        expect(action).toHaveBeenCalledOnce();
    });

    it('keeps the guard ahead of Stimulus when its message is updated after connect', async () => {
        const confirm = vi.fn(() => false);
        vi.stubGlobal('confirm', confirm);
        const { action, button, connect } = await mountActionButton();

        button.onclick = createHandler('Original message?');
        await connect();
        button.onclick = createHandler('Updated message?');
        button.click();

        expect(confirm).toHaveBeenCalledOnce();
        expect(action).not.toHaveBeenCalled();
    });
});
