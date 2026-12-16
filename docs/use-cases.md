# Use Cases

## Purpose

This document describes the primary user interactions with the Orchestra Management System.

The purpose of the use cases is to define expected system behavior from a business perspective.

Implementation details such as database structures, APIs, or user interface designs are intentionally excluded.

Business rules referenced here are defined in [domain-model.md](domain-model.md).

---

# Actors

The system defines five actor types:

- Member
- Conductor
- Organizer
- Librarian
- Administrator

Organizers, Librarians and (since orchestra-projects 0.57) Conductors can also act as Members (they
may play in projects). The conductors and organizers on a project's staff don't respond: the
project form says whether they play, and those who play are accepted right away.
Organizers and Librarians maintain the library like Conductors.

Administrators may perform all actions available to other actors.

---

# Overview

| ID | Use Case | Primary Actor |
|----|----------|---------------|
| UC-001 | Login | Member |
| UC-002 | View Dashboard | Member |
| UC-003 | Update Personal Profile | Member |
| UC-004 | Create Piece | Conductor, Organizer, Librarian |
| UC-005 | Create Part | Conductor, Organizer, Librarian |
| UC-006 | Upload Sheet Music | Conductor, Organizer, Librarian |
| UC-007 | Search Sheet Music | Member |
| UC-008 | Download Sheet Music | Member |
| UC-009 | Create Project | Organizer |
| UC-010 | Assign Conductors | Organizer |
| UC-011 | Build Program | Organizer, Conductor |
| UC-012 | View Project Information | Member |
| UC-013 | Accept Participation | Member |
| UC-014 | Decline Participation | Member |
| UC-015 | Change Participation Decision | Organizer |
| UC-016 | View Participation Overview | Organizer |
| UC-017 | Assign Member To Part | Conductor, Organizer |
| UC-018 | Change Project Status | Organizer |
| UC-019 | Download Project Sheet Music | Member |
| UC-020 | Send Email To Group | Organizer, Conductor |
| UC-021 | Create Member Account | Administrator, Organizer, Conductor |
| UC-022 | Deactivate Or Reactivate Member | Organizer |
| UC-023 | Archive Piece | Conductor, Organizer, Librarian |
| UC-024 | Inform Members About Changed Parts | Conductor, Organizer |
| UC-025 | Define Project Fields | Organizer |
| UC-026 | Answer Project Questions | Member |
| UC-027 | Remind Undecided Members | System |
| UC-028 | Delete Project | Organizer, Administrator |
| UC-029 | Set Project Fee | Organizer |
| UC-030 | Pay Project Fee | Member |
| UC-031 | Verify Payments | Organizer |
| UC-032 | Delete Member Or Request Deletion | Organizer, Administrator |
| UC-033 | Remind Organizers To Complete Projects | System |
| UC-034 | Remind Participants To Pay | System |

---

# UC-001 Login

## Goal

Allow a registered user to access protected parts of the application.

## Primary Actor

Member

## Preconditions

- User account exists

## Flow

1. User opens the login page.
2. User enters credentials.
3. System validates credentials.
4. System verifies that the member is active.
5. System grants access.

## Alternative Flows

### 3a. Invalid credentials

1. System shows the standard login error.

### 4a. Member is inactive

1. System denies access.
2. System informs the user that their account is inactive and that they should contact the organizers.

This message is only shown after valid credentials, so the account status is not revealed to others.

## Postconditions

- User is authenticated.
- User can access protected content.

---

# UC-002 View Dashboard

## Goal

Provide a personalized overview after login.

## Primary Actor

Member

## Preconditions

- User is authenticated.

## Flow

1. User opens the dashboard.
2. System displays:
    - Active projects (Open for Participation, Preparation or Parts Assigned); completed projects in a
      separate tab
    - Own participation status per project, with a prompt to respond where it is Open
    - Assigned parts per project
    - Download of the assigned sheet music per project (UC-019)

## Postconditions

- User has an overview of current responsibilities.

---

# UC-003 Update Personal Profile

## Goal

Allow members to maintain personal information.

## Primary Actor

Member

## Preconditions

- User is authenticated.

## Flow

1. User opens profile settings.
2. User modifies information.
3. User saves changes.
4. System validates and stores data.

