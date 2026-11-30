/**
 * @internal @brnshkr/config/eslint
 */

import { REQUIRED_ATTRIBUTES } from '#eslint/configs/html.ts';
import { MAX_LEN_OPTIONS } from '#eslint/configs/style.ts';
import { getTypeAwareIgnores } from '#eslint/configs/typescript.ts';
import { FILE_NAMES_TO_IGNORE, getNameReplacements } from '#eslint/configs/unicorn.ts';
import { MAIN_SCOPES, SUB_SCOPES } from '#eslint/types/scopes.ts';
import { buildConfigName } from '#eslint/utils/config.ts';

import {
  getHtmlScriptFileGlobs,
  GLOB_CJS,
  GLOB_DEVELOPMENT_FILES,
  GLOB_DTS,
  GLOB_EXAMPLES,
  GLOB_HTML_FILES,
  GLOB_HTML_TWIG,
  GLOB_JSDOC_EXPRESSION_FILES,
  GLOB_MAIL_DIRECTORIES,
  GLOB_MD_CODE_BLOCKS,
  GLOB_SCRIPT_FILES,
  GLOB_STYLELINT_CONFIG,
  GLOB_SVELTE,
  GLOB_TEMPLATE_FILES,
  GLOB_TEST_FILES,
  GLOB_TOML,
  GLOB_TS,
  GLOB_YAML,
  GLOB_YAML_FIXED_EXTENSION_FILES,
} from '#eslint/utils/globs.ts';

import {
  BUILTIN_MODULE,
  isModuleEnabled,
  MODULES,
  PACKAGES,
} from '#eslint/utils/module.ts';

import { doesTsConfigExist, resolveTsConfigPath } from '#eslint/utils/tsconfig.ts';
import { doAllPackagesExist } from '#shared/utils/module.ts';
import { packageOrganization } from '#shared/utils/package-json.ts';
import { isPackageInstalled } from '#shared/utils/resolve.ts';

import type { Config } from '#eslint/types/config.ts';
import type { TypescriptOptions } from '#eslint/types/options.ts';

const buildJsOverrides = (): Config[] => [
  {
    name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.JAVASCRIPT}/scripts`),
    files: ['scripts/**/*.?(c)js'],
    languageOptions: {
      sourceType: 'script',
      parserOptions: {
        sourceType: 'script',
      },
    },
    rules: {
      'no-console': 'off',
      strict: ['error', 'global'],
    },
  },
  {
    name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.JAVASCRIPT}/cjs`),
    files: [GLOB_CJS],
    languageOptions: {
      sourceType: 'commonjs',
      parserOptions: {
        sourceType: 'commonjs',
      },
    },
    rules: {
      strict: ['error', 'global'],
      'unicorn/prefer-module': 'off',
      'ts/no-require-imports': 'off',
    },
  },
];

const buildTsOverrides = (): Config[] => (isModuleEnabled(MODULES.typescript)
  ? [
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.TYPESCRIPT}/ts`),
      files: [GLOB_TS],
      rules: {
        strict: 'off',
      },
    },
    ...((isModuleEnabled(MODULES.import) || isModuleEnabled(MODULES.node))
      ? [
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.TYPESCRIPT}/imports`),
          files: GLOB_SCRIPT_FILES,
          ignores: [GLOB_MD_CODE_BLOCKS],
          rules: {
            ...(isModuleEnabled(MODULES.import)
              ? {
                'import/default': 'off',
                'import/named': 'off',
                'import/no-named-as-default-member': 'off',
                'import/no-unresolved': 'off',
              }
              : {}),
            ...(isModuleEnabled(MODULES.node)
              ? {
                'node/no-missing-import': 'off',
              }
              : {}),
          },
        } satisfies Config,
      ]
      : []),
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.TYPESCRIPT}/dts`),
      files: [GLOB_DTS],
      rules: {
        'max-lines': 'off',
        'no-restricted-syntax': 'off',
        'no-var': 'off',
        'vars-on-top': 'off',
        'comments/no-unlimited-disable': 'off',
        'import/no-extraneous-dependencies': 'off',
        'import/unambiguous': 'off',
        'import/no-default-export': 'off',
        'import/no-named-as-default': 'off',
        'import/no-named-as-default-member': 'off',
      },
    },
  ]
  : []);

const isTypeAware = (typescriptOptions?: Partial<TypescriptOptions>): boolean => isModuleEnabled(MODULES.typescript)
  && (typescriptOptions?.typeAware ?? doesTsConfigExist(resolveTsConfigPath(typescriptOptions))) !== false;

const buildTypeAwareImportOverrides = (typescriptOptions?: Partial<TypescriptOptions>): Config[] => (
  (isModuleEnabled(MODULES.import) && isTypeAware(typescriptOptions))
    ? [
      {
        name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.TYPESCRIPT}/type-aware`),
        files: [GLOB_TS],
        ignores: getTypeAwareIgnores(typescriptOptions),
        rules: {
          'import/no-deprecated': 'off',
        },
      },
    ]
    : []
);

