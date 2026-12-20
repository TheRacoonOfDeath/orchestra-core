# Domain Model

## Purpose

This document describes the core business entities of the Orchestra Management System and the relationships between them.

The domain model is implementation-independent. It does not describe:

- database tables
- WordPress internals
- API endpoints
- UI layouts

Its purpose is to define business concepts and ownership boundaries.

---

# Domain Overview

The system consists of four primary domains:

- Members
- Library
- Projects
- Seating

The following entities exist within these domains:

- Member
- Piece
- Part
- Sheet Music
- Project
- Program Entry
- Participation
- Assignment
- Assignment History (derived)
- Communication Group (derived)
- Seating Plan

---

# Domain Diagram

Member
├── Member Profile
├── Participation (one per project)
└── Assignment

Piece
├── Parts
│   └── Sheet Music (exactly one file)
└── Piece Files (score, notes, …)

Project
├── Program Entries → Piece (ordered)
├── Participation → Member
├── Conductors → Member
├── Organizers → Member
├── Assignments
└── Seating Plan → Seats → Member

Assignment
├── Project
├── Part (and through it, the Piece)
└── Member

---

# Member

## Description

A member represents a person within the orchestra: a musician, conductor or organizer.

Authentication and account management are provided by WordPress.

The system extends WordPress users with orchestra-specific information.

## Attributes

### Core User Data

Owned by WordPress.

Examples:

- Username
- Email Address
- Password
- Display Name

### Orchestra Profile Data

Owned by orchestra-members.

- Active Status
- Profile fields chosen by the administrators (sensitive), e.g. Financial Support Required or
  Dietary Restrictions; a new orchestra has none

## Roles

- Member: plays in projects.
- Organizer: manages projects and participation, and also the library (but does not delete
  pieces). Organizers may also play in projects.
- Conductor: manages the library and assignments. Since orchestra-projects 0.57 conductors may
  also play in projects, like organizers.
- Librarian: plays in projects like a member and also manages the library (but does not delete
  pieces).
- Administrator: everything.

Permissions are global: every conductor and every organizer has their rights for all projects.

## Accounts

Accounts are created by administrators, conductors and organizers. Conductors and organizers add
people with the role Member; only administrators choose another role. WordPress sends the new
member a link to set a password. There is no self-registration.

Deleting an account is permanent (since orchestra-members 0.24, UC-032). Organizers delete accounts
with only the role Member that have no history: no answered participation, payment or assignment
(pending participation records do not count). For every other account they request the deletion,
and an administrator confirms or rejects it. Members who leave are normally set inactive; deleting
is for mistakes and for former members who ask for erasure.

## Lifecycle

Active
→ Inactive
→ Active (reactivation)

### Inactive Members

- cannot log in
- are told after entering a correct password that their account is inactive and that they should
  contact the organizers (a wrong password shows the normal error, so the account status is not
  revealed to others)
- receive no participation records for new projects
- are not part of any communication group
- remain in historical records (accepted participation, assignments, assignment history); only
  conductors and organizers see that they are inactive, members see their name
- are not listed among the participants of a project, and not counted, if they did not accept
  (pending or declined)

When a member is set to inactive, the sensitive profile data (the values of all profile fields)
is deleted. It must be entered again after a reactivation.

### Automatic emails

Members can turn off the emails the system sends by itself (e.g. about changed parts) in their
profile. They then receive none, from any plugin; emails written by conductors and organizers
still reach them.

## Privacy

Profile data is personal data under the GDPR.

- Members can read and edit their own profile.
- Only organizers and administrators can read other members' profiles.
- Other members only see names.
- Personal data can be exported and erased with the WordPress privacy tools. Erasing deletes
  everything that is not history (profile, comments and notes, answers to project fields, seats,
  references in the email log); deleting the account then anonymizes the history and deletes pending
  participation records. See [gdpr.md](gdpr.md).

---

# Project

## Description

A project represents a rehearsal and performance period.

A project usually culminates in one or more concerts. It can also have none, e.g. a workshop.

Examples:

- Spring Concert 2027
- Christmas Concert 2027
- Summer Project 2028

## Attributes

### Basic Information

- Name
- Description
- Start Date
- End Date
- Concert Dates (any number, also none)
- Registration Deadline (optional): until when members should respond

### Personnel

- One or more Organizers
- One or more Conductors

These are informational ("who runs this project"). They do not grant permissions.

### Program

An ordered list of pieces (see Program Entry).

### Questions

The project fields the project asks its participants (see Project Field).

### Fee (optional)

