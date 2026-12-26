---
alwaysApply: true
scene: git_message
---

# Git Conventions Guidelines 🔄

## Never Auto-Commit

This project requires human review before committing. **Do NOT run `git commit` automatically**, even after large batch changes or when the task appears complete. Always present the diff summary and wait for explicit user approval to commit.

Only commit when the user explicitly says "commit" or similar unambiguous approval. Do not interpret task completion, test passing, or the user's silence as commit consent.

## Commit Message Format

All commit messages MUST follow the [Conventional Commits](mdc:https:/www.conventionalcommits.org) specification:

```
<type>[optional scope][!]: <description>
```

Use a title line only by default. Add a body only when essential information cannot be conveyed in the title.

### Types

- `build`: Changes that affect the build system, build configuration, or external dependencies
- `chore`: Maintenance tasks that do not modify application functionality or the build system
- `ci`: Changes to CI configuration files and scripts
- `docs`: Documentation only changes
- `feat`: A new feature
- `fix`: A bug fix
- `perf`: A code change that improves performance
- `refactor`: A code change that neither fixes a bug nor adds a feature
- `style`: Changes that do not affect the meaning of the code (formatting, etc.)
- `test`: Adding missing tests or correcting existing tests
- `revert`: Reverts a previous commit

### Scope

The scope MUST be enclosed in parentheses and specify the name of the affected root directory or a subdirectory under "modules" (as perceived by the person reading the changelog). Scope names are written in lowercase, exactly as listed below. If the change affects multiple modules or is global, the scope should be omitted.

- `application`
- `auth`
- `cache`
- `codebench`
- `database`
- `image`
- `minion`
- `orm`
- `unittest`
- `userguide`
- `public`
- `system`

### Description

- Use the imperative, present tense: "change" not "changed" nor "changes"
- Don't capitalize the first word of the description
- Keep proper nouns and brands capitalized correctly (e.g., Google, DocBlock, Windows)
- Use the correct letter case for acronyms (e.g., URL, ORM, OAuth2, PHPDoc)
- No dot (.) at the end
- Write in English

### Breaking Changes

Changes that break backward compatibility MUST be marked with `!` after the type/scope.

A change is considered breaking if it can cause existing applications, integrations, or extensions to behave incompatibly or require modifications to continue working as expected.

Common examples include:

- **Public API changes**: Renaming or removing public classes, interfaces, traits, methods, properties, or constants; changing method signatures or behavior in ways that break existing usage
- **Protected members**: Renaming or removing protected members, or changing their signatures, when they are part of a class's intended extension interface
- **Configuration changes**: Renaming or removing configuration options, or changing their expected structure or behavior in incompatible ways
- **Other compatibility changes**: Changing existing behavior, defaults, or requirements in ways that break existing applications

Changes to private members and internal implementation details are NOT breaking changes unless they introduce incompatible changes to externally observable behavior.

The `!` marker applies to any commit type (`feat`, `fix`, `refactor`, `docs`, etc.) when compatibility is broken: `refactor(application)!: rename parse_attrs to parseAttrs`.
Do not use a `BREAKING CHANGE:` footer as the marker; a footer may be added only when the impact needs extra explanation.

## Examples

- `feat(auth): add Google OAuth2 login provider`
- `fix(database): resolve memory leak in user ORM query`
- `docs(userguide): update Windows installation instructions`
- `style(system): format routing middleware to comply with coding standards`
- `test(unittest): add missing test cases for captcha verification`
- `chore: update dependencies and bump package version`
- `refactor(application)!: rename parse_attrs to parseAttrs`
- `refactor(application): rename local $xmlrpc variable to $xmlRpc`
- `docs(system): update DocBlock @package annotations for ORM classes`
- `build: update Composer autoload configuration`
- `perf(database): optimize query result hydration`
- `ci: add PHP 7.4 to the test matrix`
- `revert: revert "feat(auth): add Google OAuth2 login provider"`

A footer may be added when the impact needs extra explanation — the `!` in the title remains the marker:

```
refactor(application)!: rename parse_attrs to parseAttrs

BREAKING CHANGE: third-party extensions calling parse_attrs() will fatal and must switch to parseAttrs()
```