const buildTypeUnawareJsdocOverrides = (typescriptOptions?: Partial<TypescriptOptions>): Config[] => {
  if (!isModuleEnabled(MODULES.jsdoc)) {
    return [];
  }

  const typeUnawareFiles = isTypeAware(typescriptOptions)
    ? getTypeAwareIgnores(typescriptOptions)
    : GLOB_SCRIPT_FILES;

  return typeUnawareFiles.length > 0
    ? [
      {
        name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.JSDOC}/type-unaware`),
        files: typeUnawareFiles,
        rules: {
          'jsdoc/no-unnecessary-type-assertion': 'off',
        },
      },
    ]
    : [];
};

const buildTestOverrides = (): Config[] => (isModuleEnabled(MODULES.test)
  ? [
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.TEST}/general`),
      files: GLOB_TEST_FILES,
      rules: {
        'node/no-sync': 'off',
      },
    },
  ]
  : []);

const buildBuiltinOverrides = (): Config[] => (isModuleEnabled(BUILTIN_MODULE)
  ? [
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.TEST}/error-tags`),
      files: GLOB_TEST_FILES,
      rules: {
        [<const>`${packageOrganization}/require-rejects`]: 'off',
        [<const>`${packageOrganization}/require-throws`]: 'off',
      },
    },
  ]
  : []);

const buildUnicornOverrides = (): Config[] => (isModuleEnabled(MODULES.unicorn)
  ? [
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.JAVASCRIPT}/classes`),
      files: [
        ...GLOB_SCRIPT_FILES.map((glob) => `**/classes/${glob}`),
        ...GLOB_SCRIPT_FILES.map((glob) => `**/errors/${glob}`),
      ],
      rules: {
        'unicorn/filename-case': [
          'error',
          {
            case: 'pascalCase',
            checkDirectories: false,
            ignore: FILE_NAMES_TO_IGNORE,
          },
        ],
      },
    },
    ...(isModuleEnabled(MODULES.html)
      ? [
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.UNICORN}/template-bundles`),
          files: [`**/templates/bundles/${GLOB_HTML_TWIG}`],
          rules: {
            'unicorn/filename-case': 'off',
          },
        } satisfies Config,
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.UNICORN}/template-components`),
          files: [`**/templates/components/${GLOB_HTML_TWIG}`],
          rules: {
            'unicorn/filename-case': [
              'error',
              {
                case: 'pascalCase',
                directoryRoots: ['templates/components'],
                ignore: FILE_NAMES_TO_IGNORE,
              },
            ],
          },
        } satisfies Config,
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.UNICORN}/html-names`),
          files: GLOB_HTML_FILES,
          rules: {
            'unicorn/name-replacements': getNameReplacements([
              String.raw`[\[(]`,
              ...(isModuleEnabled(MODULES.tailwind)
                ? [
                  '-e(?:-|$)',
                ]
                : []),
              ...(isPackageInstalled('daisyui')
                ? [
                  '(?:^|:)btn(?:-|$)',
                  '(?:^|:)pika-prev$',
                ]
                : []),
            ]),
          },
        } satisfies Config,
      ]
      : []),
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.UNICORN}/stylelint`),
      files: [GLOB_STYLELINT_CONFIG],
      rules: {
        'unicorn/no-null': 'off',
      },
    },
  ]
  : []);

