# Roles and permissions for a real team

Status: **internal working document**. It describes the three roles a fresh
install now seeds, what each may see and do, and the data scope each user is
expected to carry. It is the operator's starting matrix, not a lock: an
administrator can edit any role's permissions in Settings → Roles afterwards.

## The three seeded roles

| Role | `permission_type` | What it is |
| --- | --- | --- |
| Administrator | `all` | Every action permission, unrestricted. The seeded first user holds it. |
| Manager | `custom` | Runs the sales floor: creates and edits leads, quotes, mail, activities, contacts and products, and exports them. Deletes nothing and administers nothing except tags. |
| Restricted User | `custom` | Read-only lookout: sees own-scope leads, contacts, products and the activities list. Creates, edits, deletes and exports nothing, and has no mailbox or quotes. |

A fresh install seeds all three (`RoleSeeder` inserts them as ids 1, 2, 3).
An existing install gains Manager and Restricted User from
`SeedManagerAndRestrictedRolesPatch`, which `php artisan sijilna:data-patches`
runs (the `2026_12_13_000000_seed_manager_and_restricted_roles` migration is
schema-only and carries no data writes) and which inserts each role only when a
role with its translated name is not already present.
No user is moved onto the new roles automatically: creating a manager or
restricted account and assigning the role is the operator's step.

## Permission matrix

`Yes` means the seeded role holds the ACL permission for that action.
Administrator holds every permission by its `all` type, so it is `Yes`
throughout.

| Capability | Administrator | Manager | Restricted User |
| --- | --- | --- | --- |
| Dashboard (`dashboard`) | Yes | Yes | Yes |
| Leads list and record (`leads`, `leads.view`) | Yes | Yes | Yes |
| Create leads (`leads.create`, `leads.create.quick-create`) | Yes | Yes | No |
| Edit leads (`leads.edit`) | Yes | Yes | No |
| Delete leads (`leads.delete`) | Yes | No | No |
| Export leads (`leads.export`) | Yes | Yes | No |
| Quotes list (`quotes`) | Yes | Yes | No |
| Create quotes (`quotes.create`, `quotes.create.quick-create`) | Yes | Yes | No |
| Edit quotes (`quotes.edit`) | Yes | Yes | No |
| Print or mail a quote (`quotes.print`, `quotes.mail`) | Yes | Yes | No |
| Delete quotes (`quotes.delete`) | Yes | No | No |
| Export quotes (`quotes.export`) | Yes | Yes | No |
| Mail folders (`mail`, `mail.inbox`, `mail.draft`, `mail.outbox`, `mail.sent`) | Yes | Yes | No |
| Compose mail (`mail.compose`, `mail.compose.quick-create`) | Yes | Yes | No |
| Read a message (`mail.view`) | Yes | Yes | No |
| Edit a message (`mail.edit`) | Yes | Yes | No |
| Delete mail (`mail.delete`, incl. `mail.trash`) | Yes | No | No |
| Activities list (`activities`) | Yes | Yes | Yes |
| Create activities (`activities.create`) | Yes | Yes | No |
| Edit activities (`activities.edit`) | Yes | Yes | No |
| Delete activities (`activities.delete`) | Yes | No | No |
| Export activities (`activities.export`) | Yes | Yes | No |
| Persons list and record (`contacts`, `contacts.persons`, `contacts.persons.view`) | Yes | Yes | Yes |
| Create persons (`contacts.persons.create`, `contacts.persons.create.quick-create`) | Yes | Yes | No |
| Edit persons (`contacts.persons.edit`) | Yes | Yes | No |
| Delete persons (`contacts.persons.delete`) | Yes | No | No |
| Export persons (`contacts.persons.export`) | Yes | Yes | No |
| Organizations list (`contacts.organizations`) | Yes | Yes | Yes |
| Create organizations (`contacts.organizations.create`, `contacts.organizations.create.quick-create`) | Yes | Yes | No |
| Edit organizations (`contacts.organizations.edit`) | Yes | Yes | No |
| Delete organizations (`contacts.organizations.delete`) | Yes | No | No |
| Export organizations (`contacts.organizations.export`) | Yes | Yes | No |
| Products list and record (`products`, `products.view`) | Yes | Yes | Yes |
| Create products (`products.create`, `products.create.quick-create`) | Yes | Yes | No |
| Edit products (`products.edit`) | Yes | Yes | No |
| Delete products (`products.delete`) | Yes | No | No |
| Export products (`products.export`) | Yes | Yes | No |
| Tags (`settings`, `settings.other_settings`, `settings.other_settings.tags`, `settings.other_settings.tags.create`, `settings.other_settings.tags.edit`) | Yes | Yes | No |
| Delete tags (`settings.other_settings.tags.delete`) | Yes | No | No |
| Users, groups and roles settings (`settings.user.*`) | Yes | No | No |
| Lead, inventory and automation settings (`settings.lead.*`, `settings.inventory.*`, `settings.automation.*`) | Yes | No | No |
| Configuration (`configuration`) | Yes | No | No |
| Help (`help`) | Yes | Yes | Yes |

Two boundaries are worth stating plainly because they are the usual reason a
team asks for these roles:

- **Who may delete:** only Administrator. Manager and Restricted User hold no
  `*.delete` permission anywhere, so the delete routes answer 401 for them
  even when reached directly, not merely hidden in the interface.
- **Who may export:** Administrator and Manager. Restricted User holds no
  `*.export` permission, so every grid export answers 401 for it.

## Data scope is per user, not per role

A role controls actions; which records a user may see is the user's own
`view_permission` (`global`, `group` or `individual`), set on the user
account. The seeded roles therefore have to be paired with the scope below
when the operator creates accounts:

| Role | Expected `view_permission` | Sees |
| --- | --- | --- |
| Administrator | `global` | Every record. |
| Manager | `group` | Records owned by members of the manager's groups. Put the sales team in one group and the manager sees the team's records, not another team's. |
| Restricted User | `individual` | Only records it owns. |

Assigning Manager to a user left at `global` gives that user the manager's
actions over every record; assigning Restricted User at `global` gives a
read-only view of everything. The role alone does not narrow the data.

## How the matrix was verified

`tests/Feature/Settings/TeamRolesTest.php` signs in for real as a user of
each seeded role (the migration's own rows) and checks the differences the
table claims: the dashboard and each module opening or refusing, the lead
create form, lead deletion, the leads export, the roles settings page, and
record scope (a restricted user reading another user's lead is refused while
its own lead opens; a group-scoped manager reads a group member's lead and
is refused an outsider's). The same file pins the migration's and the
seeder's permission lists to the matrix above, so editing a seeded
permission list without updating this document fails the suite.

## Sources

- `packages/Webkul/Admin/src/Config/acl.php` — the permission vocabulary and route mapping.
- `packages/Webkul/Admin/src/Config/menu.php` — menu keys; every seeded menu leaf carries its menu ancestors so the admin menu renders at login.
- `packages/Webkul/Installer/src/Database/Seeders/User/RoleSeeder.php` — the three roles a fresh install seeds.
- `packages/Webkul/User/src/DataPatches/SeedManagerAndRestrictedRolesPatch.php` — the same two custom roles for existing installs, run through `php artisan sijilna:data-patches`.
- `packages/Webkul/Admin/src/Http/Middleware/Bouncer.php` and `packages/Webkul/Admin/src/Bouncer.php` — action gate and data-scope resolution.
