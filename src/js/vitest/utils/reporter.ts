/**
 * @internal @brnshkr/config/vitest
 */

import { experimental_getRunnerTask } from 'vitest/node';

import type {
  Reporter,
  TestCase,
  TestModule,
  TestRunEndReason,
  TestSpecification,
  Vitest,
} from 'vitest/node';

import type { Maybe } from '#shared/types/core.ts';

interface RunFilter {
  isFiltered: boolean;
  excludedTags: readonly string[];
}

const isFilteringSpecification = (specification: TestSpecification): boolean => [
  specification.testNamePattern,
  specification.project.config.testNamePattern,
].some((pattern) => pattern !== undefined) || [
  specification.testLines,
  specification.testIds,
  specification.testNames,
  specification.testTagsFilter,
].some((selection) => (selection?.length ?? 0) > 0);

const getExcludedTags = (tagsFilter: readonly string[]): Maybe<string[]> => {
  const excludedTags = tagsFilter.map((expression) => {
    const tag = /^\s*!\s*(?<tag>\S+)\s*$/v.exec(expression)?.groups?.['tag'];

    return [
      '!',
      '&',
      '(',
      ')',
      '*',
      '|',
    ].some((operator) => tag?.includes(operator) ?? true)
      ? undefined
      : tag;
  });

  return excludedTags.every((tag): tag is string => tag !== undefined)
    ? excludedTags
    : undefined;
};

const getRunFilter = (vitest: Maybe<Vitest>, specifications: readonly TestSpecification[]): RunFilter => {
  const excludedTags = getExcludedTags(vitest?.config.tagsFilter ?? []);

  return {
    isFiltered: excludedTags === undefined
      || vitest?.getGlobalTestNamePattern() !== undefined
      || specifications.some((specification) => isFilteringSpecification(specification)),
    excludedTags: excludedTags ?? [],
  };
};

const hasOnlyTests = (testModule: TestModule): boolean => {
  const task = experimental_getRunnerTask(testModule);

  return 'containsOnly' in task && task.containsOnly === true;
};

const isSkippedInCode = (testCase: TestCase, runFilter: RunFilter): boolean => {
  if (testCase.result().state !== 'skipped') {
    return false;
  }

  if (testCase.options.mode !== 'skip') {
    return true;
  }

  return !runFilter.isFiltered && testCase.tags.every((tag) => !runFilter.excludedTags.includes(tag));
};

const getSkippedTestMessages = (testModule: TestModule, runFilter: RunFilter): string[] => [
  ...testModule.children.allTests(),
]
  .filter((testCase) => isSkippedInCode(testCase, runFilter))
  .map((testCase) => {
    const state = testCase.options.mode === 'todo'
      ? 'is marked todo'
      : 'is skipped';

    return `Test "${testModule.relativeModuleId} > ${testCase.fullName}" ${state}.`;
  });

export const createSkippedTestsReporter = (): Reporter => {
  let vitest: Maybe<Vitest>;

  let runFilter: RunFilter = {
    isFiltered: false,
    excludedTags: [],
  };

  return {
    onInit: (instance: Vitest): void => {
      vitest = instance;
    },
    onTestRunStart: (specifications: readonly TestSpecification[]): void => {
      runFilter = getRunFilter(vitest, specifications);
    },
    onTestRunEnd: (testModules: readonly TestModule[], _unhandledErrors: unknown, reason: TestRunEndReason): void => {
      if (reason !== 'passed') {
        return;
      }

      const messages = testModules.flatMap(
        (testModule) => getSkippedTestMessages(testModule, {
          ...runFilter,
          isFiltered: runFilter.isFiltered || hasOnlyTests(testModule),
        }),
      );

      for (const message of messages) {
        (vitest?.logger ?? console).error(message);
      }

      if (messages.length > 0) {
        process.exitCode = 1;
      }
    },
  };
};
