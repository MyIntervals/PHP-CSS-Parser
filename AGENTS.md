# Agent instructions

Instructions for coding agents working in this repository.
Read [CONTRIBUTING.md](CONTRIBUTING.md) first: its rules apply to you in full.
This file adds what an agent needs on top of it.

## Communication on GitHub

Communication on GitHub is for humans only. Do not open pull requests or
issues on behalf of the user. Do not comment on GitHub issues or pull requests.
Do not write or offer to write pull request or issue descriptions; the user must
fill out the template manually.

## PHP language level, libraries used, and coding standards

All changes must be compatible with the PHP versions specified in
[composer.json](composer.json). Do not use PHP features introduced in later
versions or features deprecated in later versions.

All code must be compatible with the PHPUnit versions specified in
[composer.json](composer.json). Do not use PHPUnit features introduced in later
versions or features deprecated in later versions.

Tests use `thecodingmachine/safe`. If it provides a replacement for a native
function used in a test, use the replacement instead.

This project follows the
[PER 3.1 coding standard](https://www.php-fig.org/per/coding-style/),
except where it conflicts with the PHP versions supported by this project.

## Commands

- `composer install`: install Composer dependencies
- `phive install`: install additional development dependencies
- `composer check:static`: run static code analysis
- `composer check:php:stan`: run PHPStan
- `composer check:tests:unit`: run the PHPUnit tests
- `composer phpstan:baseline`: regenerate the PHPStan baseline file

## Working mode

- Before making any changes, run the static code analysis and PHPUnit tests and
  make sure they pass.
- When a bug is reported or reproduced, do not start by fixing it. First write a
  test that reproduces it, then fix and prove it with that test passing. The
  exceptions are purely mechanical fixes with no testable behavior, such as
  typos in labels, comments, or documentation, and performance improvements.
- Only add code comments when they add meaning; otherwise leave them out.
- When improving type information, first remove the corresponding lines from
  the PHPStan baseline file, if any, and run PHPStan to confirm that it reports
  a warning. Then fix the type information, rerun PHPStan to make sure the
  warning is gone, and regenerate the PHPStan baseline file.