- Normal amount (euros)
- Discounted amount (optional, less than the normal amount)
- Discount field (optional): a checkbox of the member profile; members who ticked it owe the
  discounted amount. Without one, members choose which amount they pay.
- Bank details: recipient, IBAN and purpose of the transfer. Empty parts are taken from the
  orchestra's default bank details.
- Payment deadline (optional): until when participants should pay

## Lifecycle

Draft
→ Open for Participation
→ Preparation
→ Parts Assigned
→ Completed

Organizers move a project one status forward or back, e.g. back to Open for Participation for
late responses.

| Status | Visible to members | Members can respond | Assignments can be changed |
|--------|:------------------:|:-------------------:|:--------------------------:|
| Draft | no | no | no |
| Open for Participation | yes | yes | yes |
| Preparation | yes | no | yes |
| Parts Assigned | yes | no | yes |
| Completed | yes | no | no |

Completed projects leave the list of active projects and are listed separately.

A project whose last day has passed but that is not completed yet is marked for the organizers, who
are also reminded of all such projects by email at the start of every month.

Members see the assignments (their own parts and sheet music, who plays which part) and the
seating only from Parts Assigned on. Before, they are told that the parts have not been assigned
yet, or that the seating has not been finished yet. Conductors and organizers always see them.

Organizers and conductors see projects in every status.

Opening a project for participation creates the participation records (see Participation).

### Deleting

Projects are normally completed, not deleted, because the assignment history depends on them.
Organizers can delete a project that was never opened for participation (a draft without
participation records), e.g. one created by mistake; administrators can delete every project.
Deleting is permanent and removes the project's program, participation, assignments, answers and
seating.

### Fee

Everyone who can see the project sees the amounts. Members who accepted also see what they owe,
the bank details, and mark the fee as paid (see Participation).

### Payment deadline

The payment deadline is information only: payments are recorded before and after it. Seven days
before it, and again seven days after it, every accepted participant whose payment the organizers
have not verified yet receives a reminder email, also those who marked the fee as paid themselves:
the email asks them to contact an organizer, who checks that the payment arrived. Each email is sent
once per deadline, and only if the deadline was set by its day.

### Registration deadline

The deadline is information only: members can respond until the organizers move the project on,
also after it. While the project is Open for Participation, it is shown highlighted. Seven days
before it, every active member who has not responded yet receives a reminder email, once per
deadline. A project opened, or a deadline set, with less than seven days left gets no reminder.
On the day of the deadline, they receive a second email that starts with a red "Last chance!", also
once per deadline, unless the project was opened or the deadline set on that day.

---

# Participation

## Description

A participation represents a member's response to a project.

Every member has at most one participation record per project.

## Creation

When a project is opened for participation, every active member who may play
(members, librarians and organizers) receives a participation record with status Open.
Members who are created or reactivated while a project is open receive one as well.

## Status

### Open

No response has been submitted yet. Shown as "pending".

### Accepted

The member commits to participating.

### Declined

The member commits to not participating.

## Business Rules

A member can respond once, while the project is Open for Participation.
The decision is final: after submission, the member cannot change it.

Organizers can change any participation status at any time, e.g. after a member calls them.

Everyone who can see the project sees the names of those who accepted (members on a tab of
their own). Who declined or has not
responded yet is only visible to conductors and organizers.

If an Accepted participation is changed to Declined or Open, the member's assignments in that
project are removed. The organizer is warned before.

### Comment and note

When responding, a member can add a comment for the organizers, e.g. that they can only come to
some of the concerts. They can change it later, as long as the project is open for participation.
Organizers can add a note to every participation. Both are visible to organizers only (the member
also sees their own comment, never the note); conductors see neither. Both are removed when the
member's account is deleted.

### Payment of the fee

If the project has a fee, an accepted participation records its payment, from Open for
Participation on (also after the project is completed, for late payments):

- **Marked as paid**: the member says they transferred the fee, with the amount they owe (decided by
  the discount field, or chosen by the member). The amount variant is kept from then on, also if the
  profile changes.
- **Verified**: an organizer found the payment. Members take back their mark only until it is
  verified; organizers change both at any time.

Only the member and the organizers see the payment; conductors do not. Payments are kept as proof
of payment and anonymized with the participation when the account is deleted.

---

# Project Field

## Description

A question a project asks its participants, e.g. how they arrive. The organizers define the project
fields centrally; each project chooses which of them it shows.

## Attributes

- Label, hint
- Type: text, long text, checkbox or choice list (optionally with a free-text answer "Other")
- Required (yes or no)

## Business Rules