## Editable Fields

- Email address
- Birth date
- The profile fields chosen by the administrators (e.g. financial support requirement or dietary
  restrictions; a new orchestra has none)

## Postconditions

- Profile information is updated.

---

# UC-004 Create Piece

## Goal

Create a new musical piece in the library.

## Primary Actor

Conductor, Organizer, Librarian

## Preconditions

- User has conductor, organizer or librarian permissions.

## Flow

1. Conductor creates a new piece.
2. Conductor enters title and metadata.
3. System stores the piece.

## Postconditions

- New piece exists in the library.

---

# UC-005 Create Part

## Goal

Define parts for a musical piece.

## Primary Actor

Conductor, Organizer, Librarian

## Preconditions

- Piece exists.

## Flow

1. Conductor opens a piece.
2. Conductor creates one or more parts, each from an instrument, optionally "Solo", a number and
   a free text.
3. System validates that every part has an instrument or a free text and that part names are
   unique within the piece.
4. System stores the parts.

## Example

El Camino Real

- Solo Gitarre
- Gitarre 1
- Gitarre 2
- Bass

## Alternative Flows

### 2a. The instrument is missing

1. Conductor adds the instrument to the list of instruments.
2. Conductor continues with step 2.

## Postconditions

- Piece contains usable parts.

---

# UC-006 Upload Sheet Music

## Goal

Provide sheet music for a specific part, or a file for the whole piece.

## Primary Actor

Conductor, Organizer, Librarian

## Preconditions

- Piece exists.
- For part sheet music: part exists.

## Flow

1. Conductor selects a part, or the piece itself.
2. Conductor uploads a file.
3. System validates the file type and size.
4. System stores the file securely.

## Alternative Flows

### 2a. Part already has sheet music

1. System asks for confirmation to replace the existing file.
2. On confirmation, the new file replaces the old one.

## Postconditions

- The part has exactly one sheet music file, or the piece has an additional piece file.
- The file is available for authorized users.

---

# UC-007 Search Sheet Music

## Goal

Locate sheet music within the music library.

## Primary Actor

Member

## Preconditions

- User is authenticated.

## Flow

1. User opens the library.
2. User searches or filters pieces.
3. System displays matching results.

## Postconditions

- User finds the desired piece.

---

# UC-008 Download Sheet Music

## Goal

Download a sheet music file or piece file.

## Primary Actor

Member

## Preconditions

- User is authenticated.

## Flow

1. User selects a file.
2. System validates permissions.
3. System initiates download.

## Postconditions

- User receives the file.

---

# UC-009 Create Project

## Goal

Create a new orchestra project.

## Primary Actor

Organizer

## Preconditions

- User has organizer permissions.

## Flow

1. Organizer creates a project.
2. Organizer enters:
    - Name
    - Description
    - Start date
    - End date
    - Concert dates (any number; none by default)
    - Registration deadline (optional)
    - The project fields the project asks (UC-025)
3. System stores the project with status Draft.

## Postconditions

- Project exists and is not yet visible to members.

---

# UC-010 Assign Conductors

## Goal

Record which conductors lead a project.

## Primary Actor

Organizer

## Preconditions

- Project exists.

## Flow

1. Organizer selects a project.
2. Organizer adds or removes conductors.
3. System stores the selection.

## Postconditions

- The project shows its conductors.

The selection is informational. Every conductor can manage assignments in every project.

---

# UC-011 Build Program

## Goal

Define the pieces performed within a project and their order.

## Primary Actor

Organizer, Conductor

## Preconditions

- Project exists.
- Pieces exist and are not archived.

## Flow

1. User opens a project.
2. User selects pieces from the library.
3. User arranges the pieces in program order.
4. System creates program entries.

## Alternative Flows

### 2a. User removes a piece that has assignments

1. System warns that the assignments for this piece will be removed.
2. On confirmation, the program entry and its assignments are removed.

### 3a. User edits a piece of the program

1. User (or a librarian) clicks the title of a piece in the program.
2. System opens the piece editor of the library; its back link leads to the program.

## Postconditions

- Ordered project program exists.

---

# UC-012 View Project Information

## Goal

Allow members to view project details.

## Primary Actor

Member

## Preconditions

