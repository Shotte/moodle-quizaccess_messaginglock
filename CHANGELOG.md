# Changelog

All notable changes to this plugin are documented in this file. Versions follow
[Semantic Versioning](https://semver.org/). The Moodle version number (`$plugin->version`) is
given in brackets.

## [Unreleased]

### Documentation

- Clarified the readable refusal added in 1.0.4: in most conversations Moodle itself disables the
  message field for a locked student ("Cannot send messages"); the readable message appears where
  a send request still reaches the server. Display in the Moodle app has not been verified. The
  1.0.4 entry below is kept as published.

## [1.0.4] (2026113000)

### Added

- Locked students get a readable, translatable message when they try to send a Moodle message
  ("Messaging is temporarily restricted. …") instead of a technical error. This applies to the
  message drawer and to the Moodle app.
- Locked students see a short notice once per lock and session, and on the messaging page, that
  they cannot send Moodle messages until the lock ends. It is not shown while they answer the quiz.

### Changed

- No change to the lock itself, the lock periods, settings or database. Teachers, administrators
  and students who are not locked see no difference.
- Two new language strings (`locknotice`, `sendlocked`); translations follow through AMOS.

## [1.0.3] - 2026-11-22 (2026112200)

First version published in the
[Moodle Marketplace](https://marketplace.moodle.com/plugins/quizaccess_messaginglock), after passing
its review.

### Fixed

- The installation package now contains the GPL-3.0 licence file (`LICENSE`) in the plugin root,
  as required for the Moodle Plugins directory.
- No other change: lock logic, settings, database, roles, user interface and strings are
  identical to 1.0.2.

## [1.0.2] - 2026-11-10 (2026111000)

### Changed

- Only English strings ship with the plugin, as required for the Moodle Marketplace.
  Translations are provided through the Moodle language packs (AMOS). The German, Spanish,
  French, Portuguese, Italian and Dutch strings of 1.0.1 are kept in the repository
  (`tests/fixtures/lang`) for the AMOS submission.
- Product name "Quiz Messaging Lock".
- No change to the lock logic, settings or database. See the upgrade notes in
  `docs/installation.md` if your site uses one of the removed languages.

## [1.0.1] - 2026-11-07 (2026110702)

### Added

- Spanish (`es`), French (`fr`), Portuguese (`pt`), Italian (`it`) and Dutch (`nl`) translations.
- English project documentation, contribution guidelines and security policy.

### Changed

- No change to the lock logic, settings or database. Upgrading from 1.0.0 changes no data.

## [1.0.0] - 2026-11-07 (2026110701)

First stable release.

### Features

- Quiz setting "Lock Moodle messaging during the exam" (Yes/No). New quizzes default to "Yes".
- Server-side lock of `moodle/site:sendmessage` from the start of an attempt until the exam time
  has ended for everyone who started, including time limit overrides, extensions and grace period.
- Scheduled task (every minute) that lifts expired locks and repairs the lock role if it was
  changed.
- Admin setting for the lock period of quizzes without a time limit (default 4 hours).
- The setting is kept on duplicate, backup and restore, course import and course copy. Locks are
  never copied.
- English and German language strings.
- Privacy API (`null_provider`): the plugin stores quiz settings only.

### Compatibility

- Moodle 5.0 to 5.3, PHP 8.3 and 8.4, PostgreSQL, MySQL and MariaDB.

### Upgrading

- Upgrading from the pre-release versions 0.1.0 to 0.3.0 changes no data and no database tables.
- Backups made with versions before 0.3.0 do not contain the setting. Quizzes restored from such
  backups have the lock disabled.