- Members who accepted answer the fields of a project while it is Open for Participation;
  afterwards they see their answers without changing them.
- Only the member and the organizers see the answers; conductors do not.
- A required field must be answered (a checkbox ticked) for the answers to be saved; until then the
  member is asked to answer.
- A field that a project no longer shows hides its answers there; showing it again brings them back.
- Deleting a project field deletes its answers in all projects.
- Answers are not history: they are deleted with the account and on request.

---

# Piece

## Description

A piece is a musical work that can be performed within projects.

Examples:

- Pirates of the Caribbean
- Lord of the Dance
- El Camino Real

Pieces belong to the music library and may be reused across multiple projects.

## Attributes

- Title
- Composer
- Duration (optional, minutes and seconds)
- Description
- Archived Status
- Piece Files: any number of files that belong to the piece as a whole, e.g. the full score or
  performance notes

## Relationships

A piece contains one or more parts.

A piece may appear in multiple projects.

## Business Rules

Pieces are archived, not deleted, once they are used in a project. Archived pieces cannot be added
to new programs but remain visible in old projects and the assignment history.

---

# Part

## Description

A part represents a playable role within a piece.

A part is also called a voice.

Parts are defined individually for each piece.

There is no global catalog of parts.

## Examples

For one piece:

- Gitarre 1
- Gitarre 2
- Bass

For another piece:

- Solo Oktavgitarre
- Quartgitarre 1 (tief)

## Attributes

- Instrument, from the list of instruments
- Solo (yes or no)
- Number (none, or 1 to 20)
- Free text (optional)
- Sheet Music

The name of a part is built from these: "Solo Gitarre 1 (tief)", leaving out what is empty.

## Business Rules

Every part has an instrument or a free text.

The instruments come from one list, maintained by the conductors and shown alphabetically.
Conductors may add instruments, rename them (which renames their parts) and delete those no part
uses.

Part names are unique within a piece.

---

# Sheet Music

## Description

Sheet music is the downloadable file of a specific part.

Each part has exactly one sheet music file. Uploading a new file replaces the old one.

Files that belong to the whole piece (score, notes) are Piece Files.

## Examples

Pirates of the Caribbean
→ Horn 1
→ Pirates_Horn1.pdf

Pirates of the Caribbean
→ Horn 2
→ Pirates_Horn2.pdf

## Ownership

Owned by the Library domain.

## Business Rules

Sheet music and piece files are not publicly accessible.

Downloads require authentication and authorization.

Every member may download all sheet music in the library.

For convenience, members can download the sheet music of their assigned parts per project in one
step.

---

# Program Entry

## Description

A program entry links a piece to a project at a position in the program.

## Example

Spring Concert 2027

Program:

1. Pirates of the Caribbean
2. Lord of the Dance
3. El Camino Real

## Business Rules

A piece may appear in multiple projects.

A project may contain multiple pieces.

A piece appears at most once in a project's program.

The program and its order can be changed until the project is completed.

The program shows the duration of each piece and their total; the total says how many pieces have
no duration.

Removing a piece from a program removes its assignments in that project.

---

# Assignment

## Description

An assignment links a member to a part within a project.

The piece is given by the part. An assignment does not reference the piece separately.

Assignments are created by conductors and organizers.

## Example

Project:
Spring Concert 2027

Part:
Horn 2 (Pirates of the Caribbean)

Member:
Julian

## Business Rules

- The part's piece must be in the project's program.
- The member must have Accepted participation in the project.
- Several members may be assigned to the same part (e.g. eight players on Violin 1).
- A member is assigned to at most one part per piece in a project.

## Informing about changed parts

Members see their parts from Parts Assigned on. The parts that change after that (new, other or
removed parts) are remembered per member. Conductors and organizers either inform the affected
members (each gets one email with only their own changes) or dismiss the changes; either way the
parts stay as they are and the changes are forgotten. Leaving Parts Assigned forgets them as well.
Members who turned automatic emails off get no email.

---

# Assignment History

## Description

Assignment history is the set of all assignments of a piece in other projects.

It is not stored separately but derived from the assignments. Only the order in which the
assignments were made counts, not the projects' dates.

The primary use case is assisting conductors when distributing parts.

## Supported Evaluations

When creating a new assignment the system should identify, for a member and a part:

### Played Last Time

The member's latest assignment of this piece, in any other project, was to this part.

This is generally considered the preferred assignment.

### Played in a Completed Project

The member has been assigned to this part in a completed project. Shown together with Played Last
Time when both apply.

### Never Played

The member has never been assigned to this part in another project.

