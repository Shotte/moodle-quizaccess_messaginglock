# Configuration and use

## Quiz setting

In the quiz settings form, section *Extra restrictions on attempts*, teachers find:

> **Lock Moodle messaging during the exam** (Yes/No)

- New quizzes default to "Yes".
- Existing quizzes keep their stored value. Quizzes that existed before the plugin was installed
  have the setting "No".
- Quizzes created without the settings form (for example through web services) get "No".

While the setting is enabled, students see a short notice on the quiz page that they cannot
send Moodle messages from the start of their attempt.

## How long the lock lasts

- The lock starts for each student when they start their attempt.
- Exam time of an attempt: start of the attempt plus the effective time limit, including user
  and group overrides and the grace period.
- Everyone who started stays locked until the latest exam time of the quiz has ended. An early
  submission does not end the lock.
- The exam time also includes Moodle's short submission tolerance (quiz setting
  `graceperiodmin`, 60 seconds by default), because Moodle still accepts answers that long.
- After that, the scheduled task lifts all locks of the quiz within about one minute. With a
  1-minute time limit, for example, a student who starts at 10:00 can send again from about 10:03.
  This is the same whether the student submits early or the attempt is submitted automatically.
- After the lock has ended, students reload the page; messages that were refused during the lock
  are not sent later.
- If the teacher disables the setting or deletes the quiz, the locks are lifted immediately.
- Changes to the time limit, overrides or close date made during the exam are read live and move
  the end of the lock period at once. The lock is lifted at the first run of the scheduled task
  after the new end.

## Admin setting: lock period without time limit

*Site administration > Plugins > Activity modules > Quiz > Messaging lock quiz access rule*

| Setting | Default | Meaning |
| --- | --- | --- |
| Lock period without time limit (`quizaccess_messaginglock/fallbackduration`) | 4 hours | Lock period of an attempt in a quiz without a time limit, counted from the start of the attempt. An earlier close date shortens it. While the attempt is still open, the lock remains until the close date. |

The messaging lock works best for quizzes with a time limit. See
[known limitations](known-limitations.md).

## What is locked

- Sending Moodle messages in all conversations, including group conversations, in the browser,
  in the Moodle app and through web services.
- Receiving messages remains possible.
- Other Moodle features are not changed.

## Scheduled task

*Release quiz messaging locks* (`\quizaccess_messaginglock\task\release_locks`) runs every
minute. Keep the default schedule. If a single quiz fails, its locks stay in place and are
retried in the next run; other quizzes are not affected.

## Languages

Since 1.0.2 the plugin ships English strings only, as required for the Moodle Marketplace.
Translations are provided through the Moodle language packs ([AMOS](https://lang.moodle.org/)).
Moodle selects the language from the user's and site's language settings. There is no
plugin-specific language setting, and the stored quiz settings do not depend on the language.

Until a language pack contains a translation of this plugin, users of that language see the
English strings. Releases up to 1.0.1 shipped German, Spanish, French, Portuguese, Italian and
Dutch; see [Installation and upgrade](installation.md#upgrade-from-101) for how to keep them.

Known limitation: the name of the lock role is not translated by Moodle and is shown in the
site language that was active at installation.