const buildSecurityOverrides = (): Config[] => ((isModuleEnabled(MODULES.security) && isModuleEnabled(MODULES.regexp))
  ? [
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.SECURITY}/regexp`),
      files: GLOB_SCRIPT_FILES,
      rules: {
        'security/detect-unsafe-regex': 'off',
      },
    },
  ]
  : []);

const buildJsdocOverrides = (): Config[] => (isModuleEnabled(MODULES.jsdoc)
  ? [
    ...(isModuleEnabled(BUILTIN_MODULE)
      ? [
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.JSDOC}/internal-tag`),
          files: GLOB_SCRIPT_FILES,
          settings: {
            jsdoc: {
              structuredTags: {
                internal: {
                  name: 'text',
                  type: false,
                },
              },
            },
          },
          rules: {
            'jsdoc/empty-tags': 'off',
          },
        } satisfies Config,
      ]
      : []),
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.JSDOC}/${SUB_SCOPES.EXAMPLES}`),
      files: [GLOB_EXAMPLES],
      rules: {
        'no-console': 'off',
        'no-undef': 'off',
        'no-unused-expressions': 'off',
        'no-unused-vars': 'off',
        'node/no-missing-import': 'off',
        'node/no-missing-require': 'off',
        strict: 'off',
        'import/no-unresolved': 'off',
        'import/no-self-import': 'off',
        'import/unambiguous': 'off',
        'style/eol-last': 'off',
        'style/no-multiple-empty-lines': 'off',
        'ts/no-unused-expressions': 'off',
        'ts/no-unused-vars': 'off',
        'unicorn/no-null': 'off',
        'unicorn/no-useless-undefined': 'off',
        'unused/no-unused-imports': 'off',
        'unused/no-unused-vars': 'off',
      },
    },
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.JSDOC}/default-expressions`),
      files: GLOB_JSDOC_EXPRESSION_FILES,
      rules: {
        'no-empty-function': 'off',
        'no-new': 'off',
        strict: 'off',
        'import/unambiguous': 'off',
        'style/eol-last': 'off',
        'style/no-extra-parens': 'off',
        'style/semi': 'off',
      },
    },
  ]
  : []);

const buildSvelteOverrides = (): Config[] => (isModuleEnabled(MODULES.svelte)
  ? [
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.SVELTE}/general`),
      files: [GLOB_SVELTE],
      rules: {
        'no-inner-declarations': 'off',
        'no-self-assign': 'off',
        'import/no-rename-default': 'off',
        'import/unambiguous': 'off',
        'svelte/comment-directive': [
          'error',
          {
            reportUnusedDisableDirectives: true,
          },
        ],
        'svelte/system': 'error',
      },
    },
    ...(isModuleEnabled(MODULES.unicorn)
      ? [
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.SVELTE}/components`),
          files: [
            `**/components/${GLOB_SVELTE}`,
          ],
          rules: {
            'unicorn/filename-case': [
              'error',
              {
                case: 'pascalCase',
                checkDirectories: false,
              },
            ],
          },
        } satisfies Config,
      ]
      : []),
    ...((isModuleEnabled(MODULES.tailwind)
      && doAllPackagesExist([PACKAGES.ESLINT_PLUGIN_BETTER_TAILWINDCSS, PACKAGES.HTML_ESLINT_PLUGIN_SVELTE]))
      ? [
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.SVELTE}/tailwind`),
          files: [GLOB_SVELTE],
          rules: {
            'svelte-html/class-spacing': 'off',
            'svelte-html/no-duplicate-class': 'off',
          },
        } satisfies Config,
      ]
      : []),
  ]
  : []);

const buildTomlOverrides = (): Config[] => (isModuleEnabled(MODULES.toml)
  ? [
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.TOML}/general`),
      files: [GLOB_TOML],
      rules: {
        'no-irregular-whitespace': 'off',
      },
    },
  ]
  : []);

const buildYamlOverrides = (): Config[] => (isModuleEnabled(MODULES.yaml)
  ? [
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.YAML}/general`),
      files: [GLOB_YAML],
      rules: {
        'no-irregular-whitespace': 'off',
        'no-unused-vars': 'off',
      },
    },
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.YAML}/extension`),
      files: GLOB_YAML_FIXED_EXTENSION_FILES,
      rules: {
        'yaml/file-extension': 'off',
      },
    },
  ]
  : []);