- User is authenticated.
- Project is not in status Draft.

## Flow

1. User opens a project.
2. System displays:
    - Dates
    - Description
    - Conductors
    - Own participation status
    - Own assignments
3. On the tab "Program", the system lists the pieces in program order with their durations and
   the total duration.
4. On the tab "Who accepted", the system lists the names of everyone who accepted.

## Postconditions

- User understands project requirements.

---

# UC-013 Accept Participation

## Goal

Commit to participating in a project.

## Primary Actor

Member

## Preconditions

- Project is Open for Participation.
- Participation status is Open.

## Flow

1. User reviews project information.
2. User optionally enters a comment for the organizers (e.g. only some of the concerts).
3. User selects Accept.
4. System informs the user that the decision is final and asks for confirmation.
5. User confirms.
6. System stores the decision and the comment.

## Postconditions

- Participation status becomes Accepted.
- User can no longer change the decision.

---

# UC-014 Decline Participation

## Goal

Decline participation in a project.

## Primary Actor

Member

## Preconditions

- Project is Open for Participation.
- Participation status is Open.

## Flow

1. User reviews project information.
2. User selects Decline.
3. System informs the user that the decision is final and asks for confirmation.
4. User confirms.
5. System stores the decision.

## Postconditions

- Participation status becomes Declined.
- User can no longer change the decision.

---

# UC-015 Change Participation Decision

## Goal

Allow an organizer to change a member's participation, e.g. after the member asked for it.

## Primary Actor

Organizer

## Preconditions

- Participation record exists.

## Flow

1. Organizer opens participation details.
2. Organizer selects a new status (Open, Accepted or Declined).
3. System stores the new status.

## Alternative Flows

### 2a. An Accepted participation with assignments is changed

1. System warns that the member's assignments in this project will be removed.
2. On confirmation, the status is changed and the assignments are removed.

## Postconditions

- Participation has the new status.
- If the new status is Open and the project is Open for Participation, the member can respond again.

---

# UC-016 View Participation Overview

## Goal

Track project participation.

## Primary Actor

Organizer

## Preconditions

- Project exists.

## Flow

1. Organizer opens project participation overview.
2. System displays:
    - Accepted members
    - Declined members
    - Pending members

## Postconditions

- Organizer understands participation status.

---

# UC-017 Assign Member To Part

## Goal

Assign a musician to a specific part.

## Primary Actor

Conductor, Organizer

## Preconditions

- Project is Open for Participation, in Preparation or Parts Assigned.
- Piece exists in project program.
- Member has Accepted participation.

## Flow

1. User opens the assignments of a piece in the project.
2. User selects a part.
3. System lists the accepted participants who have no part in this piece yet, grouped under
   visible headings (empty groups are left out):
    - Played Last Time
    - Played Before (in any other project)
    - Never Played

   It also tells screen reader users who played the part in a completed project.
4. User selects one or more members.
5. System stores the assignments.

While an accepted participant has no part in a piece, the piece shows a warning next to its title.

## Alternative Flows

### 1a. Take over the assignment of another piece

1. User chooses another piece of the program and confirms.
2. System removes all assignments of the piece and gives every member the part with exactly the
   name of their part in the chosen piece. Members whose part does not exist in the piece are left
   without a part.

### 4a. Member is already assigned to another part of this piece

The member is not listed. To move them, the user removes their assignment first. A request that
assigns them anyway (e.g. from an outdated page) is refused unless it asks to move them; then the
previous assignment is replaced.

## Postconditions

- Members are assigned to the part.
- The assignments are shown on the members' dashboards.

---

# UC-018 Change Project Status

## Goal

Move a project through its lifecycle.

## Primary Actor

Organizer

## Preconditions

- Project exists.

## Flow

1. Organizer opens the project.
2. Organizer selects the next or the previous status.
3. System asks for confirmation.
4. System stores the new status.

## Alternative Flows

### 4a. Project is opened for participation

1. System creates a participation record with status Open for every active member, organizer and
   librarian who has none for this project yet.

### 4b. Organizer chose to inform the members (Draft to Open for Participation, Preparation to Parts Assigned)

With orchestra-email. The choice is preselected the first time the project reaches the status.

