import path from 'node:path';

import { expect, test } from 'vitest';

import { findTailwindEntryPoint, readClassNames, readThemeColors } from '#eslint/utils/tailwind-entry-point.ts';

const FIXTURES_DIRECTORY = path.join(process.cwd(), 'tests/js/fixtures/tailwind');

test('takes the stylesheet importing tailwindcss that no other stylesheet imports', async () => {
  await expect(findTailwindEntryPoint(path.join(FIXTURES_DIRECTORY, 'single'))).resolves.toBe('assets/app.css');
});

test('follows relative imports to the stylesheet importing tailwindcss', async () => {
  await expect(findTailwindEntryPoint(path.join(FIXTURES_DIRECTORY, 'nested'))).resolves.toBe('assets/app.css');
});

test('skips stylesheets in ignored paths', async () => {
  await expect(findTailwindEntryPoint(path.join(FIXTURES_DIRECTORY, 'ignored'))).resolves.toBe('assets/app.css');
});

test('fails without a stylesheet importing tailwindcss', async () => {
  await expect(findTailwindEntryPoint(path.join(FIXTURES_DIRECTORY, 'none'))).rejects.toThrow(
    'Unable to find a stylesheet importing "tailwindcss", set "tailwind.entryPoint".',
  );
});

test('fails with several stylesheets importing tailwindcss', async () => {
  await expect(findTailwindEntryPoint(path.join(FIXTURES_DIRECTORY, 'several'))).rejects.toThrow(
    'Several stylesheets import "tailwindcss": "assets/admin.css" and "assets/app.css", set "tailwind.entryPoint".',
  );
});

test('reads the palettes a theme defines across its relative imports', () => {
  expect(readThemeColors(path.join(FIXTURES_DIRECTORY, 'theme/assets/app.css'))).toStrictEqual({
    definedPaletteNames: new Set([
      'brand',
      'gray',
    ]),
    isPaletteReset: false,
  });
});

test('notices a theme resetting the color palette', () => {
  expect(readThemeColors(path.join(FIXTURES_DIRECTORY, 'reset/assets/app.css'))).toStrictEqual({
    definedPaletteNames: new Set(),
    isPaletteReset: true,
  });
});

test('reads the class names a plugin stylesheet defines, nested ones included', () => {
  expect(readClassNames(path.join(FIXTURES_DIRECTORY, 'plugin/plugin.css'))).toStrictEqual([
    'dropdown',
    'dropdown-open',
    'dropdown-content',
    'tab',
    'tab-active',
    'toggle',
  ]);
});
