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