1. System sends the automatic email of the status to each member who receives automatic emails:
   - Open for Participation: the players who have not responded yet, with the description of the
     project.
   - Parts Assigned: the participants who accepted.
2. System tells the organizer how many members were informed.

## Postconditions

- Project has the new status.
- Visibility and allowed actions follow the status (see domain model).

---

# UC-019 Download Project Sheet Music

## Goal

Download all sheet music needed for one project in one step.

## Primary Actor

Member

## Preconditions

- User is authenticated.
- User has assignments in the project.

## Flow

1. User opens the project or the dashboard.
2. User selects "Download my sheet music".
3. System bundles the sheet music of all parts assigned to the user in this project.
4. System initiates download.

## Postconditions

- User receives all sheet music for their assigned parts.

---

# UC-020 Send Email To Group

## Goal

Inform a group of people by email.

## Primary Actor

Organizer, Conductor

## Preconditions

- User may send email to at least one group.

## Flow

1. User opens the email screen, optionally from a project (groups of that project are preselected).
2. User selects one or more groups.
3. System shows the number of recipients.
4. User enters subject and message.
5. User sends the email.
6. System sends one email per recipient in the background and logs the sending.

## Alternative Flows

### 4a. User writes with their own email app

1. User asks for the addresses of the selected groups.
2. System shows the addresses of the active members of the groups, to copy into BCC or to open in
   the user's email app; it warns when the link is too long for some email apps.
3. User writes and sends the email outside the system. It is not logged.

## Postconditions

- Every active member of the selected groups receives the email.
- Recipients do not see each other's addresses.
- The sender sees the email in "Sent emails"; other senders do not (administrators do).

---

# UC-021 Create Member Account

## Goal

Give a new person access to the system.

## Primary Actor

Administrator, Organizer, Conductor

## Preconditions

- No account exists for the person.

## Flow

1. User adds a person with name and email address.
2. An administrator selects the role (Member, Conductor, Organizer or Librarian); for organizers and
   conductors the role is always Member.
3. System creates the WordPress user and sends the person a link to set a password.

## Alternative Flows

### 3a. A project is Open for Participation

1. System creates a participation record with status Open for the new member (Members, Librarians and Organizers only).

## Postconditions

- The person can log in.

---

# UC-022 Deactivate Or Reactivate Member

## Goal

Mark members who left the orchestra, or who return.

## Primary Actor

Organizer

## Preconditions

- Member exists.

## Flow

1. Organizer opens the member.
2. Organizer sets the member to inactive.
3. System informs the organizer that the sensitive profile data will be deleted and asks for confirmation.
4. System sets the member to inactive and deletes the values of all profile fields.

## Alternative Flows

### 1a. Hint in the member list

1. In the member list and on the member's page, a "?" next to the status of an active player shows
   that they have not taken part in a project for over a year (since orchestra-members 0.25 with
   orchestra-projects 0.52). Hovering over or clicking it shows when they last took part, or when
   the account was created if they never did, and recommends setting them inactive.
2. Only users who may change the status see it (organizers, administrators); nothing is stored.

### 2a. Reactivation

1. Organizer sets an inactive member to active.
2. System sets the member to active.
3. System creates Open participation records for projects that are Open for Participation.

## Postconditions

- Inactive members cannot log in, receive no new participation records and no group emails.
- Historical records remain.

---

# UC-023 Archive Piece

## Goal

Remove a piece from active use without losing history.

## Primary Actor

Conductor, Organizer, Librarian

## Preconditions

- Piece exists.

## Flow

1. Conductor opens the piece.
2. Conductor archives the piece.
3. System stores the archived status.

## Alternative Flows

### 1a. Hint in the library

1. In the library list and in the piece editor, a "?" next to a piece that is not archived shows that
   it has not been in a project's program for over a year (since orchestra-library 0.15 with
   orchestra-projects 0.53). Hovering over or clicking it shows when it was last played and in which
   project, or when the piece was added if it never was, and suggests archiving it.
2. Only users who may edit pieces see it (conductors, organizers, librarians, administrators);
   nothing is stored.

## Postconditions

- The piece cannot be added to new programs.
- Existing programs, assignments and the assignment history keep referring to it.
- The piece can be unarchived.

---

# UC-024 Inform Members About Changed Parts

