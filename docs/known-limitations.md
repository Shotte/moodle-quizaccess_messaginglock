# Known limitations

These limitations follow from how Moodle quizzes work. They are documented on purpose and are
not planned to be changed by additional settings.

## Late starters

A quiz is "active" as long as at least one attempt is still within its exam time. When no exam
time is open any more, all students of that quiz are unlocked.

A student who starts only after that opens a new lock period that applies to them alone.
Students who finished earlier are not locked again and can send messages to the late starter,
even before the late starter begins.

No plugin can close this gap without locking students on suspicion for an open-ended period.
Locking everyone until the quiz close date would be possible, but would lock students for days
with long quiz windows.

Recommendation: run make-up exams as a separate quiz, or let all students start at the same time.

## Quizzes without a time limit

Without a time limit Moodle has no end time for an attempt. The plugin then uses:

- lock period = start of the attempt + admin setting *Lock period without time limit*
  (default 4 hours);
- an earlier quiz close date shortens this period;
- an attempt that is still open keeps the lock until the close date, if one is set.

The lock is therefore always finite. The setting is recommended for quizzes with a time limit.

## Long windows with continuously overlapping starts

If new attempts keep starting before the previous ones end, the lock lasts until the last
attempt ends. This follows directly from the rule that everyone stays locked while anyone is
still writing.

## Scope of the lock

- Only sending Moodle messages is locked. Receiving remains possible.
- Other communication channels (forum posts, chat or other activities, external services) are
  not covered.
- Site administrators cannot be locked. Moodle grants administrators every capability.

## Notice and message for locked students

- The notice is a standard Moodle notification, shown once per lock and session and on the full
  messaging page. It does not appear inside the message drawer itself, because the drawer has no
  documented extension point.
- A page that was already open when the lock began shows the notice only after it is reloaded.
- In Moodle 5.1–5.3 the message drawer checks the send permission when a conversation is opened.
  For a locked student it shows Moodle's own text ("Cannot send messages") and disables the input
  field; the plugin cannot change this text. Moodle 5.0 does the same in private conversations
  ("You are unable to message this user").
- The readable message appears only where a send request still reaches the server: in the personal
  space with yourself, in a drawer loaded before the lock began, and in group conversations on
  Moodle 5.0. In every case nothing is sent.
- Token web services such as the Moodle app receive the readable message as the error text. How
  the app displays it has not been verified. The app does not show the notice, which exists on web
  pages only.

## Timing

- Locks are lifted by a scheduled task. With cron running every minute, a lock ends one to two
  minutes after the exam time: 60 seconds of Moodle's submission tolerance (`graceperiodmin`)
  plus up to one minute until the next task run. If cron does not run, locks are not lifted.
- In a quiz without a time limit, an enabled close date can end the lock (see "Quizzes without a
  time limit"). If the time limit is switched on only after students have started, their lock
  follows the time limit from then on, because settings are read live.

## Backup and restore

- Backups made with versions before 0.3.0 do not contain the setting. Quizzes restored from such
  backups have the lock disabled. Check the setting after restoring old backups.
- Restoring a backup with user data while the original exam is still running: Moodle keeps the
  start time of restored attempts. If a student opens such an attempt in the restored quiz before
  the original exam time has ended, they are locked until that time.

## Language

- Since 1.0.2 only English ships with the plugin. Other languages show English until the Moodle
  language pack contains a translation of this plugin (AMOS).
- The name of the lock role is not translated by Moodle. It is stored in the site language that
  was active when the plugin was installed.
