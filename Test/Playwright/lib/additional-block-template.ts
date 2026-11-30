import {test, expect, type Page} from '@playwright/test';

export const HYVA_THEME = 'Hyva/default-csp';
export const LUMA_THEME = 'Magento/luma';

export const copyrightMarkers = {
    before: 'abt-before',
    after: 'abt-after',
    nest: 'abt-nest',
} as const;

export function markerByName(name: string) {
    return `[data-abt-name="${name}"]`;
}

export function getCopyright(page: Page, theme: string) {
    return theme === HYVA_THEME
        ? page.locator('small').filter({has: page.getByRole('link', {name: 'Go to the Hyva LinkedIn profile'})})
        : page.locator('small.copyright');
}

export async function configureTheme(page: Page, theme: string) {
    const token = encodeURIComponent(process.env.TEST_TOKEN ?? '');
    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token, {
        form: {
            config: JSON.stringify({theme, config: {}}),
        },
    });

    const body = await response.text();
    let data: {error?: string; result?: {theme?: {errors?: string[]}}};
    try {
        data = JSON.parse(body);
    } catch {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    if (data.error) {
        throw new Error('Configure error: ' + data.error);
    }

    expect(response.ok(), 'Configure endpoint succeeded').toBe(true);
    const themeErrors = data.result?.theme?.errors ?? [];
    const themeMissing = themeErrors.some(error => error.includes('not found'));
    test.skip(themeMissing && !process.env.CI, `Theme "${theme}" is not installed`);
    expect(themeErrors, 'Configure theme errors').toEqual([]);
}

export async function openHomepage(page: Page) {
    const response = await page.goto('/');
    expect(response?.status(), 'Homepage response status').toBe(200);
}

export {test, expect};
