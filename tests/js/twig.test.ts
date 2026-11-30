import { readFile } from 'node:fs/promises';
import path from 'node:path';

import { ESLint } from 'eslint';

import {
  expect,
  onTestFinished,
  test,
  vi,
} from 'vitest';

import { createTwigProcessor, getTwigFunctions } from '#eslint/configs/twig.ts';
import { getConfig } from '#eslint/index.ts';
import { objectEntries, objectFromEntries } from '#shared/utils/object.ts';

import type { Linter } from 'eslint';
import type { TwigFunction } from '#eslint/types/options.ts';
import type { Maybe } from '#shared/types/core.ts';

interface Scenario {
  readonly template: string;
}

interface PathScenario extends Scenario {
  readonly path: string;
}

interface ScenarioResult {
  readonly block: Maybe<string>;
  readonly messages: Maybe<Pick<Linter.LintMessage, 'column' | 'line' | 'message' | 'ruleId'>[]>;
  readonly output: Maybe<string>;
}

const TEMPLATE_PATH = path.join(process.cwd(), 'templates/acme-card.html.twig');
const FIXTURES_DIRECTORY = path.join(process.cwd(), 'tests/js/fixtures/twig');
const LONG_CLASSES = 'flex items-center justify-between gap-4 rounded-lg border p-4 text-sm font-medium shadow-sm transition-colors';

const PROJECT_FUNCTIONS = [
  {
    name: 'acme_attrs',
    match: [
      {
        type: 'objectValues',
        path: '^classes$',
      },
    ],
  },
] satisfies TwigFunction[];

const SCENARIOS = {
  'attrs() with a short ternary': {
    template: '<div {{ attrs({ id: \'acme-card\', class: [\'flex\', is_active ? \'acme-unknown\'] }) }}></div>\n',
  },
  'attrs() with a full ternary': {
    template: '<div {{ attrs({ class: is_active ? \'acme-on\' : \'acme-off\', title: \'Acme\' }) }}></div>\n',
  },
  'attrs() with unsorted classes': {
    template: '<div {{ attrs({ class: [\'p-4  flex\', is_active ? \'hidden\'] }) }}></div>\n',
  },
  'attributes.defaults() with a concatenation': {
    template: '<div {{ attributes.defaults({ class: \'p-\' ~ size ~ \' acme-card\' }) }}></div>\n',
  },
  'html_classes() with strings and hash keys': {
    template: '{{ html_classes(\'acme-one\', { \'acme-two\': is_active }, x ?: \'grid\') }}\n',
  },
  'html_cva() with named arguments': {
    template: '{% set button = html_cva(base: \'acme-base\', variants: { size: { sm: \'acme-small\' } }) %}\n',
  },
  'a project function under its own key': {
    template: '{{ acme_attrs({ classes: [\'acme-one\'], title: \'acme-two\' }) }}\n',
  },
  'a class string spanning lines': {
    template: '<div {{ attrs({ class: \'\n  flex acme-unknown\n\' }) }}></div>\n',
  },
  'a long class string on a line of its own': {
    template: `<div {{ attrs({\n  class: [\n    '${LONG_CLASSES} duration-150',\n    'hidden',\n  ],\n}) }}></div>\n`,
  },
  'a long class string sharing its line': {
    template: `<div {{ attrs({ class: '${LONG_CLASSES}' }) }}></div>\n`,
  },
  'no twig function': {
    template: '<div class="flex"></div>\n',
  },
} satisfies Record<string, Scenario>;

const HTML_SCENARIOS = {
  'an alt attrs() renders': {
    path: 'templates/acme-card.html.twig',
    template: '<img decoding="async" loading="lazy" {{ attrs({ alt: \'Acme\', src: \'acme.png\' }) }}>\n',
  },
  'an alt merged into the attributes': {
    path: 'templates/acme-card.html.twig',
    template: '<img decoding="async" loading="lazy" {{ attrs(attributes|merge({ alt: \'Acme\' })) }}>\n',
  },
  'an alt after a nested call': {
    path: 'templates/acme-card.html.twig',
    template: '<img decoding="async" loading="lazy" {{ attrs({ title: \'acme.logo\'|trans({}, \'acme\'), alt: \'Acme\' }) }}>\n',
  },
  'no alt at all': {
    path: 'templates/acme-card.html.twig',
    template: '<img decoding="async" loading="lazy" {{ attrs({ title: \'acme.logo\'|trans({ \'%alt%\': 1 }, \'acme\') }) }}>\n',
  },
  'a bundle template': {
    path: 'templates/bundles/AcmeUserBundle/page.html.twig',
    template: '<img src="acme.png">\n',
  },
  'a mail template': {
    path: 'templates/emails/acme-welcome.html.twig',
    template: await readFile(path.join(FIXTURES_DIRECTORY, 'acme-welcome.html.twig'), 'utf-8'),
  },
  'a long class attribute': {
    path: 'templates/acme-card.html.twig',
    template: `<div class="${LONG_CLASSES} duration-150 ease-in-out"></div>\n`,
  },
} satisfies Record<string, PathScenario>;

