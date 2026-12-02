/**
 * @internal @brnshkr/config/vitest
 */

import { getEnvironmentValue } from '#shared/utils/environment.ts';
import { GLOB_IGNORES, GLOB_JS_TS, GLOB_TEST_FILES } from '#shared/utils/globs.ts';
import { packageOrganization } from '#shared/utils/package-json.ts';
import { createSkippedTestsReporter } from '#vitest/utils/reporter.ts';

import type { Config } from '#vitest/types/config.ts';

const NARROWED_IGNORES = new Map([
  [
    '**/dist/**',
    [
      'dist/**',
    ],
  ],
  [
    '**/node_modules/**',
    [
      `**/node_modules/!(@${packageOrganization})/**`,
      `**/node_modules/@${packageOrganization}/*/!(dist)/**`,
    ],
  ],
]);

export const test = (): Config[] => [
  {
    resolve: {
      tsconfigPaths: true,
    },
    test: {
      include: GLOB_TEST_FILES,
      exclude: GLOB_IGNORES.flatMap((glob) => NARROWED_IGNORES.get(glob) ?? glob),
      coverage: {
        include: [
          `src/${GLOB_JS_TS}`,
        ],
      },
      sequence: {
        shuffle: true,
      },
      expect: {
        requireAssertions: true,
      },
      reporters: [
        'default',
        createSkippedTestsReporter(),
        ...(getEnvironmentValue('GITHUB_ACTIONS') === 'true'
          ? [
            [
              'github-actions',
              {
                jobSummary: {
                  enabled: false,
                },
              },
            ] satisfies [string, Record<string, unknown>],
          ]
          : []),
      ],
    },
  },
];