## Goal

Tell members whose parts changed after the parts were assigned.

## Primary Actor

Conductor, Organizer

## Preconditions

- Project is in Parts Assigned.
- Parts changed since the members were last informed (UC-017, also in the seating).

## Flow

1. User opens the assignments of the project and sees how many members' parts changed.
2. User selects "Inform members about changes".
3. System lists every affected member with their changes and whether they get an email.
4. User confirms.
5. System sends every affected member an email with only their own changes and forgets the changes.

## Alternative Flows

### 2a. User does not want to inform the members

1. User selects "Don't inform members".
2. System explains that the parts stay and the changes are forgotten, and asks for confirmation.
3. System forgets the changes without sending an email.

### 4a. The parts changed while the user looked at the list

1. System sends nothing and asks the user to check the changes again.

## Postconditions

- Affected members who receive automatic emails know their new parts.
- No changes are listed any more.

The text of the email is set by the organizers.

---

# UC-025 Define Project Fields

## Goal

Ask the participants of projects what the organizers need to know, e.g. how they arrive.

## Primary Actor

Organizer

## Flow

1. Organizer opens the project fields.
2. Organizer adds, changes, orders or deletes fields: label, hint, type (text, long text, checkbox,
   choice list), whether "Other" is offered (choice lists) and whether the field is required.
3. System stores the fields.
4. In each project, the organizer chooses which fields it asks (UC-009).

## Alternative Flows

### 2a. Organizer deletes a field

1. System warns that the answers of all projects are deleted.
2. On confirmation, the field and its answers are deleted.

## Postconditions

- Projects can ask the fields.

---

# UC-026 Answer Project Questions

## Goal

Give the organizers the information a project asks for.

## Primary Actor

Member

## Preconditions

- Project is Open for Participation and asks at least one project field.
- Participation status is Accepted.

## Flow

1. User opens "Questions" on the project card (collapsed by default) or on the project page.
2. User answers the questions.
3. System validates the answers and stores them.

## Alternative Flows

### 3a. A required question is not answered

1. System saves nothing and names the question.

## Postconditions

- Organizers see the answers on the participation overview and in the participants export.
- After the project left Open for Participation, the user sees the answers without changing them.

---

# UC-027 Remind Undecided Members

## Goal

Remind members who have not responded before the registration deadline.

## Primary Actor

System

## Preconditions

- Project is Open for Participation and has a registration deadline.
- orchestra-email is running.

## Flow

1. Seven days before the deadline, if the project was open and the deadline set by then, the system
   sends the automatic reminder email to every active member whose participation is still Open and
   who receives automatic emails.
2. On the day of the deadline, if the project was open and the deadline set before that day, the
   system sends these members the automatic "last chance" email, which starts with a red
   "Last chance!". If the reminder of step 1 is still due, only this email is sent.

## Postconditions

- Neither email is sent again for this deadline.

The texts of both emails are set by the organizers.

---

# UC-028 Delete Project

## Goal

Remove a project that was created by mistake or is no longer wanted.

## Primary Actor

Organizer, Administrator

## Preconditions

- Project exists.
- For organizers: the project was never opened for participation.

## Flow

1. User opens the project form ("Edit").
2. User selects "Delete project".
3. System asks for confirmation and says that it cannot be undone.
4. System deletes the project with its program, participation, assignments, answers and seating.
5. System shows the project list.

## Postconditions

- The project no longer exists, also not in the assignment history.

---

# UC-029 Set Project Fee

## Goal

Collect a fee from the participants of a project, with a discount for those who need it.

## Primary Actor

Organizer

## Flow

1. Optionally, organizer sets the default bank details ("Bank details" on the project list):
   recipient, IBAN and purpose.
2. Organizer opens the project form (UC-009) and enters the normal fee and optionally a discounted
   fee.
3. Organizer chooses the checkbox profile field that gives the discount (e.g. "Financial support"),
   or lets the members choose.
4. Organizer optionally enters bank details for this project; empty fields use the defaults.
5. Organizer optionally enters a payment deadline (see UC-034).
6. System checks the amounts, the IBAN and the deadline and stores the fee.

## Alternative Flows

### 6a. Invalid amount, IBAN or deadline