const HTML_SCENARIO_RULES = new Set([
  'html/lowercase',
  'html/no-extra-spacing-tags',
  'html/require-attrs',
  'html/require-closing-tags',
  'html/require-img-alt',
  'style/max-len',
  'tailwind/no-unknown-classes',
  'unicorn/prefer-https',
]);

const createLinter = async (isFixing: boolean): Promise<ESLint> => new ESLint({
  fix: isFixing,
  overrideConfigFile: true,
  overrideConfig: await getConfig({
    tailwind: {
      entryPoint: './conf/tailwind.css',
      twigFunctions: PROJECT_FUNCTIONS,
    },
  }).toConfigs(),
});

test('rejects a twig function path that backtracks super-linearly', () => {
  expect(() => getTwigFunctions([
    {
      name: 'acme_attrs',
      match: [
        {
          type: 'objectValues',
          path: '^(a+)+$',
        },
      ],
    },
  ])).toThrow('The configured pattern "^(a+)+$" can backtrack super-linearly.');
});

test('rejects a twig function name that is no identifier', () => {
  expect(() => getTwigFunctions([
    {
      name: 'acme-attrs',
      match: [
        {
          type: 'strings',
        },
      ],
    },
  ])).toThrow('Invalid Twig function name "acme-attrs".');
});

test('twig function classes', async () => {
  vi.stubEnv('CI', '');

  onTestFinished(() => {
    vi.unstubAllEnvs();
  });

  const [linter, fixingLinter] = await Promise.all([
    createLinter(false),
    createLinter(true),
  ]);

  const processor = createTwigProcessor(getTwigFunctions(PROJECT_FUNCTIONS));

  const lintScenario = async (name: string, scenario: Scenario): Promise<[string, ScenarioResult]> => {
    const [, block] = processor.preprocess?.(scenario.template, TEMPLATE_PATH) ?? [];

    const [[result], [fixedResult]] = await Promise.all([
      linter.lintText(scenario.template, {
        filePath: TEMPLATE_PATH,
      }),
      fixingLinter.lintText(scenario.template, {
        filePath: TEMPLATE_PATH,
      }),
    ]);

    return [
      name,
      {
        block: typeof block === 'object'
          ? block.text
          : undefined,
        messages: result?.messages
          .filter((message) => message.ruleId?.startsWith('tailwind/') === true)
          .map((message) => ({
            line: message.line,
            column: message.column,
            ruleId: message.ruleId,
            message: message.message,
          })),
        output: fixedResult?.output,
      },
    ];
  };

  const results = await Promise.all(objectEntries(SCENARIOS).map(async ([name, scenario]) => lintScenario(
    name,
    scenario,
  )));

  expect(objectFromEntries(results)).toMatchSnapshot();
});

test('html rules read what twig renders', async () => {
  vi.stubEnv('CI', '');

  onTestFinished(() => {
    vi.unstubAllEnvs();
  });

  const linter = await createLinter(false);

  type HtmlScenarioResult = [string, Maybe<string[]>];

  const lintHtmlScenario = async (name: string, scenario: PathScenario): Promise<HtmlScenarioResult> => {
    const [result] = await linter.lintText(scenario.template, {
      filePath: path.join(process.cwd(), scenario.path),
    });

    return [
      name,
      result?.messages
        .map((message) => <const>[message.ruleId ?? '', message])
        .filter(([ruleId]) => ruleId === '' || HTML_SCENARIO_RULES.has(ruleId))
        .map(([ruleId, message]) => (ruleId === ''
          ? message.message
          : `${String(message.line)}:${String(message.column)} ${ruleId}`)),
    ];
  };

  const results = await Promise.all(objectEntries(HTML_SCENARIOS).map(async ([name, scenario]) => lintHtmlScenario(
    name,
    scenario,
  )));

  expect(objectFromEntries(results)).toMatchSnapshot();
});