const buildHtmlOverrides = (): Config[] => (isModuleEnabled(MODULES.html)
  ? [
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.HTML}/template-bundles`),
      ignores: [`**/templates/bundles/*/${GLOB_HTML_TWIG}`],
    },
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.HTML}/templates`),
      files: GLOB_TEMPLATE_FILES,
      rules: {
        'html/indent': 'off',
        'html/require-closing-tags': 'off',
        'html/require-li-container': 'off',
        'html/require-meta-charset': 'off',
        'html/require-meta-description': 'off',
        'html/require-meta-viewport': 'off',
        'html/require-open-graph-protocol': 'off',
        'html/require-title': 'off',
      },
    },
    {
      name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.HTML}/mails`),
      files: GLOB_TEMPLATE_FILES.map((glob) => `${GLOB_MAIL_DIRECTORIES}/${glob}`),
      rules: {
        'html/head-order': 'off',
        'html/no-inline-styles': 'off',
        'html/no-obsolete-attrs': 'off',
        'html/no-obsolete-tags': 'off',
        'html/require-attrs': [
          'error',
          ...REQUIRED_ATTRIBUTES.filter((requirement) => requirement.attr !== 'decoding' && requirement.attr !== 'loading'),
        ],
        'html/use-baseline': 'off',
      },
    },
    ...(isModuleEnabled(MODULES.style)
      ? [
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.HTML}/style`),
          files: GLOB_HTML_FILES,
          rules: {
            'style/max-len': [
              'error',
              {
                ...MAX_LEN_OPTIONS,
                ignorePattern: String.raw`\sclass=["']`,
              },
            ],
          },
        } satisfies Config,
      ]
      : []),
    ...((isModuleEnabled(MODULES.tailwind) && doAllPackagesExist([PACKAGES.ESLINT_PLUGIN_BETTER_TAILWINDCSS]))
      ? [
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.HTML}/tailwind`),
          files: GLOB_HTML_FILES,
          rules: {
            'html/class-spacing': 'off',
            'html/no-duplicate-class': 'off',
          },
        } satisfies Config,
        {
          name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.TAILWIND}/mails`),
          files: GLOB_TEMPLATE_FILES.map((glob) => `${GLOB_MAIL_DIRECTORIES}/${glob}`),
          rules: {
            'tailwind/no-unknown-classes': 'off',
          },
        } satisfies Config,
      ]
      : []),
  ]
  : []);

const buildHtmlScriptOverrides = (): Config[] => {
  const htmlScriptFiles = getHtmlScriptFileGlobs();
  const isInternalTagSupported = isModuleEnabled(BUILTIN_MODULE) && isModuleEnabled(MODULES.jsdoc);

  return htmlScriptFiles.length > 0
    ? [
      {
        name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${MAIN_SCOPES.HTML}/scripts`),
        files: htmlScriptFiles,
        ...(isInternalTagSupported
          ? {
            settings: {
              jsdoc: {
                structuredTags: {
                  internal: {
                    name: 'text',
                    type: false,
                  },
                },
              },
            },
          }
          : undefined),
        rules: {
          'capitalized-comments': 'off',
          'no-inline-comments': 'off',
          ...(isModuleEnabled(BUILTIN_MODULE)
            ? {
              [<const>`${packageOrganization}/require-import-alias`]: 'off',
            }
            : {}),
          ...(isInternalTagSupported
            ? {
              'jsdoc/empty-tags': 'off',
            }
            : {}),
          ...(isModuleEnabled(MODULES.import)
            ? {
              'import/extensions': ['error', 'ignorePackages'],
              'import/unambiguous': 'off',
            }
            : {}),
          ...((isModuleEnabled(MODULES.security) && isModuleEnabled(MODULES.regexp))
            ? {
              'security/detect-unsafe-regex': 'off',
            }
            : {}),
          ...(isModuleEnabled(MODULES.style)
            ? {
              'style/spaced-comment': 'off',
            }
            : {}),
        },
      },
    ]
    : [];
};

const buildDevelopmentOverrides = (): Config[] => [
  {
    name: buildConfigName(MAIN_SCOPES.OVERRIDES, `${SUB_SCOPES.DEVELOPMENT}/general`),
    files: GLOB_DEVELOPMENT_FILES,
    rules: {
      'max-lines': 'off',
      'max-lines-per-function': 'off',
      'no-irregular-whitespace': 'off',
      'no-restricted-exports': 'off',
      'import/max-dependencies': 'off',
      'import/no-default-export': 'off',
      'import/no-rename-default': 'off',
      'import/no-named-as-default-member': 'off',
      'node/no-sync': 'off',
      'unicorn/no-barrel-files': 'off',
    },
  },
];

export const overrides = (typescriptOptions?: boolean | Partial<TypescriptOptions>): Config[] => {
  const resolvedTypescriptOptions = typeof typescriptOptions === 'object'
    ? typescriptOptions
    : undefined;

  return [
    ...buildJsOverrides(),
    ...buildTsOverrides(),
    ...buildTypeAwareImportOverrides(resolvedTypescriptOptions),
    ...buildTypeUnawareJsdocOverrides(resolvedTypescriptOptions),
    ...buildTestOverrides(),
    ...buildBuiltinOverrides(),
    ...buildUnicornOverrides(),
    ...buildSecurityOverrides(),
    ...buildJsdocOverrides(),
    ...buildHtmlOverrides(),
    ...buildHtmlScriptOverrides(),
    ...buildSvelteOverrides(),
    ...buildTomlOverrides(),
    ...buildYamlOverrides(),
    ...buildDevelopmentOverrides(),
  ];
};
