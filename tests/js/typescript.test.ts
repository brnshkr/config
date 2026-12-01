import { expect, test } from 'vitest';

import { run } from '#tests/utils/command.ts';

test('expected typescript config', () => {
  expect(run('bun tsc --showConfig --project conf/tsconfig.base.json').replaceAll('./conf/', './')).toMatchSnapshot();
});
