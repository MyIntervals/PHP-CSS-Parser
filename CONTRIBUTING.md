# Contributing to this project

Those that wish to contribute bug fixes, new features, refactorings and
clean-up to this project are more than welcome.

When you contribute, please take the following things into account:

## Contributor Code of Conduct

Please note that this project is released with a
[Contributor Code of Conduct](CODE_OF_CONDUCT.md). By participating in this
project, you agree to abide by its terms.

## AI assistance

We do not accept pull requests or issues that are fully automated by AI. All
communication on GitHub should be done by humans only.

## General workflow

This is the workflow for contributing changes to this project::

1. [Fork the Git repository](https://docs.github.com/en/get-started/exploring-projects-on-github/contributing-to-a-project).
1. Clone your forked repository locally and
   [install the development dependencies](#install-the-development-dependencies).
1. Create a local branch for your changes.
1. [Add unit tests for your changes](#unit-test-your-changes).
   These tests should fail without your changes.
1. Add your changes. Your added unit tests now should pass, and no other tests
   should be broken. Check that your changes follow the same
   [coding style](#coding-style) as the rest of the project.
1. If the changes are user-facing: add a changelog entry, newest on top.
1. [Commit](#git-commits) and push your changes.
1. [Create a pull request](https://docs.github.com/en/pull-requests/reference/pull-requests)
   for your changes.
1. Check that the CI build is green. (If it is not, fix the problems listed.)
   Please note that for first-time contributors, you will need to wait for a
   maintainer to allow your CI build to run.
1. Wait for a review by the maintainers.
1. Polish your changes as needed in additional commits until they are ready to
   be merged.

## Licensing

This project is licensed under the [MIT License](LICENSE). When you contribute
code to this project, you agree to license your contribution under the same
terms, and you are responsible for ensuring that your contribution does not
violate any third-party licenses.

## Repository layout

- `.github/`: CI workflows and GitHub configuration files
- `.phive/`: PHIVE configuration file and PHARS for some non-Composer
  development tools
- `bin/`: script used for generating examples in the README
- `Build/`: configuration files for the development tools
- `docs/`: documentation
- `src/`: production source code
- `tests/`: PHPUnit tests

## About code reviews

After you have submitted a pull request, the maintainers will review your
changes. This will probably result in quite a few comments on ways to improve
your pull request. This project receives contributions from developers around
the world, so we need the code to be the most consistent, readable, and
maintainable that it can be.

Please do not feel frustrated by this - instead please view this both as our
contribution to your pull request as well as a way to learn more about
improving code quality.

If you would like to know whether an idea would fit in the general strategy of
this project or would like to get feedback on the best architecture for your
ideas, we propose you open a ticket first and discuss your ideas there
first before investing a lot of time in writing code.

## Install the development dependencies

To install the most important development dependencies, please run the following
command:

```bash
composer install
```

We also have some optional development dependencies that require higher PHP
versions than the lowest PHP version this project supports. Hence they are not
installed by default.

To install these, you will need to have [PHIVE](https://phar.io/) installed.
You can then run the following command:

```bash
phive install
```

## Unit-test your changes

Please cover all changes with unit tests and make sure that your code does not
break any existing tests. We will only merge pull requests that include full
code coverage of the fixed bugs and the new features.

To run the existing PHPUnit tests, run this command:

```bash
composer check:tests:unit
```

### Location and types of PHPUnit tests

- `tests/Unit/`: Tests that test a single class.
- `tests/UnitDeprecated/`: Unit tests for classes or methods that have been
  marked as `@deprecated` go here.
- `tests/Functional/`: Functional tests are tests that test multiple classes in
  conjunction. If a test calls `render()`, it should be located in this
  directory (unless it tests the whole parse-and-render lifecycle).
- `tests/FunctionalDeprecated/`: Functional tests for classes or methods that
  have been marked as `@deprecated` go here.
- `tests/Integration/`: Tests that test the complete lifecycle of parsing and
  then re-rendering CSS. Tests for individual classes or methods should go
  into the unit or functional tests instead.
- `tests/Legacy/`: Old tests that we plan to migrate. Never add new tests here.

### Naming PHPUnit tests

- Test method names must be proper lowerCamelCase.
- A test method name should be a valid English sentence with a statement of the
  behavior that is being tested.
- Test method names should be descriptive. Long test method names are okay as
  long as they do not exceed the maximum line length configured in the
  `.editorconfig`.
- If a test is about a specific method, the test method name should start with
  the name of the tested method and use it as the subject of the sentence.
- Test method names must not start with `test` or `testThat`. Instead, use the
  `@test` annotation.
- Test method names that contain `correctly` or `expected` indicate that the
  test method name is not specific enough. Replace these with more specific
  names.
- Data provider names should start with `provide` and then semantically describe
  what the data provider returns.
- Instances of the tested class should be named `$subject` (as a class property
  or local variable).
- The result of the tested method should be named `$result`.

### Layout and structure of PHPUnit tests

- Data providers should be located directly above the first test that uses them.
- The `@dataProvider` annotation should be placed _below_ the `@param`
  annotations (if there are any).
- In a test method, place a blank line between those sections in the test to
  make the test structure more obvious:
    - setup (optional): prepare objects and data needed for the test
    - expectation (optional): for testing that exceptions get thrown
    - execution: run the code to test
    - verification (optional if there is an "expectation" section): check the
      result
- Tests should be very fine-grained and test as small pieces of behavior as
  possible.
- Tests should only contain assertions that are either relevant to the statement
  the test is making, or that are required to ensure certain types.
- If a test method name contains `or`, this is a strong indicator that the test
  is testing too much and that it should be split up into multiple tests.
- If a test method name contains `only`, split the test up into tests that test
  what is _included_ and another that tests what is _excluded_.
- Tests must not depend on the order in which they are run.
- Tests must not contain parameters that switch between different behaviors. Use
  multiple tests instead.
- Never access `private` or `protected` methods or properties of the tested
  classes.
- Use the getters or (if the getters do not suffice) `getArrayRepresentation()`
  to test the state of an object in the tests.
- Only call `render()` to test the rendering. Do not use `render()` to test the
  state of an object.

## Coding Style

Please use the same coding style
([PER 3.1](https://www.php-fig.org/per/coding-style/)) as the rest of the code.
Indentation is four spaces.

We will only merge pull requests that follow the project's coding style.

Please check your code with the provided static code analysis tools:

```bash
composer check:static
```

Please make your code clean, well-readable and easy to understand.

If you add new methods or fields, please add proper PHPDoc for the new
methods/fields. Please use grammatically correct, complete sentences in the
code documentation.

You can autoformat your code using the following command:

```bash
composer fix
```

## Git commits

Commit message should have a <= 50-character summary, optionally followed by a
blank line and a more in depth description of 79 characters per line.

Please use grammatically correct, complete sentences in the commit messages.

Also, please prefix the subject line of the commit message with either
`[FEATURE]`, `[TASK]`, `[BUGFIX]`, `[DOCS]` OR `[CLEANUP]`. This makes it faster
to see what a commit is about.

For a deep-dive into writing helpful commit messages, we recommend this
[blog article on commit messages](https://cbea.ms/git-commit/).

## Creating pull requests (PRs)

When you create a pull request, please
[make your PR editable](https://github.com/blog/2247-improving-collaboration-with-forks).

Please do not have more than two or three open PRs at once, until those have
been reviewed and merged.

Please do not submit a PR that 'builds on top' of another unmerged PR; please
wait for the original PR to be reviewed and merged, then submit the follow-up.

Once a PR has been categorized and assigned to you, please do not make further
changes and additions until it has been reviewed, and then only make changes
requested in review; further changes and additions can be made in a follow-up
PR.

## Updating PRs and PR branches

When you update your PR to address review comments, please do so in additional
commits instead of amending. This will make it easier for reviewers to see what
changes you've made. The maintainers will squash your commits into a single
commit when merging.
