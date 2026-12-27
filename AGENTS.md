# Agent instructions

Instructions for coding agents working in this repository.
Read [CONTRIBUTING.md](CONTRIBUTING.md) first: its rules apply to you in full.
This file adds what an agent needs on top of it.

## Communication on GitHub

Communication on GitHub is for humans only. Do not open pull requests or
issues on behalf of the user. Do not comment on GitHub issues or pull requests.
Do not write nor offer to write pull request descriptions or issue
descriptions - the user must fill the template manually.

## PHP language level, libraries used, and coding standards

Any changes to this project must work with the PHP language levels defined in
the [composer.json](composer.json) file. This means that PHP features introduced
in later versions are not allowed, and that language features deprecated in
later versions are not allowed either.

All code must be compatible with the PHPUnit versions defined in the
[composer.json](composer.json) file. This means that PHPUnit features introduced
in later versions are not allowed, and that PHPUnit features deprecated in
later versions are not allowed either.

The test code uses the `thecodingmachine/safe` library. When a function is used
and the `thecodingmachine/safe` library provides a replacement for that
function, the replacement must be used instead of the native function.

This project uses the ([PER 3.1](https://www.php-fig.org/per/coding-style/))
coding standard. However, application of the coding standard is limited to what
is compatible with the PHP versions supported by this project.

## Repository layout

- `.github/`: CI workflows and GitHub configuration files
- `.phive/`: PHIVE configuration file and PHARS for some non-Composer
  development tools
- `bin/`: script used for generating examples in the README
- `Build/`: configuration files for the development tools
- `docs/`: documentation
- `src/`: production source code
- `tests/`: PHPUnit tests

## Commands

- `composer install`: install Composer dependencies
- `phive install`: install additional development dependencies
- `composer check:static`: run the static code analysis
- `composer check:php:stan`: run PHPStan
- `composer check:tests:unit`: run the PHPUnit tests
- `composer phpstan:baseline`: regenerate the PHPStan baseline file

## Working mode

- Before changing anything, run the static code analysis and the PHPUnit tests
  and make sure they pass.
- When a bug is reported or reproduced, do not start by fixing it. First write a
  test that reproduces it, then fix and prove it with that test passing. The
  only exception is a purely mechanical fix with no testable behavior, such as
  a typo in a label, comment or documentation, and also performance
  improvements.
- Only add code comments when they add meaning; otherwise leave them out.
- When you want to improve the type information, first remove the corresponding
  lines from the PHPStan baseline file (if there are any) and run PHPStan to see
  that a warning is issued. Then fix the type information, re-run PHPStan to
  make sure that the warning is gone, and regenerate the PHPStan baseline file.
