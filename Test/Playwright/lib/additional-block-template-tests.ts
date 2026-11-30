import {
    test,
    expect,
    configureTheme,
    openHomepage,
    getCopyright,
    copyrightMarkers,
    markerByName,
} from './additional-block-template';

export function defineAdditionalBlockTemplateTests(theme: string) {
    test.beforeEach(async function ({page}) {
        await configureTheme(page, theme);
        await openHomepage(page);
        await expect(getCopyright(page, theme), 'Copyright block for the configured theme').toHaveCount(1);
    });

    test('renders before and after as immediate siblings of the copyright block', async function ({page}) {
        const copyright = getCopyright(page, theme);
        await expect(copyright.locator('xpath=preceding-sibling::*[1]')).toHaveAttribute('data-abt-position', 'before');
        await expect(copyright.locator('xpath=following-sibling::*[1]')).toHaveAttribute('data-abt-position', 'after');
    });

    test('nests the marker inside the copyright block', async function ({page}) {
        const copyright = getCopyright(page, theme);
        await expect(copyright.locator(':scope > [data-abt-position="nest"]:last-child')).toHaveCount(1);
    });

    test('exposes the layout item name to each copyright template', async function ({page}) {
        for (const [position, name] of Object.entries(copyrightMarkers)) {
            const marker = page.locator(`${markerByName(name)}[data-abt-position="${position}"]`);
            await expect(marker).toHaveCount(1);
        }
    });

    test('renders each marker exactly once on repeated homepage requests', async function ({page}) {
        const names = [...Object.values(copyrightMarkers), 'default', 'abt-render-when-empty'];
        for (const load of ['first', 'second']) {
            if (load === 'second') {
                await openHomepage(page);
            }

            await expect(page.locator('[data-abt-position]'), `Total markers on ${load} load`).toHaveCount(names.length);
            for (const name of names) {
                await expect(page.locator(markerByName(name)), `${name} on ${load} load`).toHaveCount(1);
            }
        }
    });

    test('omits templates with an invalid path or position', async function ({page}) {
        await expect(page.locator(markerByName('abt-after'))).toHaveCount(1);
        await expect(page.locator(markerByName('abt-invalid-path'))).toHaveCount(0);
        await expect(page.locator(markerByName('abt-invalid-position'))).toHaveCount(0);
    });

    test('renders a string argument after the original template with the default name', async function ({page}) {
        await expect(page.locator(`[data-abt-main] + ${markerByName('default')}[data-abt-position="after"]`))
            .toHaveCount(1);
    });

    test('only renders opted-in additional templates when the original block is empty', async function ({page}) {
        await expect(page.locator(`${markerByName('abt-render-when-empty')}[data-abt-position="after"]`))
            .toHaveCount(1);
        await expect(page.locator(markerByName('abt-skip-when-empty'))).toHaveCount(0);
    });
}