1. System saves nothing of the fee and names the problem.

## Postconditions

- Everyone who sees the project sees the fee.

---

# UC-030 Pay Project Fee

## Goal

Tell the organizers that the fee has been transferred.

## Primary Actor

Member

## Preconditions

- Project has a fee and is not a draft.
- Participation status is Accepted.

## Flow

1. User opens "Fee" on the project card (collapsed by default) or on the project page.
2. System shows the amount owed and the bank details.
3. User transfers the fee and selects "I have paid" (choosing the amount, if no profile field decides
   it).
4. System marks the fee as paid.

## Alternative Flows

### 4a. User made a mistake

1. As long as no organizer verified the payment, the user selects "Not paid yet".

## Postconditions

- Organizers see the mark on the participation overview.

---

# UC-031 Verify Payments

## Goal

Confirm the payments found on the orchestra's account.

## Primary Actor

Organizer

## Preconditions

- Project has a fee.

## Flow

1. Organizer opens the participation overview (UC-016); the accepted participants show the fee they
   owe and whether they marked it as paid.
2. Organizer selects "Verify" for a payment found on the account.
3. System records the verification.

## Alternative Flows

### 2a. Payment marked by an organizer

1. Organizer selects "Mark as paid" for a participant who paid without marking it, then verifies it.

### 2b. Correction

1. Organizer takes back the verification or the mark.

## Postconditions

- The member sees that the payment is verified and can no longer take back the mark.
- The participants export lists the fee and the payments.

---

# UC-032 Delete Member Or Request Deletion

## Goal

Remove an account that was added by mistake, or that a former member asked to be deleted.

## Primary Actor

Organizer, Administrator

## Preconditions

- The account has an Orchestra role and is not an administrator.
- Nobody deletes their own account.

## Flow

1. Organizer opens the member.
2. The member has only the role Member and no history (no answered participation, payment or
   assignment; pending participation records do not count), so the system offers "Delete account".
3. System asks for confirmation and says that it cannot be undone.
4. System deletes the account; every plugin deletes or anonymizes its data.
5. System shows the member list.

## Alternative Flows

### 2a. Member with history, or another role

1. System shows why the account has history and offers "Request deletion" with an optional reason.
2. Organizer requests the deletion. The status of the member does not change.
3. System emails the administrators and shows them a notice in wp-admin; the member list marks the
   account "Deletion requested".
4. Organizer can withdraw the request.

### 2b. Administrator decides

1. Administrator opens the member with the request: who asked, when and why.
2. Administrator confirms ("Delete account", continue with step 3) or rejects the request.
3. Accounts with another role on the website are deleted under Users instead, where their content
   can be given to someone else.

## Postconditions

- The account no longer exists. Decisions, payments and assignments remain as "Former member";
  pending participation records, comments, notes, answers, seats and the profile are deleted.

---

# UC-033 Remind Organizers To Complete Projects

## Goal

Remind the organizers of projects that have ended but were not completed.

## Primary Actor

System

## Preconditions

- orchestra-email is running.

## Flow

1. At the start of every month, the system looks for projects whose last day has passed and that are
   Open for Participation, in Preparation or Parts Assigned (drafts are left out).
2. If there are any, the system sends every organizer who receives automatic emails one automatic
   email that lists these projects, each with its dates and a link to it.

## Alternative Flows

### 2a. No project to complete

1. System sends nothing.

## Postconditions

- The email is not sent again in the same month.

The text of the email is set by the organizers.

---

# UC-034 Remind Participants To Pay

## Goal

Remind the participants whose payment of the project fee is not verified of the payment deadline.

## Primary Actor

System

## Preconditions

- The project has a fee with a payment deadline and is not a draft.
- orchestra-email is running.

## Flow

1. Seven days before the deadline, if the deadline was set by then, the system sends the automatic
   payment reminder to every active accepted participant whose payment is not verified and who
   receives automatic emails.
2. Seven days after the deadline, if the deadline was set by then, the system sends these
   participants the automatic "payment deadline passed" email.
3. Both texts ask participants who already marked the fee as paid to contact an organizer, who
   checks that the payment arrived (UC-031).

## Postconditions

- Neither email is sent again for this deadline.

The texts of both emails are set by the organizers.
