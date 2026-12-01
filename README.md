# Quiz Messaging Lock

<img src="assets/marketplace/quiz-messaging-lock-icon.png" alt="Quiz Messaging Lock icon" width="128" height="128">

`quizaccess_messaginglock` is a quiz access rule for Moodle 5.0 to 5.3. It adds one setting to
the quiz settings form:

> **Lock Moodle messaging during the exam**

When the setting is enabled, students cannot send Moodle messages from the moment they start
their quiz attempt. The lock is enforced on the server, so it also applies in a second browser
tab, in the Moodle app and through web services. It stays in place after an early submission
and is lifted automatically once the exam time has ended for everyone who started.

Only sending is locked: students can still read and receive Moodle messages during the exam.

Current release: **1.0.4 (stable)**.

Status: **published** in the
[Moodle Marketplace](https://marketplace.moodle.com/plugins/quizaccess_messaginglock) since
version 1.0.3, which passed the Moodle Marketplace review.

## Features

- One Yes/No setting per quiz. New quizzes default to "Yes"; existing quizzes keep their value.
- Server-side enforcement through Moodle's own capability system
  (`moodle/site:sendmessage`). Hiding the messaging UI is not used as a security measure.
- The lock period follows the quiz timing, including user and group overrides, extensions and
  the grace period. These values are read live: a change made during the exam moves the end of
  the lock period at once, and the lock is lifted at the first run of the scheduled task after
  the new end.
- Locks are lifted automatically by a scheduled task that runs every minute.
- Fail-closed: if a lock cannot be set, the student cannot start the attempt.
- Readable refusal (since 1.0.4): in most conversations Moodle itself disables the message field
  for a locked student ("Cannot send messages"). Where a send request still reaches the server,
  for example in the personal space or in a message drawer loaded before the lock began, the
  student sees "Messaging is temporarily restricted. …" instead of a technical error. Web service
  clients such as the Moodle app receive the same message as the error text.
- Notice (since 1.0.4): a locked student sees a standard Moodle notification once per lock and
  session, and every time on the messaging page. It is not shown while they answer the quiz.
- Both are information only and apply only to students locked by this plugin. Teachers,
  administrators and students who are not locked see no difference.
- The setting is kept when a quiz is duplicated, backed up and restored, or imported.
  Locks themselves are never copied.
- English strings ship with the plugin; translations are provided through Moodle language packs
  ([AMOS](https://lang.moodle.org/)). The language follows the Moodle language settings.
- Privacy API implemented. The plugin stores quiz settings only.

## Requirements

| Component | Supported versions |
| --- | --- |
| Moodle | 5.0, 5.1, 5.2, 5.3 |
| PHP | 8.3, 8.4 |
| Database | PostgreSQL, MySQL, MariaDB |
| Cron | must run at least once per minute |

See [docs/compatibility.md](docs/compatibility.md) for the tested combinations.

## Installation

Install the plugin from the
[Moodle Marketplace](https://marketplace.moodle.com/plugins/quizaccess_messaginglock), or install the
release ZIP through *Site administration > Plugins > Install plugins*. The plugin
is installed into `mod/quiz/accessrule/messaginglock`.

See [docs/installation.md](docs/installation.md) for details, manual installation and upgrades.

## Documentation

- [Installation and upgrade](docs/installation.md)
- [Configuration and use](docs/configuration.md)
- [Compatibility](docs/compatibility.md)
- [Known limitations](docs/known-limitations.md)
- [How it works](docs/architecture.md)
- [Changelog](CHANGELOG.md)

## Support and contributing

- Bug reports and feature requests: GitHub issues.
- Security issues: please do not open a public issue. See [SECURITY.md](SECURITY.md).
- Contributions: see [CONTRIBUTING.md](CONTRIBUTING.md).

## License

Copyright 2026 Shotte.

This program is free software: you can redistribute it and/or modify it under the terms of the
GNU General Public License as published by the Free Software Foundation, either version 3 of the
License, or (at your option) any later version. See [LICENSE](LICENSE).
