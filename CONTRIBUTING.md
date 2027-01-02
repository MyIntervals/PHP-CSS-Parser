# Contributing to this project

Anyone who wants to contribute bug fixes, new features, refactorings, or cleanup
is welcome to do so.

When contributing, please keep the following guidelines in mind:

## Contributor Code of Conduct

Please note that this project is released with a
[Contributor Code of Conduct](CODE_OF_CONDUCT.md). By participating in this
project, you agree to abide by its terms.

## AI assistance

We do not accept pull requests or issues that are fully automated by AI. All
communication on GitHub should be done by humans only.

## General workflow

Follow this workflow when contributing changes to this project:

1. [Fork the Git repository](https://docs.github.com/en/get-started/exploring-projects-on-github/contributing-to-a-project).
1. Clone your fork locally and
   [install the development dependencies](#install-the-development-dependencies).
1. Create a local branch for your changes.
1. [Add unit tests for your changes](#unit-test-your-changes).
   These tests should fail without your changes.
1. Add your changes. The unit tests you added should now pass, and no existing
   tests should fail. Check that your changes follow the same
   [coding style](#coding-style) as the rest of the project.
1. If your changes are user-facing, add a changelog entry at the top.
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
- `bin/`: script used to generate examples in the README
- `Build/`: configuration files for the development tools
- `docs/`: documentation
- `src/`: production source code
- `tests/`: PHPUnit tests

## About code reviews

After you submit a pull request, the maintainers will review your changes. Their
feedback may include several suggestions for improvement. Because this project
receives contributions from developers around the world, we aim to keep the
code as consistent, readable, and maintainable as possible.

Please do not feel frustrated by this. Instead, view it both as feedback on your
pull request and as an opportunity to learn more about improving code quality.

If you would like to know whether an idea fits this project's general strategy
or get feedback on the best architecture for it, we suggest opening a discussion
before investing a lot of time in writing code.

## Install the development dependencies

To install the most important development dependencies, please run the following
command:

```bash
composer install
```

We also have some optional development dependencies that require newer PHP
versions than the lowest version supported by this project. Therefore, they are
not installed by default.

To install these, you will need to have [PHIVE](https://phar.io/) installed.
You can then run the following command:

```bash
phive install
```

## Unit-test your changes

Please cover all changes with unit tests and make sure that your code does not
break any existing tests. We will merge only pull requests that provide full
test coverage for bug fixes and new features.

To run the existing PHPUnit tests, run this command:

```bash
composer check:tests:unit
```

## Coding Style

Please use the same coding style
([PER 3.1](https://www.php-fig.org/per/coding-style/)) as the rest of the code.
Indentation is four spaces.

We will only merge pull requests that follow the project's coding style.

Please check your code with the provided static code analysis tools:

```bash
composer check:static
```

Please make your code clean, readable, and easy to understand.

If you add new methods or fields, please add proper PHPDoc for the new
methods/fields. Please use grammatically correct, complete sentences in the
code documentation.

You can autoformat your code using the following command:

```bash
composer fix
```

## Git commits

Commit messages should have a summary of 50 characters or fewer, optionally
followed by a blank line and a more in-depth description with no more than 79
characters per line.

Please use grammatically correct, complete sentences in the commit messages.

Also, prefix the commit message's subject line with one of `[FEATURE]`,
`[TASK]`, `[BUGFIX]`, `[DOCS]`, or `[CLEANUP]`. This makes it easier to see what
a commit is about.

For a deep dive into writing helpful commit messages, we recommend this
[blog article on commit messages](https://cbea.ms/git-commit/).

## Creating pull requests (PRs)

When you create a pull request, please
[make your PR editable](https://github.com/blog/2247-improving-collaboration-with-forks).

Please do not have more than two or three open PRs at once. Wait for them to be
reviewed and merged before opening more.

Please do not submit a PR that "builds on top of" another unmerged PR. Wait for
the original PR to be reviewed and merged before submitting a follow-up.

Once a PR has been categorized and assigned to you, do not make further changes
until it has been reviewed. Then, make only the changes requested in the review;
you can make additional changes in a follow-up PR.

## Updating PRs and PR branches

When you update your PR to address review comments, add new commits instead of
amending existing ones. This makes it easier for reviewers to see what you've
changed. The maintainers will squash your commits into a single commit when
merging.
