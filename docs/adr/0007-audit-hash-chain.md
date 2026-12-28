# ADR 0007: a hash chain over the audit log, keyed outside the database, locked as the last step

- Status: accepted
- Date: 2026-11-16

## Context

The audit log records who did what, when and through which channel ([architecture.md](../architecture.md#handler-and-domain)).
The app offers no way to change or remove an entry, but whoever can write to the database can: through an SQL
injection, a leaked database login, or a host's database tool. Without a check, such a change leaves no trace, and the
log is then worth no more than the database itself.

Erasing a member removes the member's name from the log, and the display name the member was added with. Old entries
are to be pruned after a retention period, by the scheduled cleanup of phase 6b, which is not built. Both are
legitimate changes a check must accept.

The app runs on shared hosting, often without SSH, on MariaDB or MySQL, with a few hundred members and tens of
writes a minute at most. Requests that sign up for the same round lock that round ([ADR 0005](0005-database-approach.md)).

## Decision

### What the chain covers

- **Every entry takes the next position** (`chain_position`, unique) and a hash (`chain_hash`) over a fixed JSON list:
  version `1`, position, id, time in UTC in whole seconds, actor id or null, action, subject type and id, channel, the
  hash of the changed fields, and the hash of the entry before it. The position in the hash makes a renumbered or
  swapped entry show.
- **The changed fields have a hash of their own** (`changes_hash`) over id and the stored JSON. The chain hash covers
  that hash, not the fields, so erasing the fields leaves the chain intact.
- **The actor's name is outside the hash**, as erasing replaces it.
- **HMAC-SHA-256 with `AUDIT_SECRET`**, a key of its own outside the database and apart from `APP_SECRET`, so
  replacing `APP_SECRET` leaves the chain intact. Without the key, nobody can make a hash that fits after a change. A
  plain hash would also let anyone with a list of names recover erased fields from their hash.
- **No key, no entry.** The service that hashes refuses an empty key, and the container refuses a missing one, so the
  app never writes an entry the chain cannot check; every change fails instead.

### Writing

- **The entry waits for the end of the outermost transaction.** `Transaction::beforeCommit()` runs as its last step:
  lock the head (row `head` of `audit_chain`, `SELECT ... FOR UPDATE`), take the next position, sign, store, move the
  head. A rollback drops the step, so a failed transaction takes no position.
- **Last, so it cannot deadlock.** A transaction that held the head while it waited for a round could meet one that
  holds the round and waits for the head. Taken last, the head is never held while a transaction waits for another
  lock. It puts all writes in a row for the few milliseconds of the commit, which makes no difference at this scale.
- **Erasing locks the head first.** Its updates lock the member's entries and the gaps next to them in the indexes, where
  a transaction that holds the head may add one. `EraseActorNameHandler` therefore erases in `beforeCommit()` too, after
  it locks the head, so nobody holds a lock on the entries while they wait for the head.
- **An entry checks for an erasure under the same lock.** It joins without the name and changed fields of a member the
  log has erased. The check reads the entry `audit.actor_name_erased`, not the member: a lock on the member taken after
  the head could deadlock with an erasure, which takes them the other way around.
- **The lock reads the committed row**, not the copy in the entity manager, which another process may have moved past.

### Erasing and pruning

- **Erasing a member** removes the name from the member's entries and the changed fields of every entry about the
  member. The hashes stay, so those entries count as intact, without content to check.
- **Pruning records itself in the log**; it comes with the cleanup of phase 6b and is not built. In one transaction it
  locks the head, checks the entries it removes and refuses when one does not hold, removes them, and adds an entry
  `audit.pruned` with the position and hash of the last one removed. That entry is signed like any other, so the start of
  the check is too. The check then starts where the newest `audit.pruned` entry says, under three conditions:
  - the entry stands after the start it names, and the walk from that start finds it intact, its changed fields included;
  - an `audit.pruned` entry with missing or unfitting fields is a break, never skipped;
  - an entry stored at or below the start is a break.

### Checking

- **`app:audit:verify`** (`VerifyAuditChain`, for the system only) reads head and entries in one transaction,
  so from one snapshot, 500 entries at a time. It reports the chain intact through an entry, or the first position
  that does not hold: a changed value, a missing position, an entry inserted or moved, or a head that does not point
  at the last entry. It exits with 1 then, so a cron job or monitor can alert on it.
- **The check starts at the first entry**, position 1. Only the head is stored apart from the entries, so no unsigned
  value decides which entries are checked. An entry without a hash, or before position 1, is a break.
- **An entry whose hash does not fit is judged by what follows it.** When the next entry, or the head, links to its
  stored hash, a value of the entry changed afterwards; otherwise it was never part of the chain at that place.

## Consequences

- A change of a hashed value, a removal or an insertion in the database shows, for whoever cannot read `AUDIT_SECRET`.
- **Not covered: the name of the actor.** It stays outside the hash, so that erasing a member can remove it. The id of
  the actor is hashed, and tells who it was.
- **Not covered: the newest entries.** Whoever can write to the database can remove the newest entries and set the
  head back to an earlier entry they know; nothing in the database shows that. The command prints the last position,
  so an admin can note it down outside the server and compare.
- **Not covered: whoever can read the key.** With access to the files, `AUDIT_SECRET` can be read and a fitting chain
  made. The chain guards against a database-only attacker, not a server-wide one.
- A lost `AUDIT_SECRET` leaves the chain impossible to check: it belongs in the backup, apart from the database
  backup. Replacing the key needs a key id per entry; that is not built.
- The content of an erased entry cannot be checked; an attacker who empties the changed fields of an entry makes it
  look erased. The time, actor, action and subject of that entry are checked all the same.
- Every write takes one more locking read and one update at the end of its transaction.
- Emptying the database for sample data removes the head too; the next entry starts the chain afresh.