Where voices are given (the assignments and the voice dropdowns of the seating), the part a member
played last time is green, a part they played before that (in any other project) yellow.

## New Parts

An existing assignment is **new** when the member has never been assigned to its part in another
project (Never Played). New assignments are labelled "new" on the member's own parts and on the
assignments of the project, and marked with an asterisk, explained in a legend, in the assignments
PDF, so that members know which parts they have to learn.

## New Members

A member is **new** in a project when they accepted no project that started earlier (by the start
dates; without them, or on the same day, the project created first is earlier). Only accepted
participations count. A newcomer who accepts two running projects is new only in the earlier one.
New members are labelled "new member" for conductors and organizers on the participation, the
assignments and the seating, e.g. to seat them next to experienced players. Members do not see it.
It is derived from the participation, not stored.

---

# Communication Groups

## Description

The system supports dynamic recipient groups.

Groups are not stored directly.

Instead, they are generated from current data whenever an email is sent.

Inactive members are never part of a group.

## Examples

### Global (provided by orchestra-members)

- All Members
- All Conductors
- All Organizers

### Project-Based (provided by orchestra-projects)

- Accepted and Pending Participants
- Accepted Participants
- Pending Participants

Members who declined are not emailed about the project. There are no groups per piece or part.

## Sending

Sending is a technical service of the optional plugin orchestra-email. The domain plugins define
the groups; orchestra-email resolves them, sends one email per recipient and keeps a log.
Whoever may email a group may also see the email addresses of its recipients, to write to them with
their own email app (in BCC); such emails are not logged. Senders see their own emails in the log,
administrators those of everyone.

---

# Seating Plan

## Description

A seating plan shows who sits where in a project. It is a grid of seats of equal size; each seat
holds one person and shows their name and their part (voice) in a piece of the program. Every
piece uses the project's seating plan, unless it was given a seating plan of its own.

## Business Rules

- Every project has at most one project seating plan, and every piece of its program at most one
  seating plan of its own (since orchestra-seating 0.22). Giving a piece its own is a conscious
  decision: it starts as a copy of the project seating plan and is then arranged separately;
  switching back deletes it. A piece's own seating plan is marked as such for everyone.
- Seated are the accepted participants who are active and have an orchestra role. Who plays is
  decided by the participation in orchestra-projects, not by the seating (since orchestra-seating
  0.20; before, conductors were never seated and a switch per project left organizers out).
- A new plan has a seat for everyone. Rows and columns can be inserted and deleted anywhere;
  people on a deleted row or column are no longer seated. The grid never grows by itself.
- A person can be put between two people of a row; the others move towards the nearest empty seat
  of the row, and a full row gets a new column.
- Everyone who sees the seating can step through the pieces of the program; only the voices
  change, and the seats where a piece has its own seating plan (first shown: the first piece).
- Conductors and organizers can change a person's voice in the seating; this changes the person's
  assignment in the project, with the rules of assignments.
- Conductors and organizers arrange the seating; members see it once it has been arranged.
- The seating of completed projects cannot be changed.
- The seating of another project can be taken over (except completed projects that ended more
  than a year ago) into the shown seating plan: the people in both projects keep their places
  relative to each other and get their voices from it in the pieces both programs share (into a
  piece's own seating plan: from the other project's plan of that piece, if any, and only in that
  piece); everyone else is not seated.
- People who no longer take part (declined, inactive, deleted) leave the seating.

---

# Domain Ownership

## orchestra-core

Owns:

- Roles

---

## orchestra-email

Owns:

- Email sending and the email log

---

## orchestra-members

Owns:

- Member Profile Data
- Global Communication Groups

Uses:

- WordPress Users

---

## orchestra-library

Owns:

- Pieces
- Piece Files
- Parts
- Sheet Music

---

## orchestra-projects

Owns:

- Projects
- Participation
- Project Fields and their answers
- Project Fees and their payments
- Programs
- Assignments
- Assignment History
- Project-Based Communication Groups

---

## orchestra-seating

Owns:

- Seating Plans

Uses:

- Projects, Participation, Programs and Assignments (orchestra-projects)
- Members (orchestra-members) and Parts (orchestra-library)

---

## orchestra-decorations

Owns:

- Seasons and their decorations (no business data)
- Each user's choice to hide them

Uses:

- The Orchestra pages (orchestra-core) and the profile settings (orchestra-members)

---

# Future Extensions

The following concepts are intentionally excluded from Version 1:

- Rehearsals
- Attendance Tracking
- Calendar Management
- Travel Planning
- Accommodation Management
- Equipment Management

The domain model should remain extensible enough to support these areas in future releases.
